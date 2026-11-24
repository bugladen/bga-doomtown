# giveExtraTime at major-action hubs

## What

Wired `Table::giveExtraTime()` into Doomtown turn hubs, mirroring 7s5s (`stNextPlayer` / `stDuelNextPlayer`) + BGA docs (bank clock when a major decision window opens or a turn action finishes).

Call sites:
- `advanceHighNoonAfterPlay` / `advanceHighNoonAfterPass` (pass only when advancing, not phase-end)
- `stHighNoonBegin` (Dealer)
- `stUpkeepCheck` (forced discard actor)
- `stNightfallPlayer` (each Nightfall actor)
- Shootout: callout respond handoff, shootout begin, done-forming-posse handoffs, shootout/resolution pass advances, choose-shooter handoff, `beginChooseShooters`, casualty/flee side activation

FakeGame records `$extraTimeGiven[]`. Suite: `tests/regression/framework/GiveExtraTime_Test.php`.

## WHY

Doomtown has no single `stNextPlayer` hub — High Noon/Shootout advance via helpers that call `activeNextPlayer()` directly. Without banking here, Real-Time clocks never get the `fast/medium/slow_additional_time` from `gameinfos.inc.php`.

Followed **7s recipient choice**: bank the player who just finished (or the player whose decision window just opened), not a blanket spray on every `changeActivePlayer`. Skipped phase-end / final-pass paths that don't open a new thinking window for that player.

Deliberately **not** on every `changeActivePlayer` (setup `setupNewGame`, zombie, tiny back-navigation) — that would inflate clocks without matching 7s density.

## Feel

This is the right density. If Studio play feels stingy on shootout substeps we already covered casualties/flee; if clocks run long, trim the open-window sites (begin/activate) first and keep the after-play hubs.
