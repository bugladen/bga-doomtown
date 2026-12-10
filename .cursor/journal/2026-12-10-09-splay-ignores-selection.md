# Splay no longer blocked by dude selection

Ask: dudes with attachments should splay on click even when selectable/selected. Asked the user which reading; they chose "click-to-splay never blocked by selection" (not permanent splay, not auto-splay on select).

## What / WHY
- `bindGoodsStackSplay` used a bubble listener guarded by `goodsStackHasDudeSelection`. Selection handlers sit on the anchor and stopPropagation, so the guard was redundant AND the splay could never fire mid-pick.
- Now: capture-phase listener on the stack, no guard, does not stop the event (pick still goes through). Deleted `goodsStackHasDudeSelection` (unused) and updated shootout-panel-select.mdc which told people to extend it.
- Side effect: every click on a selectable dude with attachments toggles splay (second click collapses). Accepted per user choice; if it feels janky, the alternative is open-only (openGoodsStackSplay) while selecting.
- No JS test harness in repo; not covered by php tests. Not verified in browser.
