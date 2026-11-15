# BUILD_TABLE + SETUP_TABLE

## WHY

After deck picker, the table still jumped to a stub `AFTER_DECK_PICK` → endGame. 7s5s splits materialization (`BUILD_TABLE` / `stBuildDecks`) from setup reactions (`SETUP_TABLE` queues `EventTableSetup`, then `SETUP_TABLE_EVENTS` drains). Doomtown needs the same split so outfits/draw decks exist before any "during setup" (Grifter, etc.) listeners run.

## What landed

- States: `BUILD_TABLE` → `SETUP_TABLE` → `SETUP_TABLE_EVENTS` (endOfEvents → END_GAME placeholder)
- `DeckTrait::buildDecks` — outfit at `Home-{id}`, Wealth → `player_ghost_rock`, draw deck shuffled at `Deck-{id}`
- `EventTableSetup` + `EventFactory::createTableSetupEvent`
- `card` table + `outfit_card_id` / `player_ghost_rock` on player
- Client `notif_playOutfit`

## Not yet

- Starting posse choose (up to 5 dudes ≤ stash) — interactive state after setup events
- Opening 5-card play hand draw
- Gamblin' day loop instead of END_GAME
