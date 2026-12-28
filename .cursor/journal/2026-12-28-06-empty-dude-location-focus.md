# Empty dude click: unsplay siblings, leave the rest undimmed

Last session: Buy Goods hand highlight CSS. Unrelated to the first ask; this note is the location-click work.

## Ask (original)
Clicking a dude with no attachments at a location should undim that dude, unsplay any other dude splayed there, and dim the others — same as clicking a dude with attachments.

## Correction
If the clicked dude has **no attachments**, do **not** dim the other dudes. Still undim the clicked dude and unsplay any sibling fan.

## Why the first ship dimmed
I reused `.dt-goods-stack-splayed` on the empty stack so sibling-dim CSS would fire. That made a bare click look like a goods splay. The correction says a bare dude is not a fan focus: closing the other splay is enough to undim everyone, because dimming only applies while some stack at that seat is splayed.

## Decision
On a board-location / Town Square click with zero occupants: close other goods splays at that seat and refresh metrics. Do **not** add `.dt-goods-stack-splayed` to the bare stack.

Keep the occupant gate on Shootout panel stacks. Auto-splay (Faithful Hound) can open several posse goods at once; collapsing them because someone clicked a bare dude would tuck selectable attachments.

Keep pointer cursor on bare dudes at an open location / Town Square — they still need a click to close a neighbor's fan.

If a leftover empty stack still carries the splay mark from the first ship, strip it on that click so dimming cannot stick.

## Shipped (after correction)
- `releaseBareDudeLocationFocus`: close sibling fans, strip any empty-stack splay mark, refresh metrics. Bare click no longer calls `toggleGoodsStackSplay`.
- Fixture: A splay dims B/C; bare B click unsplays A and leaves A/B/C at opacity 1. Town Square same. Fixture deleted.

The first reuse of the splayed class was the wrong lever. Dim CSS is doing its job; the bare click just needed to clear the fan that caused the dim.

## Follow-up: empty deeds / Outfit
User: update deeds to mirror the same pattern. Reading that as the location-level twin of the bare-dude correction.

Deed with dudes already matches a dude with attachments: click the anchor, splay, dim sibling locations on the row.

Deed with **no** dudes currently bails in `bindLocationStackSplay` (`!has-occupants`). If a neighbor is splayed, that empty deed stays at 0.25 and the neighbor stays open — same hole bare dudes had.

Plan: click on an empty location anchor closes other splayed locations on that player's street (same close set as `openLocationStackSplay`, including other Outfits). Do **not** mark the empty stack splayed, so the row does not dim. Outfit and Out-of-Town deeds share the location-stack click path, so they get the same treatment.

Keep deed-with-dudes toggle as-is: that fan is the nested content, and dimming siblings is the splay focus.

## Shipped (deeds)
- `bindLocationStackSplay`: empty stacks call `releaseBareLocationFocus` instead of returning.
- `collectSplayedLocationsToClose` shared with `openLocationStackSplay`.
- CSS pointer on empty anchors while a neighbor on that row / OOT is splayed.

Fixture: splay deed A (has a dude) dims empty deed, Outfit, deed B. Click empty deed → A unsplays, all anchors opacity 1, empty stack not marked splayed. Empty Outfit same. Deed B with dudes still splays and dims the row. First fixture pass used 300ms and caught mid-transition opacity; 400ms was clean. Fixture deleted. Hard-refresh after SFTP. No Studio table.

Assumption: "deeds with dudes" meant the location layer next to the dude work, and the empty-deed hole was the missing twin. If they actually wanted deeds-with-dudes to stop dimming neighbors, that would undo location splay focus and I would not do it without a clearer ask.
