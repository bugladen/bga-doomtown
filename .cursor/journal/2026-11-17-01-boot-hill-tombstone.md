# Boot Hill tombstone pile token

## WHY

Aced cards go to Boot Hill (not discard). Players need the same public face-up pile UI as discard so they can inspect aced cards.

## What landed

- Location helper `BootHill-{playerId}` via `getPlayerBootHillName`
- `getAllDatas` exposes `players[id].bootHill` card props (mirror of discard)
- Tombstone token below discard in street pile icons (`dt-home-boothill` + `img/icons/tombstone.png`)
- Click opens discard-style overlay titled Boot Hill
- World build includes Boot Hill locations

## Not yet

- Ace / casualty paths that move cards into Boot Hill
- Notifs that refresh `bootHill` after ace (UI reads gamedatas; live updates need a notif later)
