# Player panel access via this.bga.playerPanels

User pasted what looks like a BGA Studio check: "The player panel elements should not be accessed directly, please use the player panel functions like this.bga.playerPanels.getElement." Flagged `overall_player_board_` in notif_startingGang.

## Plan

- notif_startingGang fallback origin -> `playerPanels.getElement(Number(id))`, same shape as setupPlayerBoards. That returns the game-content slot inside the panel, which is filled with our counters, so it has a real rect. Did not copy 7s5s's `.parentElement.parentElement.parentElement` walk; it depends on BGA internals and the origin doesn't need the outer box.
- notif_victoryPoints wrote `player_score_` text directly. Same class of problem, so moving it to `getScoreCounter(id).setValue`. setValue keeps the old instant update. It's mostly redundant anyway: `bga->playerScore->set` already notifies the front. Kept the client write so the handler contract is unchanged.
- notif_actionCardPlayed had `this.scoreCtrl?.[..]?.toValue(stash)`. The ES Game class has no scoreCtrl, so it was a no-op. Migrating it to getScoreCounter would wake it up and write Ghost Rock into the VP score. Removing it instead.

## Left alone

`updatePlayerStash` (actionCardPlayed) and `updatePlayerStashDisplay` (bountyCollected) don't exist; the real helper is `updateStash`. Both PHP paths change stash without a separate 'stash' notif, so the ghost rock counter goes stale. Out of scope for a lint fix; flagging to the user.

## Done

Verified the three handlers with the real Game module and a stubbed bga in a throwaway local page (stub globalThis.importEsmLib before importing). No live Studio table. No PHP changed.

## Follow-up: stash sync

User said yes. Both handlers now call updateStash directly, like the other payment handlers. Dropped the typeof guards because those guards are what hid the wrong names. Kept the existing argument checks.
ShootoutTrait also sends bountyCollected, so shootout bounties are fixed too. Verified on a local page with the real Game module.
