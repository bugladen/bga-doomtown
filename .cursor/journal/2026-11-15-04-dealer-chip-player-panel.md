# Dealer chip on player panel

## WHY

Players need a visible Dealer marker after the coin toss (and later after lowball). BGA player panels already expose a game-specific-content slot; 7s5s fills it with first-player / turn-order chrome. Doomtown only needed the Dealer chip for now.

## What landed

- Chip asset at `img/icons/dealer.png`
- `setupPlayerBoards` injects `.dt-player-board` + hidden `#dealer-chip-{id}` via `this.bga.playerPanels.getElement`
- `updateDealerChip` toggles `.dealer-chip-hidden` (7s5s class-toggle pattern)
- Called from setup (`gamedatas.dealer`) and `notif_dealer`

## Not yet

- Animate chip move between panels
- Lowball reassignment of Dealer (server already notifies via same notif name when wired)
