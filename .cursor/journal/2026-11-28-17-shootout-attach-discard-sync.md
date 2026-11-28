# Shootout panel: remove attach clone on discard

## Ask

When a goods/spell is discarded from a Dude during a shootout, peel the shootout-panel attach face too (not just the board `#card-{id}`).

## Cause

Same DOM-copy split as boot sync (`2026-11-28-12`, `2026-11-28-05`): posse attachments are `#dt-shootout-attach-{id}`, not `#card-{id}`. `notif_cardDiscardedFromPlay` only called `removeCardNode` (board id). Dave discarding a Hex / sidekick casualty left a ghost face on the panel. `gamedatas.dudeAttachments` also stayed stale, so a later `showShootoutPanel` rebuild could resurrect the discarded card.

## Fix (client mirror — no new PHP notif)

Server already sends `cardDiscardedFromPlay` via EventHub. Mirror boot sync:

1. Filter `gamedatas.dudeAttachments` by card id (so rebuilds stay clean).
2. `syncShootoutPanelAttachmentRemoved(cardId)` — destroy tippy, remove `#dt-shootout-attach-{id}`, refresh that shootout goods stack.
3. Bonus: when the board node was in a `.dt-goods-stack`, refresh board tuck metrics too (was only refreshing location stacks — wrong for attachments).

WHY class/DOM peel instead of `showShootoutPanel` rebuild: same as boot — keep shooter/casualty/flee selection handlers alive mid-pick.

## Not doing

- Separate `shootoutAttachmentRemoved` notification — redundant with `cardDiscardedFromPlay`.
- Mid-shootout *attach* live add to panel — still waits for next rebuild (journaled as Watch in posse-attachments note). Symmetric if it bites.
- Ace path for goods — user asked discard; sidekicks/Hexes go through discard.

## Feel

Tiny follow-through on the attach-clone work. Dave's React was the obvious repro.
