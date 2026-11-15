# DeckValidator + SETUP_TABLE gate

## WHY

Custom (and starter) decks need a single DT2e construction check before setup reactions run. 7s5s validates at pick time; Doomtown also re-checks in `stSetupTable` so `BUILD_TABLE` materialization cannot leave an illegal `deck_source` uncaught going into setup events.

## Rules (DT2e rulebook)

- 1 outfit (starts in play)
- 52 suit/value cards in the draw deck
- Up to 2 jokers (do not count toward 52)
- Max 4 cards sharing the same suit+value
- Optional legend (not in draw deck; not toward 52) — TypeCode gate until Legend cards land

## What landed

- `modules/php/DeckValidator.php`
- `StatesTrait::stSetupTable` validates every player's `deck_source` before queueing `EventTableSetup`
