# Studio debug: force next GamblingHand cheatin'

## Why

Baker (_24085) Resolution only opens when `evaluateGamblingHand()->isCheatin()`. Natural cheatin' needs duplicate suit+value from a second deck — nearly impossible from a single shuffled draw deck in Studio. User needed a pre-emptive mark for the next poker hand.

## Approach chosen

Sticky Studio flag `DEBUG_FORCE_CHEATIN_HANDS` (JSON player-id list), applied inside `evaluateGamblingHand` via `PokerHand::withCheatin(true)`.

WHY sticky (not one-shot consume): Resolution hub / args call `evaluateGamblingHand` repeatedly for availability. Consuming on first read would clear the flag before the player clicks Baker.

WHY not rewrite draw cards to duplicates: would fight Deck integrity / card uniqueness, messier UI, and still wouldn't help if you force mid-round after cards are already dealt.

WHY reveal goes through `evaluateGamblingHand`: otherwise log would show a legal hand while Resolution sees cheatin'.

## Studio usage

1. Table tools → `debug_ForceCheatinHand(playerId)` anytime before Resolution (or before reveal if you want the Cheatin' log line).
2. Play shootout as usual; Baker appears when in posse + hand forced.
3. `debug_ClearForcedCheatinHand(playerId)` or `(0)` for all.

Does not clear on shootout end — Studio may want it across rounds; clear manually.

## Feeling

Small, correct place (DebugTrait + evaluateGamblingHand). This is the right primitive for every future cheatin'-gated Resolution / Cheatin' Resolution test.
