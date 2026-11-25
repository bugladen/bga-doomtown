# Day / phase / ante off Town Square

## Ask

Separate Day + Phase from TS; then also move Ante out.

## Markup

`#day-phase-chrome` above `#town-square` holds:
- `#day-indicator`
- `#day-phase`
- `#ante-pot`

TS header is only the "Town Square" label + card row.

## WHY

Day/phase/ante are round chrome, not location contents. Keeping them in the sidewalk box forced TS wider than its cards and mixed timeline UI with the shared play location. Ante stays sharp during Gamblin' board-blur (unchanged individual-piece blur rules); no longer needs pointer-events re-enable because it is not under `#town-square`'s `pointer-events: none`.

## Also

`setBoardLocationsVisible` hides/shows `#day-phase-chrome` with TS/streets (deck-pick empty board).
TS title is normal flow (`position: static`) now that nothing shares the header row.
