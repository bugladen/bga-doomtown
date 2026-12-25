# Poker hand tiebreaker explanation in game log

Added `PokerHand::getTiebreakerDetail(PokerHand $other)` so both Shootout compare (`ShootoutTrait::stShootoutCompare`) and Gamblin' Lowball (`StatesTrait::notifyLowballTiebreakerIfNeeded`) state *how* a same-rank tiebreaker decided the winner (e.g. `pair 9 beats 8`, `kicker K beats Q`, or `unmodified hand beats modified hand`).

## Why a separate `getTiebreakerDetail()` instead of baking strings into `compareTo()`

`compareTo()` is a hot, pure comparator used in sorting, Lowball selection, and hand optimization (`bestHandFromCards`). Keeping it returning `int` avoids allocating translated strings on every candidate hand evaluation; `getTiebreakerDetail()` is only called once at log time when two hands actually share a `handRank`.

## Why Lowball logs a separate `message` before `dealer`

`setDealerFromLowball()` already has debt/no-debt message variants for the `dealer` notification. Emitting a short `message` right before `dealer` when Lowball was decided on a tiebreaker keeps the `dealer` notif clean while still explaining the tiebreaker in the log.
