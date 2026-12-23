# Shootout compare rank difference & hand-rank modification logs

## What changed
- `modules/php/ShootoutTrait.php` (`stShootoutCompare()`):
  - Computed `$rankDiff = abs($leaderHand->handRank - $markHand->handRank)` and included `rank_diff`, `winner_hand_rank`/`loser_hand_rank` (or `leader_hand_rank`/`mark_hand_rank`) in `shootoutRoundResult`.
  - Updated log messages for all three outcomes:
    - Clear win (`$rankDiff > 0`): `${player_name} wins the round by ${rank_diff} (${winner_rank} vs ${loser_rank})`
    - Tiebreaker win (`$rankDiff === 0`, `$winnerId > 0`): `${player_name} wins the round on tiebreaker (${winner_rank} vs ${loser_rank}, rank difference: ${rank_diff})`
    - Exact tie (`$winnerId === 0`): `The round is a tie (${leader_rank} vs ${mark_rank}, rank difference: ${rank_diff}) — each side suffers 1 casualty`
- `modules/php/world/events/EventShootoutHandRankChanged.php`, `Events.php`, `EventFactory.php`, `EventHub.php`:
  - Created `EventShootoutHandRankChanged` (`playerId`, `oldRank`, `newRank`, `delta`, `sourceCardId`) with `runEventHubAfterCards = true`.
  - Moved the `shootoutHandRankChanged` notification into `EventHub::handleShootoutHandRankChanged()` (handling both raise and lower, with or without a source card).
  - `ShootoutTrait::raiseShootoutHandRank(int $playerId, int $delta, int $sourceCardId = 0)` now computes `$oldRank` via `evaluateGamblingHandWithMods($playerId)`, queues `EventShootoutHandRankChanged`, and drains `runEvents(true)`.
  - `Action_24085.php`, `Action_24162.php`, and `Action_24162Cheatin.php` simply call `$game->raiseShootoutHandRank($playerId, $delta, $owner->Id)` with no per-card `shootoutHandRankChanged` notify boilerplate.
- Regression tests updated in `ShootoutRound_Test.php`, `EventFactory_Test.php`, `_24085_Test.php`, `_24162_Test.php`.

## WHY
- Players needed to see the exact hand-rank difference in the game log during shootout comparison (since casualties = rank difference, or 1 each on rank diff 0) and see the before → after hand rank transition when Resolution / Cheatin' Resolution cards modify a player's hand rank.
- Reading `evaluateGamblingHandWithMods()` before `raiseShootoutHandRank()` ensures stacked rank modifiers in the same round log the accurate pre-modification rank rather than the un-modified base rank.
