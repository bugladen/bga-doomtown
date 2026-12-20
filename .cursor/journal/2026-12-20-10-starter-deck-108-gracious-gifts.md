# Starter Deck: Anarchists (108 Gracious Gifts)

## What changed
- **`modules/php/StarterDecks.php`**: Added `SD108GraciousGifts` (`Anarchists Weird West Edition Official Starter Deck`, outfit `24001` 108 Gracious Gifts, `"hidden": true`, 13 dudes + 10 deeds + 9 goods + 20 actions + 2 jokers = 54 draw cards).
- **`modules/js/Utilities.js`**: Added `Anarchists` flavor line in `gangFlavor()`.
- **`doomtown.css`**: Added `.deck-anarchists` crimson gradient/border style matching `.deck-law-dogs`, `.deck-outlaws`, and `.deck-entrepreneurs`.
- **Tests**: Updated `tests/regression/framework/Game_Test.php` and `tests/regression/framework/ArgumentsTrait_Test.php` for the 4 curated starter decks (2 visible, 2 hidden). `DeckValidator_Test` automatically validates `SD108GraciousGifts` via `getStarterDeckCatalog()`.

## WHY
- Followed the exact `SDMorganRegulators` pattern from `2026-12-20-09-starter-deck-morgan-regulators.md`: `SD<OutfitName>` catalog ID (`SD108GraciousGifts`), `"hidden": true` so the deck stays out of the player-facing deck picker until Anarchists cards are implemented while still being validated by `DeckValidator_Test` and resolvable by `findStarterDeckById()`.
- Unhiding later is a one-line removal of `"hidden": true` (and updating the visible-starter assertions in `Game_Test` / `ArgumentsTrait_Test`).
