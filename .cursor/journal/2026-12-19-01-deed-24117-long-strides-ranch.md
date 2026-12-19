# Long Strides Ranch (`_24117`) — Continuous +2 Production (2+ Horses) + Controller Noon Boot Attach Horse (-2 cost)

## Printed text (verified against `24117.jpg`)
**Private • Ranch • Out of Town.**
- While you control at least two Horses, this deed gets +2 production.
- **Controller Noon, Boot:** Attach a Horse from your hand to your dude, reducing its cost by 2 *(a Gadget still needs to be invented.)*
Stats: Diams 5, Cost 3, Control 0, Production +1 (stub already matched art).

## Design decisions (WHY)
1. **Continuous production hook (`Deed::getAbilityProductionBonus` + `LocationTrait::refreshDeedAbilityProduction`):**
   Mirrored Cattle Market (`_24122`)'s `getAbilityControlBonus` / `refreshAllDeedAbilityControl` pattern rather than inventing a card-only `handleEvent` listener. Choke points: `placeBuiltDeed` (deed enters play), `applyDeedControlCheck` (deed flips controller), `attachGoodsToDude` (Horse enters play), and `EventHub::handleCardDiscardedFromPlay` when `$wasGoods` (Horse leaves play). Client `notif_deedProductionChanged` reuses `updateDeedInPlayStats` (which already repaints the production badge).
2. **Two-step Controller Noon flow (`4024117` pick Horse from hand → `5024117` pick your dude):**
   Step 1 reuses `startingHand` + `applyHandBuyGoodsHighlights` from Buy Goods; Step 2 reuses `actinDude` picker. Stashing `SelectedHorseId` on `_24117` and deferring boot + `setUsed` to Step 2 resolve ensures Back from Step 2 never leaves the deed booted.
3. **"your dude" = any in-play dude controlled by `$playerId`:**
   Unlike `4.2 Buy a Goods` (which requires a controlled location), Long Strides Ranch says "to your dude", so dudes in Town Square or at opposing locations are legal targets.
4. **Gadget Horse invention + reusable skill-pull helpers (DT2e p. 29 Inventing via Card Effect):**
   Initially rejected Gadgets, then user asked to support Gadget Horses including the pull step and keep the pull reusable for future cards.
   - Added reusable `DeckTrait::startPull()` and `DeckTrait::completeSkillPull()` (logs `cardPulled` + `${skill} skill test: ${total} vs ${difficulty} (${outcome})`, discards regular pulls / aces Jokers via `finishPull`).
   - Added reusable `LocationTrait::getEligibleMadScientistsForPlayer($playerId, $requireControlledLocation = false)` (card-effect inventing allows Mad Scientists at any location; normal Noon inventing can pass `true`).
   - Added reusable `FrameworkActionsTrait::discardGadgetFromHandOnFailedInvention()` (`cardDiscardedFromHand`).
   - Extracted reusable JS `renderJokerPullValueButtons()` / `clearJokerPullValueButtons()` in `OnUpdateActionButtons.dt2.js` (shared by `shootout24181Joker` and `highNoon24117Joker`).
   - For Gadget Horses, Step 2 (`State_highNoon24117Dude`) stashes `TargetDudeId` without booting and transitions to Step 3 (`State_highNoon24117Inventor`, `6024117`) to pick an unbooted Mad Scientist (who does not need to be the recipient dude). Step 3 pays reduced cost, boots both deed and Mad Scientist, marks Used, and pulls; a Joker routes to Step 4 (`State_highNoon24117Joker`, `7024117`).

## Files
- `modules/php/cards/Deed.php`, `modules/php/DeckTrait.php`, `modules/php/LocationTrait.php`, `modules/php/FrameworkActionsTrait.php`, `modules/php/world/EventHub.php`, `modules/js/Notifications.js`
- `modules/php/cards/dt2/_24117.php`, `modules/php/cards/dt2/actions/Action_24117.php`
- `modules/php/States.php`, `states.inc.php`, `modules/php/States/dt2/State_highNoon24117.php`, `State_highNoon24117Dude.php`, `State_highNoon24117Inventor.php`, `State_highNoon24117Joker.php`
- `modules/js/OnEnteringState.dt2.js`, `modules/js/OnUpdateActionButtons.dt2.js`, `modules/js/OnLeavingState.dt2.js`, `modules/js/PlayerActions.js`
- `tests/regression/dt2/_24117_Test.php` (9/9 passing) + `States_Integrity_Test.php` (3/3 passing)

## Follow-up fix: `States::HIGH_NOON_NEXT_PLAYER` undefined on BGA Studio
- All four `State_highNoon24117*.php` files had `'next' => States::HIGH_NOON_NEXT_PLAYER` instead of `'next' => States::HIGH_NOON`, which threw `Undefined constant Bga\Games\doomtown\States::HIGH_NOON_NEXT_PLAYER` when BGA's `GamestateMachine->addGameStateClasses()` instantiated every `GameState` class on table load.
- WHY tests didn't catch it originally: `States_Integrity_Test::loadGameStateClassIds()` only regex-scanned `id: States::...` and never instantiated the `GameState` classes.
- Fixed all four `State_highNoon24117*.php` transitions to `States::HIGH_NOON`, added minimal `Bga\GameFramework\States\GameState` + `PossibleAction` stubs in `tests/stubs/bga.php`, and updated `States_Integrity_Test.php` to instantiate every `GameState` class under `modules/php/States/` and verify unique ids + valid transition targets (4/4 passing).

## Follow-up fix: `Game::getCardPropertiesAtLocation()` undefined + hand privacy in `Action_24117::getArgsFromAction`
- `Action_24117.php:139` called `$game->getCardPropertiesAtLocation(...)`, which does not exist on `Game` (`Game.php` defines `getCardPropertiesInPlayerHand(int $playerId)`). It also placed the active player's hand into public `$args['hand']`, which would have shown the active player's hand to opponents via `showPlayHand`.
- WHY tests didn't catch it originally: `_24117_Test.php` tested `resolve*` methods directly and never called `State_highNoon24117*::getArgs()`.
- Fixed `Action_24117::getArgsFromAction()` to populate `'_private' => [$pid => ['hand' => $game->getCardPropertiesInPlayerHand($pid), 'horseIds' => ...]]` (matching `ArgumentsTrait::argHighNoon()`), updated `State_highNoon24117::getArgs()` fallback and `OnEnteringState.dt2.js::showHighNoon24117()` to read from `_private`, and added a regression test in `_24117_Test.php` exercising `getArgs()` on all four `State_highNoon24117*` classes (10/10 passing).
