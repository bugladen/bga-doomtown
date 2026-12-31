# Player Decks table option (gameoptions 101)

Last session: player-panel API cleanup. Unrelated.

## What the JSON actually asks for

`gameoptions.json` option 101, copied from 7s5s option 101 minus Balanced / deck-code:
- 0 Player Chosen — each player picks a starter
- 1 Assigned Random Unique Core Starter Deck

No option 100 (7s City Deck). Doomtown has no city deck. No Balanced pool yet.

Studio docs: IDs 100–199, read with `$this->bga->tableOptions->get($id)`, null on tables created before the option existed. Fallback to manual.

## Decisions before coding

- Hub between GAME_SETUP and DECK_PICKER, same 7s split (DECK_ASSIGNMENT → pick vs BUILD_TABLE). DT keeps framework hubs in `states.inc.php` + `StatesTrait`, not a GameState class — 7s `State_DeckAssignment` is the behavior exemplar, not the file layout.
- State id 2 is free in `States.php`. Matches 7s `DECK_ASSIGNMENT = 2`. Main-flow multiples of 10 start at DECK_PICKER=10; 1 and 2 are setup-only, same as GAME_SETUP=1.
- Random pool = **visible** starters (`hidden` excluded). Option text says "Core"; catalog `set` is `"Weird West Edition"`. Filtering `set === "Core"` like 7s would empty the pool. Hidden decks are incomplete (Entrepreneurs etc.) and must not be assigned.
- Unique by deck id, not gang. Doomtown starters are one gang each; 7s Balanced uniqueness is by faction because two leaders share a faction.
- Manual picker still allows duplicates. Only the random option is unique. That matches current `actPickDeck` / zombie tests.
- Write `player_outfit` as well as `deck_source`. 7s only writes `deck_source`; DT `actPickDeck` writes both and `buildDecks` reads them.
- Skip tournament lock. DT has no tournament deck restore.
- Access via `$this->bga->tableOptions` (current Studio). 7s GameState still uses `$this->tableOptions`.
- Add `"default": 0` so Player Chosen stays the lobby default. Current JSON omitted it.

## Pool vs player count

gameinfos is 2p. Visible catalog is currently Outlaws + Law Dogs, so unique assignment fits. If more players are enabled before more starters are unhidden, assignment must fail loudly instead of `array_rand` on empty.

## Shipped

- `GAME_SETUP` → `DECK_ASSIGNMENT` (id 2) → picker or `BUILD_TABLE`
- `stDeckAssignment` in `StatesTrait`: null/0 → `pickDecks`; else unique visible assign, private notify, `buildTable`
- Writes `deck_source` + `player_outfit` like `actPickDeck`
- FakeGame `bga.tableOptions` defaults to manual so old setup tests stay on the picker
- Added `"default": 0` on option 101
- Tests: manual, missing option, unique visible assign, pool smaller than player count; integrity asserts setup → assignment
- Full `php tests/run.php`: 1342 passed

## Left alone

- City Deck option 100 — Doomtown has no analog
- Balanced / deck codes — not in the JSON
- Tournament lock
- JS picker — random path never enters `deckPicker`
- Manual duplicates still allowed

## Follow-up: unique at any player count

User: randomly assigned option must never give the same deck to two players, at any player count.

The first loop already unset the chosen index, which is unique for the current 2p / 2-deck table. Gaps:
- Removal was by array index, not deck id. A duplicate catalog row (same id twice) could still be dealt twice.
- Tests only covered 2 players. 3–4p uniqueness was unproven.
- If player count exceeds the unique pool, PHP throws at setup. Lobby should refuse earlier via startcondition maxplayers.

Plan: dedupe the assignable pool by deck id, drop every remaining row with the assigned id, track assigned ids, startcondition maxplayers = current unique visible count (2). Tests stub a 4-deck pool so 3p and 4p uniqueness is covered without unhiding incomplete starters.

Shipped that. User had already edited Player Chosen copy to "Mirror matches are possible." Left that. startcondition maxplayers 2 matches the two visible unique starters; bump it in gameoptions.json when more starters unhide (comment on Game::OPTIONS_PLAYER_DECKS_RANDOM_CORE). Full suite 1345 passed.

## Session end

Option 101 is live. Random unique currently has exactly two visible starters for a 2p table, so assignment always deals Outlaws + Law Dogs in some order. When more starters unhide, the same unique-by-id loop keeps working. If player count grows past the visible pool, setup throws instead of crashing on `array_rand`. Felt right to keep hub states in `states.inc.php` rather than copy 7s's GameState class — DT card states are the GameState pattern; framework setup is still array hubs.
