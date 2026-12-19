# `debug_PlayDude` Studio helper

## Context
Added `debug_PlayDude(string $cardCode, int $playerId)` to `modules/php/DebugTrait.php` to create a Dude by printed code and play it directly at the player's Outfit (`Home-{id}`).

## Decisions (WHY)
- **Validate `is_subclass_of($className, Dude::class)` before `createCardInLocation`**: Prevents inserting a non-Dude card (e.g. Deed/Goods/Action) into `Home-{id}` if the wrong code is passed.
- **Reuse `recruitDude` notification**: `Notifications.js::notif_recruitDude` already places the Dude at `Home-{playerId}`, updates `cardProperties` and `gamedatas.homeCards`, and refreshes control/influence even when the card was never in `startingHand`. Omitting `stash` leaves the player's Ghost Rock untouched (`notif_recruitDude` guards `args.stash !== undefined`).
- **No state-machine transitions**: Like other Studio debug helpers, runs mid-state without advancing High Noon or spending Ghost Rock.

## Shipped
- `modules/php/DebugTrait.php` (`debug_PlayDude`)
- `tests/regression/framework/DebugTrait_Test.php` (2 new cases: happy path + invalid player / unknown card / non-Dude rejections)
