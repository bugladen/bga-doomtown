# Starter Deck: Entrepreneurs (Morgan Regulators)

## What changed
- **`modules/php/StarterDecks.php`**: Added `SDMorganRegulators` (`Entrepreneurs Weird West Edition Official Starter Deck`, outfit `24004` Morgan Regulators, 52 non-joker cards + 2 jokers = 54 draw cards).
- **`modules/js/Utilities.js`**: Added `Entrepreneurs` flavor line in `gangFlavor()`.
- **`doomtown.css`**: Added `.deck-entrepreneurs` gradient/border style matching `.deck-law-dogs` and `.deck-outlaws` (slate/steel blue for Entrepreneurs).
- **Tests**: Updated `tests/regression/framework/Game_Test.php`, `tests/regression/framework/ArgumentsTrait_Test.php`, and `tests/regression/framework/DeckValidator_Test.php` for the 3 curated starter decks.

## WHY
- Followed the existing `SD<OutfitName>` catalog ID convention (`SDSloaneGang`, `SDLawDogs` -> `SDMorganRegulators`).
- `Setup.js::renderDeckButtons` automatically builds deck buttons from `gamedatas.starterDecks` using `gangCssClass(deck.gang)` (`deck-entrepreneurs`) and `gangFlavor(deck.gang)`, so adding the CSS class and flavor case keeps the deck picker visually cohesive without touching JS button rendering logic.
- `DeckValidator_Test` iterates over `getStarterDeckCatalog()` so `SDMorganRegulators` is validated against all DT2e deck-building rules (outfit gang match, 52 suit/value cards, max 4 per suit+value, 2 jokers, valid card classes).

## Follow-up: hide Entrepreneurs in deck picker
- Added `"hidden": true` to `SDMorganRegulators` in `StarterDecks.php`.
- Added `Game::getVisibleStarterDeckCatalog()` (mirrored on `FakeGame`) and used it in `getAllDatas()` (`starterDecks`) and `ArgumentsTrait::argDeckPicker()` (`availableDecks`).
- WHY: Keeps `SDMorganRegulators` in the catalog for `DeckValidator` and `findStarterDeckById()` while hiding it from players until Entrepreneurs cards are ready; unhiding later is a one-line removal of `"hidden": true`.
