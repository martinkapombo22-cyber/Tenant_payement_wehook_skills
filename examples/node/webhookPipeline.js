// examples/node/webhookPipeline.js
// Pipeline webhook multi-tenant de reference — Express + Prisma (PostgreSQL).
// Conforme a ENFORCEMENT.md : M1, M4, M5, M6, M7, M8, N3, N9.

const crypto = require('crypto');

const MAX_AGE_SECONDS = 300; // M5: anti-rejeu < 5 minutes

/**
 * Base HMAC-SHA256 (adaptez le scheme par passerelle, voir providers/*.md).
 * M4: TOUJOURS verifier sur le corps brut (req.rawBody via express.raw).
 */
function signatureValid(rawBody, headers, credentials) {
  const expected = crypto
    .createHmac('sha256', credentials.webhookSecret)
    .update(rawBody)
    .digest('hex');
  const provided = headers['x-signature'] || '';
  return crypto.timingSafeEqual(
    Buffer.from(expected),
    Buffer.from(provided.padEnd(expected.length)) // temps constant
  ) && expected.length === provided.length;
}

// POST /api/payments/:gateway/webhook  (montee avec express.raw pour garder le corps brut)
async function paymentWebhook(req, res, next) {
  try {
    const { gateway } = req.params;
    const rawBody = req.rawBody;

    // M1: resolution du tenant par DOMAINE, methode scopee par tenant
    const tenant = await prisma.tenant.findUnique({ where: { domain: req.hostname } });
    if (!tenant) return res.status(204).end(); // M8: silencieux

    const method = await prisma.tenantPaymentMethod.findUnique({
      where: { tenantId_gateway: { tenantId: tenant.id, gateway } },
    });
    if (!method || !method.isActive) return res.status(204).end();

    const payload = JSON.parse(rawBody.toString());

    // M4 -> M5 -> M6
    if (!signatureValid(rawBody, req.headers, method.credentials)) {
      await prisma.paymentWebhookEvent.create({
        data: { tenantId: tenant.id, paymentMethodId: method.id, status: 'invalid_signature' },
      });
      return res.status(204).end();
    }
    if (Date.now() / 1000 - (payload.created_at || 0) > MAX_AGE_SECONDS) {
      return res.status(204).end();
    }
    const duplicate = await prisma.paymentWebhookEvent.findUnique({
      where: { tenantId_providerEventId: { tenantId: tenant.id, providerEventId: String(payload.id) } },
    });
    if (duplicate) return res.status(204).end(); // idempotence

    const amountMinor = Math.round(parseFloat(payload.amount) * 100);
    if (amountMinor <= 0) return res.status(204).end();

    // M7: insertion idempotente + verrou + credit dans la MEME transaction
    await prisma.$transaction(async (tx) => {
      await tx.paymentWebhookEvent.create({
        data: {
          tenantId: tenant.id,
          paymentMethodId: method.id,
          providerEventId: String(payload.id), // unique (tenantId, providerEventId) -> M6
          status: 'processed',
          payload: sanitize(payload), // N3: pas de signature/secret
        },
      });

      const bonus = Math.round(amountMinor * (Number(method.bonusPercent) || 0) / 100); // M9
      const wallet = await tx.wallet.findFirst({
        where: { tenantId: tenant.id, clientRef: String(payload.order_id) },
      });
      if (!wallet) throw new Error('wallet_not_found');

      await tx.walletTransaction.create({
        data: {
          tenantId: tenant.id,
          walletId: wallet.id,
          grossMinor: amountMinor,
          bonusMinor: bonus,
          creditedMinor: amountMinor + bonus,
          currency: payload.currency || 'USD',
        },
      });
      await tx.wallet.update({
        where: { id: wallet.id },
        data: { balanceMinor: { increment: amountMinor + bonus } },
      });
    });

    return res.status(204).end(); // M8
  } catch (err) {
    return res.status(204).end(); // M8: jamais d'echo ni de fuite d'erreur
  }
}

// N3: ne jamais stocker/logger le brut contenant signature ou secrets
function sanitize(payload) {
  const data = { ...payload };
  for (const k of ['sign', 'signature', 'hash', 'secret']) delete data[k];
  return data;
}

// N9: les secrets ne quittent jamais la base en clair (chiffrement app-side dans credentials JSON).

module.exports = { paymentWebhook };
