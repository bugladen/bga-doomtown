# Shootout posse: show + splay attachments

## Ask

Dudes in the shootout panel should display attachments and support click-to-splay (same idea as board).

## Why a parallel stack (not reuse board `#card-*`)

Board goods live under `#card-{dudeId}` via `ensureDudeGoodsStack` / `placeGoodsOnDude`. Shootout posse cards are **copies** (`dt-shootout-dude-{id}`), not the board nodes — so `placeGoodsOnDude` never sees them. Using `createCardHtml` for panel attachments would collide on `id="card-{goodsId}"` with the board copy.

## Approach

- Wrap each posse dude in `.dt-goods-stack.dt-shootout-goods-stack` (always — same habit as town-square always ensuring a stack).
- Dude gets `.dt-goods-anchor`; click reuses `bindGoodsStackSplay`.
- Attachments: shootout-sized faces with ids `dt-shootout-attach-{id}` + `.dt-goods-occupant`, CSS vars `--dt-card-width/height` 78/110 and scaled `--goods-peek`.
- Peek / booted margins mirror town-square (margin on the flex item = stack).
- Extend `goodsStackHasDudeSelection` with shooter/casualty/flee so pick modes don't toggle splay (selection handlers already stopPropagation; belt-and-suspenders).

## Not doing

- Auto-open splay on panel render — tucked by default; click to inspect (matches board setup / opponent attach policy).

## Shipped

- `Utilities`: `getAttachmentsForDude`, `createShootoutAttachmentHtml`, `ensureShootoutDudeGoodsStack`, `placeShootoutAttachmentsOnDude`; selection guard includes shooter/casualty/flee.
- `Setup.renderShootoutPosse`: always wrap + place from `gamedatas.dudeAttachments`.
- CSS: `.dt-shootout-goods-stack` vars 78/110/peek 15; peek+boot margins on the stack flex item (removed booted margin from bare `.dt-shootout-dude` since everything is wrapped now); badge scale shared with `.dt-shootout-attach`.

## Watch

- Mid-shootout attach (rare) only appears after next `showShootoutPanel` rebuild — same as other posse chrome today.
- If peeks still crowd neighbors, nudge peek or gap like town-square follow-ups.
