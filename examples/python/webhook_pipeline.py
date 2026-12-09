# examples/python/webhook_pipeline.py
# Pipeline webhook multi-tenant de référence — FastAPI / SQLAlchemy (PostgreSQL).
# Conforme a ENFORCEMENT.md : M1, M4, M5, M6, M7, M8, N3, N9.

import hashlib
import hmac
import time
from typing import Any

from fastapi import APIRouter, Request
from fastapi.responses import Response
from sqlalchemy import select
from sqlalchemy.orm import Session

MAX_AGE_SECONDS = 300  # M5: anti-rejeu < 5 minutes

router = APIRouter()


class WebhookVerifier:
    """Base HMAC-SHA256 (adaptez le scheme par passerelle, voir providers/*.md)."""

    def __init__(self, raw_body: bytes, headers: dict, payload: dict, credentials: dict):
        self.raw = raw_body          # M4: TOUJOURS le corps brut, jamais re-encode
        self.headers = headers
        self.payload = payload
        self.credentials = credentials

    def signature_valid(self) -> bool:
        expected = hmac.new(
            self.credentials["webhook_secret"].encode(), self.raw, hashlib.sha256
        ).hexdigest()
        provided = self.headers.get("x-signature", "")
        return hmac.compare_digest(expected, provided)  # temps constant

    def event_id(self) -> str:
        return str(self.payload.get("id", ""))

    def event_time(self) -> int:
        return int(self.payload.get("created_at", 0))  # epoch secondes

    def deposit(self) -> tuple[str, int, str]:
        # (client_ref, montant en unites mineures, devise)
        return (
            str(self.payload["order_id"]),
            int(round(float(self.payload["amount"]) * 100)),
            str(self.payload.get("currency", "USD")),
        )


@router.post("/api/payments/{gateway}/webhook")
async def payment_webhook(request: Request, gateway: str):
    raw = await request.body()

    # M1: resolution du tenant par DOMAINE, methode scopee par tenant
    with Session(request.app.state.engine) as session, session.begin():  # M7
        tenant = session.scalar(
            select(Tenant).where(Tenant.domain == request.url.host)
        )
        if tenant is None:
            return Response(status_code=204)  # M8: silencieux

        method = session.scalar(
            select(TenantPaymentMethod)
            .where(TenantPaymentMethod.tenant_id == tenant.id)
            .where(TenantPaymentMethod.gateway == gateway)
            .where(TenantPaymentMethod.is_active.is_(True))
        )
        if method is None:
            return Response(status_code=204)

        v = WebhookVerifier(raw, dict(request.headers), request.app.state.json(raw), method.credentials)

        # M4 -> M5 -> M6
        if not v.signature_valid():
            session.add(WebhookEvent(tenant_id=tenant.id, status="invalid_signature"))
            return Response(status_code=204)
        if time.time() - v.event_time() > MAX_AGE_SECONDS:
            return Response(status_code=204)
        if session.scalar(
            select(WebhookEvent)
            .where(WebhookEvent.tenant_id == tenant.id)
            .where(WebhookEvent.provider_event_id == v.event_id())
        ):
            return Response(status_code=204)  # doublon

        client_ref, amount_minor, currency = v.deposit()
        if amount_minor <= 0:
            return Response(status_code=204)

        # M7: insertion idempotente + verrou + credit dans la MEME transaction
        session.add(
            WebhookEvent(
                tenant_id=tenant.id,
                payment_method_id=method.id,
                provider_event_id=v.event_id(),  # unique (tenant_id, provider_event_id) -> M6
                status="processed",
            )
        )
        wallet = session.scalar(
            select(Wallet)
            .where(Wallet.tenant_id == tenant.id)
            .where(Wallet.client_ref == client_ref)
            .with_for_update()  # M7: verrouillage de ligne
        )
        bonus = round(amount_minor * float(method.bonus_percent or 0) / 100)  # M9
        wallet.balance_minor += amount_minor + bonus
        session.add(
            WalletTransaction(
                tenant_id=tenant.id,
                wallet_id=wallet.id,
                gross_minor=amount_minor,
                bonus_minor=bonus,
                credited_minor=amount_minor + bonus,
                currency=currency,
            )
        )

    return Response(status_code=204)  # M8


# N9: les secrets ne quittent jamais la base en clair.
# N3: le payload stocke est sanitise (pas de signature/secret) par le modele WebhookEvent.
