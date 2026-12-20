# Starter Deck: Fearmongers (Serpentine Syndicate)

## What changed
- **`modules/php/StarterDecks.php`**: Added `SDSerpentineSyndicate` (`Fearmongers Weird West Edition Official Starter Deck`, outfit `24006` Serpentine Syndicate, `"hidden": true`, 15 dudes + 12 deeds + 5 goods + 10 spells + 10 actions + 2 jokers = 54 draw cards).
- **`modules/js/Utilities.js`**: Added `Fearmongers` flavor line in `gangFlavor()`.
- **`doomtown.css`**: Added `.deck-fearmongers` deep purple/amethyst gradient and border style matching `.deck-law-dogs`, `.deck-outlaws`, `.deck-entrepreneurs`, and `.deck-anarchists`.
- **Tests**: Updated `tests/regression/framework/Game_Test.php` and `tests/regression/framework/ArgumentsTrait_Test.php` for the 5 curated starter decks (2 visible, 3 hidden). `DeckValidator_Test` automatically validates `SDSerpentineSyndicate` via `getStarterDeckCatalog()`.

## WHY
- Followed the exact `SDMorganRegulators` / `SD108GraciousGifts` pattern: `SD<OutfitName>` catalog ID (`SDSerpentineSyndicate`) and `"hidden": true` so the deck is validated by `DeckValidator_Test` and resolvable by `findStarterDeckById()` while staying hidden from the player-facing deck picker until Fearmongers cards are implemented.
- Unhiding later is a one-line removal of `"hidden": true` (plus updating the visible-starter assertions in `Game_Test` / `ArgumentsTrait_Test`).
