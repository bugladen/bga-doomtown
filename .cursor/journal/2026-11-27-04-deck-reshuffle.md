# Deck empty → discard reshuffle

User asked whether empty-deck reshuffle from discard is implemented.

**Yes.** `DeckTrait::shufflePlayerDiscardIntoPlayerDeck` moves Discard-{id} → Deck-{id}, shuffles, notifies `playerDiscardShuffled`. Called automatically from:
- `playerDrawCardTo` / `playerDrawCard` when deck count is 0
- `discardTopCardsFromPlayerDeck` (mill) when deck empty but discard has cards; stops early if both empty

Covered by `tests/regression/framework/DeckTrait_Draw_Test.php`. Boot Hill is explicitly never reshuffled (comment on Boot Hill location).

Rulebook confirms (rulebook.txt ~295–296): empty deck → turn discard face-down, shuffle into new deck, then draw.
