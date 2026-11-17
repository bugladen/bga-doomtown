# Gamblin' board blur

## WHY

During Lowball the interactive focus is the gambling hand. Soft-blurring Town Square + player streets reduces board noise without hiding ante / day chrome permanently.

## What landed

- `setBoardBlurred(true|false)` toggles `#doomtown-table.board-blurred`
- Enter / leave `gamblin` in `Game.js`
- CSS blurs `#town-square` and `#player-streets` only (hand stays sharp); `pointer-events: none` while blurred
