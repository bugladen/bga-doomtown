# Pull log announces value + suit

## Context

Soul Blast / skill-test pulls were logging only `${card_inject_code}`. Rulebook pulls resolve by suit/value — spectators couldn't see the result without hovering the badge.

## WHY

Reuse `PokerHand::formatFace` (same glyphs as Lowball/Shootout hand reveals: `5♠`, `A♣`). Keep inject-code badge for the card name; append face in parentheses.

Two message strings (not empty `${card_face}`):
- Normal: `${player_name} pulls ${card_inject_code} (${card_face})`
- Joker (null Suit/Rank until chosen): name-only — face isn't known at pull time

Centralized in `pullTopCardFromPlayerDeck` so every future pull path gets it.

## Tests

`tests/regression/framework/DeckTrait_Pull_Test.php` — face arg + log placeholders, joker omits face, finishPull discard/ace.