# Rulebook Action: Inventing Gadgets (DT2e p. 29)

## Summary
Implemented the normal High Noon framework action **Inventing Gadgets** (`actInventGadget`), allowing a player to boot an unbooted Mad Scientist at a controlled location to invent a Gadget (Goods, Dude, or Deed) from their play hand.

## State Machine (`States.php` & `states.inc.php`)
Added 4 new High Noon states using free IDs `231`–`234`:
- `231` `HIGH_NOON_INVENT_GADGET_SELECT_GADGET` (`highNoonInventGadgetSelectGadget`) — pick an affordable Gadget in hand (`actSelectInventGadget`, `actBack`).
- `232` `HIGH_NOON_INVENT_GADGET_SELECT_INVENTOR` (`highNoonInventGadgetSelectInventor`) — pick an unbooted Mad Scientist at a controlled location (`actConfirmInventGadget`, `actBack`).
- `233` `HIGH_NOON_INVENT_GADGET_JOKER` (`highNoonInventGadgetJoker`) — choose Joker pull value 1–13 (`actChooseInventGadgetJokerValue`, no Back since costs are already paid and pull revealed).
- `234` `HIGH_NOON_INVENT_GADGET_PLACE_DEED` (`highNoonInventGadgetPlaceDeed`) — choose left or right street end for a newly invented in-town Gadget Deed (`actPlaceInventedDeed`, no Back).

## WHY These Choices
- **Reused existing helpers**: `getEligibleMadScientistsForPlayer($playerId, true)`, `startSkillPull`, `completeSkillPull`, `discardGadgetFromHandOnFailedInvention`, `attachGoodsToDude`, `placeBuiltDeed`, and `EventFactory::createCardBootedEvent` (via `world->runEvents(true)`) so card effects and hover/log/notifications all share one path.
- **Deed street placement after success**: Only prompts for Left/Right if an in-town Gadget Deed's skill pull actually succeeds (Out of Town Gadget Deeds place automatically). Avoids wasted clicks on failed pulls.
- **Gadget Dude enters at inventor's location**: Added `placeInventedDude(Dude $dude, int $playerId, string $location)` (shared with `placeRecruitedDude`) and reused `notif_recruitDude`, which already honors `args.dude.location`.
- **Globals**: `INVENT_GADGET_CARD_ID` and `INVENT_GADGET_INVENTOR_ID` added to `Game.php` and `FakeGame.php`, cleared on `actBack`, completion, and zombie turns.

## Tests
- Extended `tests/regression/framework/Inventing_Test.php` with 5 new cases covering `argHighNoon` gating, Gadget Goods success & failure, Gadget Dude placement at inventor's location, and uncontrolled-location rejection.
- Full suite (`php tests/run.php`) green.

## Follow-up JS Fix (`Setup.js`)
- `showHighNoonInventGadgetHand` had a typo calling `this.ensureHighNoonHandVisible(resolved.hand)` (nonexistent) instead of `this.showPlayHand(resolved.hand)` used by the other `showHighNoon*Hand` methods.
- Fixed hand highlight classes in `applyHandInventGadgetHighlights` / `applyHandStagedInventGadgetHighlight` from nonexistent `dt-hand-selectable` / `dt-hand-unselectable` to `dt-hand-buildable` / `dt-hand-disabled` (with `aria-disabled`), and ensured `showHighNoonInventGadgetSelectInventor` also calls `showPlayHand` on reload.
- Fixed status bar title clobbering in `highNoonInventGadgetSelectGadget`: `showHighNoonInventGadgetHand` called `unselectAll?.()` *before* overwriting `startingHand.onSelectionChange`, which fired the default `updateStartingDudesTitle()` handler and replaced the state description with `"Choose starting dudes spending (0/9 Ghost Rock)"`. Moved `onSelectionChange` assignment before `setSelectionMode`/`unselectAll`, and guarded `updateStartingDudesTitle()` to early-return unless `this.gamedatas?.gamestate?.name === 'chooseStartingDudes'` so no future hand-stock cleanup can clobber another state's title.
- Fixed `highNoonInventGadgetSelectInventor` not allowing selection of a highlighted dude: `onEnteringState` and `onUpdateActionButtons` both call `async showHighNoonInventGadgetSelectInventor`, which cleared listeners *before* `await this.showPlayHand(hand)` and attached click handlers *after*. Both calls resumed and attached two click listeners to the same dude element — the first selected the dude and the second immediately hit the toggle-off branch and deselected it. Made `applyInventGadgetInventorHighlights()` idempotent by removing any existing `target._dtInventGadgetClick` listener before adding the new one.
