# Booted goods/spells not centered when splayed

## Ask

Booted Goods and spells splayed on a Dude are not centered under the fan slot.

## Cause

Two rules, equal specificity `(0,3,0)`:

1. `.dt-goods-stack.dt-goods-stack-splayed > .dt-goods-occupant` → `transform: translateX(-50%)`
2. `.dt-card.dt-booted:not(.dt-location-occupant)` (later in the file) → `transform: rotate(90deg)`

Later wins → boot drops the centering translate. Card's **left edge** lands on `50% + --splay-x` instead of its visual center. Location occupants already had the combined rule; goods did not.

## Fix

```css
.dt-goods-stack.dt-goods-stack-splayed > .dt-goods-occupant.dt-booted {
    transform: translateX(-50%) rotate(90deg);
}
```

WHY scoped to **splayed only**: collapsed tuck positions via negative `left` peek without `translateX(-50%)`. A always-on combined rule (like location occupants) would shift tucked booted attachments left by half a card width.

## Not the metrics

`refreshGoodsStackMetrics` already uses booted visual width (`--dt-card-height`) for `--splay-x` — spacing was fine; only the CSS transform cascade was wrong.
