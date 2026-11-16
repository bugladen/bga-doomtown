# Defer starter deck / outfit announcements

## Why

Players were seeing `${player_name} chose ${deck_name}` in the public log as soon as each person picked. That leaks strategy before slower players finish choosing. A mid-picker public notif was only serving the log + early gamedatas sync; starter decks are not exclusive (see `2026-11-16-03`).

## Change

- `actPickDeck`: private `message` confirm only; no public `deckChosen`
- Zombie deck pick: write `deck_source` and release; no announce
- `buildDecks`: emit public `deckChosen` for each player, then existing `playOutfit`

Reveal happens only after the last pick transitions into `BUILD_TABLE`.
