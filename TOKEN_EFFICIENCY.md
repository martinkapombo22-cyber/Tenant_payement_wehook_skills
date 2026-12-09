# TOKEN_EFFICIENCY.md — Minimal AI token consumption

This Skill is designed to be token-efficient on any AI agent (Vibe, Claude Code, Codex, Cursor). Rules to follow for the agent AND the user.

## 1. Lazy loading

- **Load ONLY `SKILL.md`** at start (~1 KB). The 5 golden rules are enough for a direct answer.
- Support files are read **on demand only** via the routing table, never in full "just in case".
- **One file per task**: configuring Cryptomus = read `providers/cryptomus.md` alone (~1 KB), NOT the catalog or the DB schema.
- Never re-read a file already loaded in the conversation.

## 2. File size and density

| Typical file | Target size | Density |
|---|---|---|
| Gateway guide `providers/*.md` | <= 1.5 KB | Keys to paste + signature scheme only |
| Support file `0X_*.md` | <= 3.5 KB | Tables > prose |
| `ENFORCEMENT.md` | <= 3 KB | One line per rule, checkable |
| Code examples | <= 4 KB | Minimal annotated pipeline, no generic CRUD |

- Markdown tables rather than paragraphs (higher information-per-token ratio).
- No duplicated examples: every rule is defined ONCE (single source of truth) and referenced elsewhere by its code (M1, N7...).
- Gateway guides do not repeat the pipeline: they reference `03_WEBHOOK_VERIFICATION.md`.

## 3. Agent replies

- Answer from the golden rules without file reading when the question is general.
- Cite rule codes (`M4`, `N7`) instead of copying paragraphs.
- NEVER copy a Skill file's full content into a reply: point to the file.
- Short confirmations, no paraphrasing of the content read.
- Batch the required reads into a single pass (e.g. gateway + pipeline together when implementing).

## 4. Large-scale usage best practices

- In CI or an automated agent, inject `SKILL.md` + `ENFORCEMENT.md` alone into the system context (~5 KB), and let the agent open the other files by tool-call if needed.
- For a specific gateway, inject `SKILL.md` + `providers/{gateway}.md` directly: 2 files are enough for the whole configuration task.
- Checklists (`ENFORCEMENT.md`, `08_ACCEPTANCE_CHECKLIST.md`) serve as compact output: a ticked list rather than a written report.
- Indicative budget per common task:

| Task | Files to read | Total context |
|---|---|---|
| General question about the principle | `SKILL.md` | ~1 KB |
| Configure a gateway | `SKILL.md` + `providers/{gateway}.md` | ~3 KB |
| Implement the webhook pipeline | `SKILL.md` + `03` + `examples/` (used language) | ~8 KB |
| PR review | `SKILL.md` + `ENFORCEMENT.md` | ~5 KB |
| Full security audit | `SKILL.md` + `01` + `03` + `08` | ~8 KB |

## 5. Anti-patterns (to avoid)

- Loading the whole repository into context (40+ useless KB).
- Summarizing file contents to the agent: `SKILL.md` routing already does it.
- Duplicating rules in prompts: reference M/N codes.
- Letting the agent rewrite the pipeline on every reply: the reference code in `examples/` exists for that.
