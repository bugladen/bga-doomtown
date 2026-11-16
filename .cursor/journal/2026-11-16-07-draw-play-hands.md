# DRAW_PLAY_HANDS

## WHY

DT2e setup step 5: after starting gangs (and Core deed placement), each player shuffles their deck and draws a five-card play hand. Without this, setup still ended at `AFTER_STARTING_DUDES` → `END_GAME`.

## What landed

- `DeckTrait::playerDrawCard` — empty `Deck-{id}` reshuffles `Discard-{id}` first (7s5s structure, Doomtown pile names)
- `DeckTrait::shufflePlayerDiscardIntoPlayerDeck` + `drawPlayHand($playerId, 5)`
- State `DRAW_PLAY_HANDS` after `AFTER_STARTING_DUDES` / Core side choice
- Private `playHand` notif; client reuses the starting-gang HandStock via `showPlayHand` (selection none)
- World loads `Hand-{id}` (not the unused shared `hand` location)

## Not yet

- Grifter React after play hands (state still transitions to `END_GAME`)
- Opponent cut/shuffle UX (table shuffle is enough for BGA for now)
