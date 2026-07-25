# Membership Card v0 Prototype Plan

> **For agentic workers:** Prototype only — do not modify the main Zamlara Laravel app until this UI is approved.

**Goal:** Interactive visual prototype of Zamlara membership identity cards + tier progression, generated in v0, reviewed in browser before any repo integration.

**Architecture:** Single Next.js/React page in v0 with mock member data. Three surfaces: dashboard landscape preview, portrait physical card (front/back), tier ladder with progress. No auth, no API, no QR backend.

**Tech Stack:** React + Tailwind (v0 default), fake data constants matching Explorer / Pioneer / Vanguard.

## Global Constraints

- Do not touch `app/`, `resources/js/pages/portal/`, or migrations until prototype is approved.
- Visual language: dark glass, one accent per tier, SpaceX/Tesla restraint (tracked wordmark, monospace IDs, negative space).
- Copy: factual membership credential — no vague “VIP access to influential people” claims.
- Mobile responsive; no page-level horizontal overflow.
- Source of truth for requirements: `docs/MEMBERSHIP_CARD_KNOWLEDGE.md` §7, §10, Phase A UI only.

---

## Approaches considered

| Approach | Pros | Cons |
|----------|------|------|
| **A. v0 interactive prototype (chosen)** | Fast visual feedback, shareable preview URL, easy iterate via chat | Code lives in v0 until we port |
| B. Local `prototypes/` Vite app | Full control in repo | Slower to first pixel |
| C. Figma-only | Pure design | No interaction / flip / progress feel |

**Choice:** A — generate in v0, approve look/feel, then port selected components into portal.

---

## Prototype screens (one page, tabs or sections)

1. **Dashboard strip** — landscape card: avatar, name, tier chip, progress to next tier  
2. **Physical card** — portrait, flip or toggle Front / Back  
   - Front: wordmark, tier, name, member ID, member-since (no QR)  
   - Back: QR placeholder, legal one-liner, support email  
3. **Tier ladder** — Explorer → Pioneer → Vanguard; current highlighted; locked dimmed; one CTA on next locked tier  

## Fake member

- Name: sample Nigerian/professional name  
- ID: `LARA-MBR-4821`  
- Tier: Pioneer  
- Progress: e.g. `$3,200 / $6,000` toward Vanguard  
- Member since: `2025-03-12`

## Success criteria

- [ ] Preview URL opens and looks mature (not generic purple AI glass)  
- [ ] Landscape ≠ portrait (different jobs clearly)  
- [ ] Front has no QR; back has QR  
- [ ] Progress CTA is one clear next action  
- [ ] User approves → then write port plan into Zamlara components  

## Out of scope for this v0 chat

- verify_token / `/verify` API  
- Deposit observer tier recalc  
- Events / meet-and-greet  
- Apple/Google Wallet  
- Print PDF  

---

## Execution

1. Create v0 chat with detailed prompt from this plan  
2. Poll `getPreview` until URL ready  
3. User reviews preview → iterate via `sendChatMessage` or approve  
4. On approve: writing-plans for Zamlara port (separate plan file)
