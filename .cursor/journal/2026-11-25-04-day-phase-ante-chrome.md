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

## Follow-up — day/phase sharp during Lowball

User: do not blur day or phase during lowball. WHY: same as ante — round chrome should stay readable while streets/TS fade back. Removed `.day-indicator` / `.day-phase` from the blur selector list; grouped them with `#ante-pot` under explicit `filter: none` so they stay sharp if any parent rule changes later.

## Also

`setBoardLocationsVisible` hides/shows `#day-phase-chrome` with TS/streets (deck-pick empty board).
TS title is normal flow (`position: static`) now that nothing shares the header row.
