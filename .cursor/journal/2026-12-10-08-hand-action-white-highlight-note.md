# Hand Action: white highlight while choosing

## UPDATE: implemented (user: "at highNoonInHandActionChooseLeader I don't see the highlight")
- `Setup.js`: `applyHandActionContextHighlight(cardId)` / `clearHandActionContextHighlight()`; called from `showHighNoonInHandActionChooseLeader` using the state arg `cardId` (already in `argHighNoonInHandActionChooseLeader`), cleared in `clearHighNoonInHandActionChooseLeader` (OnLeavingState).
- CSS `.dt-hand-action-context` in `doomtown.css` — drop-shadow filter + lift, NOT outline. WHY: `#starting-hand .bga-cards_card { outline: none !important }` kills outlines on hand cards (probably also why `.dt-hand-buildable`'s outline never shows); the selected-card orange glow uses `filter: drop-shadow`, so white mirrors that.
- Fallback: if the hand stock isn't mounted/doesn't contain the card (reconnect straight into the state), mount once via `showPlayHand(gamedatas.hand)` then retry; `remounted` flag prevents a loop.
- Test: `_24216_Test` asserts arg `cardId` + card still in hand. JS itself is untested (no JS harness) — needs a Studio check.

## Original note (kept)
(was NOTE ONLY — not implemented)

User asked: for Mugging and any future hand Actions, while making choices before the card is discarded, the card should be highlighted white. They asked me to "make a note" — so I only recorded it; no code changed this session.

## Where it's recorded
- `.cursor/skills/create-action/pattern-hand.md` (new section "White highlight while choosing")
- `.cursor/skills/create-action/checklist.md` item 12

## Context / WHY it fits
White = `--dt-select-context` ("locked-in context, not clickable"), same meaning as the Call Out leader/mark highlight (`.dt-callout-context`, journal 2026-11-28-10). The hand card is the context for the leader pick.

## Gotchas for whoever implements
- Discard now happens at pay+announce (journal 2026-12-10-05), so "before discard" = the highNoonInHandActionChooseLeader step and anything else pre-pay. Post-announce picks (mark etc.) happen with the card already in the discard pile — nothing to highlight in hand then. If the user actually wants it lit during mark selection too, that needs the discard pile card or a rethink; ask.
- Skill docs (`pattern-hand.md`, `pattern-job.md` L81/L13/L22, `wiring.md` L63, `checklist.md` smoke list) still partly describe the OLD discard-at-resolve behavior. I fixed pattern-hand "Discard timing" and checklist item 12 only; the rest is stale — clean up when touching them.
- Clear the highlight on cancel/confirm/reconnect.
