# Allow duplicate starter deck picks

## Why

Starter decks are not exclusive — multiple players may choose the same starter / gang. The one-gang-per-table gate was incorrect product behavior.

## Change

- Drop `getTakenGangs` / `getTakenDecks` and the `actPickDeck` "already taken" reject
- `argDeckPicker` always lists the full starter catalog
- Zombie may reuse a starter already chosen by another player
