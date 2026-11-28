# Town Square: splayed goods/spells clipped (+ map jump)

## Ask

Dudes splayed in the town-square have the bottom of the goods/spells cut off (Soul Blast under Slim).

## Cause

`.town-square-cards` needs `overflow-x: auto` (many dudes → horizontal scroll). CSS forces a non-visible Y when X scrolls, so we keep `overflow-y: hidden`. Prior clip fix (`2026-11-25-03`) only padded for the upright Dude + player-color chip (`padding: 6px 4px 12px`).

Splayed attachments use `top: 28px` under the Dude — they hang **28px past** the stack AABB. 12px bottom pad covers ~12px of that; the rest hits the clip edge. Street deeds don't hit this because desktop `.street-deeds` stays `overflow: visible`.

## Fix (clip)

Initially used `:has(.dt-goods-stack-splayed) { padding-bottom: calc(12px + 28px + 8px); }` so empty/tucked TS stayed short.

## Follow-up: splay moves the background map

User: opening a TS goods splay animates the parchment map under the board.

WHY: that `:has` padding bump grew `.town-square-cards` → `#town-square` → `#doomtown-table`. Table uses `background-size: cover` + `background-position: center`, so a height change recenters the map crop — reads as the splay animation dragging the map.

## Fix (map)

Always reserve the splay drop in the default TS pad:

```css
padding: 6px 4px calc(12px + var(--goods-splay-y, 28px) + 8px);
```

Remove the `:has` grow-on-open rule. Trade: tucked TS is ~36px taller permanently — better than map jump. Put `--goods-splay-y: 28px` on `:root` and use it for `.dt-goods-stack-splayed > .dt-goods-occupant { top }` so clip budget and fan offset stay one knob.

## Follow-up: scrollbar flash on far-right splay

User: during the splay animation the horizontal scrollbar briefly appears and the map moves; far-right Dude; suspects wider mid-anim footprint.

WHY yes: occupants transition `left` (−peek → `50% + splay-x`) and `transform` (`none` → `translateX(-50%)`) on the same 0.25s ease. Those don't stay coupled — a mid-frame can be ~`left: 50%` with little translate, so the card hangs ~½ width past the stack AABB. Abspos overflow expands `.town-square-cards` scrollWidth → scrollbar appears (~8px tall webkit) → table height ticks → cover map recenters. Collapsed/final single-goods stay within the Dude column; only the tween spikes.

Fix: always pad inline by `calc(var(--dt-card-width) / 2 + 8px)` so the overhang lands inside padding and never trips overflow. Both sides — close tween can overhang left the same way.

## Not doing

- Changing splay to grow upward at TS (would diverge from street/outfit fan)
- Dropping horizontal scroll / trying overflow-y:visible (CSS won't allow the pair)
- Changing map `background-position` to `top` as the primary fix — would still shift on other board growth; stop the layout jump at the source
- Rewriting goods splay to a single transform tween (cleaner long-term, touches street/outfit too) — padding is enough for TS overflow

## Watch

If someone bumps `--goods-splay-y`, TS pad and fan `top` stay in sync via the var. Location-stack splay still hardcodes `top: 28px` separately — leave unless those collide.

Wide multi-goods fans at rest can still extend past ½ card on the rightmost Dude — if that shows a sticky scrollbar (not just a flash), bump inline pad or reserve from `--splay-x` / goods-count.
