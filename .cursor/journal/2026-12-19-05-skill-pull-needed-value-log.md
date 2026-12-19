# Skill Pull Game Log: Log Needed Pull Value BEFORE Pulling

## Requirement
Whenever a skill test / pull is about to happen, log the **needed pull value** for success (`max(0, difficulty - skillRating)`) **before** pulling the card:
`${player_name} attempts a ${skill} skill test with ${dude_inject_code} (difficulty ${difficulty}, skill ${rating} — needs pull ${needed_pull}+)`

## WHY
If a Joker is pulled, the game pauses in a Joker-value selection state (1–13) *before* `completeSkillPull()` runs. Logging the needed pull value **before** `cardPulled` means the player immediately sees what value they need to set the Joker to in the game log without having to do mental math or check card stats.

## What changed
- `modules/php/DeckTrait.php`:
  - Added `startSkillPull(int $playerId, Dude $dude, string $skill, int $difficulty): Card` which logs the pre-pull skill test attempt with `needed_pull` (`max(0, $difficulty - $rating)`), then delegates to `startPull($playerId)`.
  - `resolveSkillTest()` also returns `rating` and `neededPull`.
- `modules/php/cards/dt2/actions/Action_24117.php`:
  - `resolveSelectInventor()` now calls `$game->startSkillPull($playerId, $inventor, 'Mad Scientist', $difficulty)` instead of `startPull()`.
- Regression tests updated in `tests/regression/framework/DeckTrait_Pull_Test.php` and `tests/regression/dt2/_24117_Test.php` (including asserting `needed_pull` is logged before `cardPulled` on both normal pulls and Joker pulls).

## Future reminder
- All new skill-test pulls (Gadgets, Hexes, Miracles, Spirits, etc.) should use `DeckTrait::startSkillPull()` + `completeSkillPull()` so the needed pull value is always logged before the pull.
- Note: `Action_24181` (Soul Blast) still calls `pullTopCardFromPlayerDeck()` directly from before `startSkillPull()` existed; if touched later, migrate it to `startSkillPull()` + `completeSkillPull()`.
