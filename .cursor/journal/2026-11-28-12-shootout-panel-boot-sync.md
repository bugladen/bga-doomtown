# Shootout panel: sync boot/unboot

## Ask

When a card boots during a shootout, the shootout-panel copy must boot too (same for unboot).

## Cause

`notif_cardBooted` / `notif_cardUnbooted` only touched `#card-{id}` + `cardProperties`. Posse faces are separate DOM clones (`dt-shootout-dude-{id}` / `dt-shootout-attach-{id}`) — intentional, see `2026-11-28-05-shootout-posse-attachments.md` (board id collision). Booting the board node never flips `dt-shootout-dude-booted` / attach `dt-booted`.

Panel rebuilds (`showShootoutPanel`) *would* pick up booted if `gamedatas.shootout.*Posse[].booted` / `dudeAttachments[].booted` were updated — they weren't either, so even a later rebuild could stay wrong until server re-sends posse args.

## Fix

`Notifications.syncShootoutPanelBooted(cardId, booted)` called from both boot notifs:

1. Patch `gamedatas.shootout.leaderPosse` / `markPosse` and `dudeAttachments` booted flags (so rebuilds stay correct).
2. Toggle `.dt-shootout-dude-booted` on the posse clone (CSS `:has` margins already cover AABB gap).
3. Toggle `.dt-booted` on `#dt-shootout-attach-{id}` + `refreshGoodsStackMetrics` for tucked goods layout.

WHY class toggle instead of full `showShootoutPanel` rebuild (unlike `notif_dudeBountyChanged`): boot already has a CSS rotate transition on the board; a panel rebuild would destroy tippies / selection handlers mid-pick (shooter/casualty/flee). Class flip matches board behavior and keeps pick UI alive. Bounty sync rebuilds because badges need HTML rewrite; boot is class-only.

## Not doing

- PHP changes — server already notifies `cardBooted`; this is pure client mirror.
- Auto-rebuild on every boot — too destructive for selection states.

## Follow-up: animate panel boot (same day)

User: panel boot must animate, not snap.

Cause: `.dt-card` has `transition: transform 0.5s ease`; shootout dudes rotate `.dt-shootout-dude-art` which had none. Attachments already animate (they are `.dt-card`).

Fix: same 0.5s ease on `.dt-shootout-dude-art` + `.dt-shootout-shooter-badge` (counter-rotate stays in sync). Class toggle from `syncShootoutPanelBooted` is what makes the transition fire — rebuild would still snap.
