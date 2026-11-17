# Gamblin' board blur

## WHY

During Lowball the interactive focus is the gambling hand. Soft-blurring Town Square + player streets reduces board noise without hiding ante / day chrome permanently.

## What landed

- `setBoardBlurred(true|false)` toggles `#doomtown-table.board-blurred`
- Enter / leave `gamblin` in `Game.js`
- CSS blurs streets + Town Square chrome pieces (not `#town-square` itself) so `#ante-pot` stays sharp; hand stays sharp; `pointer-events: none` on board while blurred
