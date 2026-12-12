# create-dude skill: folded in the 24081 (Lawrence) lessons

User asked to update Create Dude with anything learned implementing `_24081`.

## What I did
- `pattern-b.md`: new § Own vs control (OwnerId ≠ ControllerId); new § Temporary control (TurnControl / TurnControlLocation, moveCard leave expiry, NightfallRefresh sweep, no Condition for CP badge); Do-nots for BonusControl / ControllerId / card-local leave; regression trap for `advanceHighNoonAfterPlay` active-player handoff; Allie wipe-trap note now includes TurnControl.
- `checklist.md`: item **10i** temporary control; smoke for Lawrence-style; journal WHY bullets; regression note about resetting active player.
- `SKILL.md`: frontmatter mentions TurnControl; companion table + shape-table Noon row point at `_24081`; rulebook reminder adds Nightfall §6 + owner≠controller.
- `references.md`: exemplar table rows for temporary CP / own-deed / permanent CP contrast (already had the implementation rows from the ship session).

## WHY content was chosen
Kept the WHYs a future session would be tempted to "simplify":
- `TurnControl` ≠ `BonusControl` (permanent survives Nightfall)
- leave expiry in `DeckTrait::moveCard` (single choke point; mutate before World sync) — not card-local handleEvent, not only `refreshDeedControlAfterMove`
- NightfallRefresh EventHub sweep (source may leave play; Sundown scores first so CP counts that day)
- OwnerId for "do not own"
- no hover Condition when the CP badge already shows modifiedControl
- test trap: `advanceHighNoonAfterPlay` passes the turn — reset activePlayerId before acting twice

Chose to extend **pattern-b** rather than a new pattern file: temporary CP is still a Noon Actin' confirm-only play; the new framework pieces are shared habits next to Ike's timed Conditions. Progressive disclosure still loads pattern-b for any Noon Action.

Docs only; no PHP/JS touched, no tests run.
