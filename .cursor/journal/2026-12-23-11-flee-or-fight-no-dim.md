# shootoutFleeOrFight: no sibling dude dim on goods splay

## Ask
At `shootoutFleeOrFight`, do not dim the dudes — it is a multi-select state and dimming makes it hard to see the other cards.

## Change
- `doomtown.css`: scoped the shootout posse goods-splay sibling dim selector with `#dt-shootout-overlay:not(:has(.dt-flee-selectable))` so `.dt-shootout-posse:has(> .dt-goods-stack-splayed) > .dt-goods-stack:not(.dt-goods-stack-splayed)` does not apply `opacity: 0.25` while `shootoutFleeOrFight` selection is active.

## WHY
`bindGoodsStackSplay` listens in the capture phase and splays a dude's attachments when clicked, which previously triggered the `0.25` sibling opacity rule on all other dudes in the posse. During multi-select flee, players need to keep all posse dudes readable while clicking multiple dudes to toggle them. Gating on `#dt-shootout-overlay:not(:has(.dt-flee-selectable))` reuses the existing state-driven class without adding JS state flags.
