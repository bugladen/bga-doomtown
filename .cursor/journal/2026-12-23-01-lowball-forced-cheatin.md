# Lowball `stGamblinResolution` honored `debug_ForceCheatinHand`

## What happened

When using `debug_ForceCheatinHand($playerId)` before Lowball with Coachwhip! (`_24224`) in hand, the Gamblin' Cheatin' Resolution window never triggered.

## WHY

`DebugTrait::debug_ForceCheatinHand()` sets `Game::DEBUG_FORCE_CHEATIN_HANDS`, which was only consulted inside `ShootoutTrait::evaluateGamblingHand()`. `StatesTrait::stGamblinResolution()` called `PokerHand::fromCards($cards, true)` directly (in both the normal evaluation branch and the tie-redraw kept-hand branch), so forced cheatin' hands were ignored during Lowball, `GAMBLIN_CHEATIN_PLAYERS` stayed empty, and `stGamblinCheatinResolutionCheck()` skipped straight to `GAMBLIN_PHASE_END`.

## Fix

- Updated both branches of `StatesTrait::stGamblinResolution()` to apply `$hand = $hand->withCheatin(true)` when `$this->isForcedCheatinHand($playerId)` is true.
- Added an optional `bool $lowball = false` parameter to `ShootoutTrait::evaluateGamblingHand()` for consistency (kept direct `PokerHand::fromCards` + `isForcedCheatinHand` in `stGamblinResolution()` so it avoids re-fetching cards from DB and remains safe if a deck has fewer than 5 cards).
- Added regression coverage in `tests/regression/framework/StatesTrait_Test.php`.
