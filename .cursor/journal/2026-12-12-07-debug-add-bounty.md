# debug_AddBounty (was debug_MakeDudeWanted)

**Superseded 2026-12-12:** collapsed into `debug_SetBounty(cardId, amount)` — see `2026-12-12-10-debug-set-bounty.md`. Absolute set; `0` clears.

User asked to rename Studio helper and take an explicit amount to add.

## WHY rename + stack

- Old name/`MakeWanted` rejected already-wanted dudes because Became-wanted only fires on 0→positive — that was intentional when the tool's job was proving the edge event.
- Miranda `_24082` (and any "While bounty ≥ N") needs stacking mid-game without clearing first. Rename to `debug_AddBounty(cardId, amount=1)` matches the production verb (`addBountyToDude`) and drops the already-wanted reject.
- Still routes through `addBountyToDude` — first add still fires Became-wanted; stacks do not re-fire (covered by regression).
- Param renamed `$bounty` → `$amount` so the log can show both amount added and resulting total bounty.

## Studio

`debug_AddBounty(cardId, 2)` — amount defaults to 1.

## Docs

create-dude checklist / references / pattern-c updated. Old journal `2026-12-10-18-debug-make-dude-wanted.md` is historical; this entry supersedes the reject-on-already-wanted decision.
