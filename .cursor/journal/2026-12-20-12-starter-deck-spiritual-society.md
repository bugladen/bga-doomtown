# Starter Deck: First Peoples (The Spiritual Society)

## What changed
- **`modules/php/StarterDecks.php`**: Added `SDSpiritualSociety` (`First Peoples Weird West Edition Official Starter Deck`, outfit `24008` The Spiritual Society, `"hidden": true`, 14 dudes + 10 deeds + 6 goods + 10 spells + 12 actions + 2 jokers = 54 draw cards).
- **`modules/js/Utilities.js`**: Added `First Peoples` flavor line in `gangFlavor()`.
- **`doomtown.css`**: Added `.deck-first-peoples` forest-green gradient and border style matching the other 5 faction deck buttons.
- **Tests**: Updated `tests/regression/framework/Game_Test.php` and `tests/regression/framework/ArgumentsTrait_Test.php` for the 6 curated starter decks (2 visible, 4 hidden). `DeckValidator_Test` automatically validates `SDSpiritualSociety` via `getStarterDeckCatalog()`.

## WHY
- Followed the exact `SDSloaneGang` (drop leading "The") + `SDMorganRegulators` / `SD108GraciousGifts` / `SDSerpentineSyndicate` pattern: `SDSpiritualSociety` catalog ID and `"hidden": true` so the deck is validated by `DeckValidator_Test` and resolvable by `findStarterDeckById()` while staying hidden from the player-facing deck picker until First Peoples cards are implemented.
- Unhiding later is a one-line removal of `"hidden": true` (plus updating the visible-starter assertions in `Game_Test` / `ArgumentsTrait_Test`).
