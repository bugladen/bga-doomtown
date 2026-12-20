# Rules lookup: can dudes go negative on influence / control?

Question from user (no code changes). Checked `misc/Assets/rulebook.txt` first, as the rulebook-text-first rule requires.

Findings:
- "MAXIMUMS & MINIMUMS" section: default minimum for number values is zero. A modifier that would drop a number below its minimum is treated as the minimum for gameplay. Value and hand rank have a minimum of 1.
- Card anatomy (section D) says influence/control bonuses and penalties (+/-) appear on *other* card types, not dudes. Dudes print plain values.
- Grit is value + bullets + influence, so a floored influence still counts as 0 there.

Why this matters for the code: a negative modifier on a dude's influence/control/bullets should clamp to 0 in the effective (Modified*) value, not go negative. Value clamps to 1.

## Code audit & fix

Checked `modules/php/LocationTrait.php` and `modules/php/cards/Dude.php`:
- `LocationTrait::refreshDudeAttachmentBonuses` was **not** clamping `ModifiedBullets`, `ModifiedInfluence`, or `ModifiedControl` to 0.
- Cards like Mayor's Office (`_24105`, -1 influence) and Charlie's Place (`_24116`, -2 bullets) could drive `ModifiedInfluence` or `ModifiedBullets` negative, which then subtracted from `getTotalInfluenceForPlayer`, `getInfluenceTotalsAtDeed`, and showed negative badges.
- Fixed by clamping `ModifiedControl`, `ModifiedInfluence`, and `ModifiedBullets` with `max(0, ...)` at the end of `refreshDudeAttachmentBonuses`, plus `max(0, ...)` in `refreshDeedAbilityControl` and `Dude::resetCard` / `clearTurnBullets` / `clearTurnInfluence`.
- **WHY clamp only `Modified*` (not `Turn*` / `Bonus*`):** Keeping raw `TurnInfluence` / `TurnBullets` / `TurnControl` unclamped ensures that if a 0-influence dude takes -1 (`TurnInfluence = -1`, `ModifiedInfluence = 0`) and then +1 (`TurnInfluence = 0`, `ModifiedInfluence = 0`), the modifiers still stack properly before flooring at 0 for gameplay.
- Updated `_24116_Test.php` (two assertions that had expected `-1` on a 1-bullet dude) and added clamping regression tests to `CardInfluence_Test.php` and `CardControl_Test.php`. Full `php tests/run.php` passes (exit code 0).

Text extract is two-column and interleaved, so wording was read from the lines around 1249-1270 and 154-158 with care.
