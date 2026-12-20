# Actions on Dudes/Deeds/Goods/Spells/Outfits require in-play

## Bug

Yan Li's Tailoring (`_24112`) was being offered in Actin' while sitting in the player's hand (not in play).

## Root Cause

Two missing guards combined:
1. `FrameworkActionsTrait::getHandCardsWithActionsForPlayer()` scanned every `IHasActions` card in `Hand-{playerId}` without checking `$card instanceof cards\Action`, and `getAvailableNoonActionsForPlayer()` checked `instanceof CardAction` instead of `instanceof HandAction`.
2. `CardAction::isAvailableToPlayer()` (and `CardReact::isAvailableToPlayer()`) checked `ControllerId` and `!$this->Used`, but never checked whether `$owner` was actually in play. Because cards created/dealt can have `ControllerId === $playerId` while in hand, any `CardAction` without a manual location check (like `Action_24112`, `Action_24113`, `Action_24114`, `Action_24078`, etc.) returned `true` from hand!

## Fix & WHY

- Added `Card::isInPlay(): bool` covering all in-play board locations (`Town Square`, `Home-*`, `Deed-*`, `StreetLeft-*`, `StreetRight-*`, `OutOfTown-*`, `Dude-*`); `Deed::isInPlay()` keeps its stricter street/Out-of-Town override.
- Added `if (!$owner->isInPlay()) return false;` to `CardAction::isAvailableToPlayer()` and `CardReact::isAvailableToPlayer()`. `HandAction::isAvailableToPlayer()` already intentionally skips `parent::isAvailableToPlayer()` and checks `Action` + `OwnerId` + `Hand-{playerId}`.
- Tightened `FrameworkActionsTrait::getHandCardsWithActionsForPlayer()` to require `$card instanceof cards\Action`, and the hand loop in `getAvailableNoonActionsForPlayer()` to require `$action instanceof HandAction`.
- Added `.cursor/rules/actions-in-play.mdc` per user request ("Make a note of that if you don't already").
- Added regression tests in `tests/regression/dt2/_24112_Test.php` and `tests/regression/framework/FrameworkActions_Test.php`.
