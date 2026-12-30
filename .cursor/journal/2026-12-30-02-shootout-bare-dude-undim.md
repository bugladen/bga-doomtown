# Shootout panel: bare dude click undims the posse

Last session shipped Faster on the Draw `_24231`. Unrelated.

## Ask
In the shootout panel, clicking a character with no attachments should undim that character and undim the rest of the dudes in the posse.

## Context
2026-12-28 shipped the board twin: a bare dude click closes sibling goods fans and does **not** mark the empty stack splayed, so sibling dim CSS drops and everyone returns to opacity 1.

That same note **kept** the occupant gate on Shootout panel stacks. WHY then: Faithful Hound `_24153` auto-splays several opposing goods stacks; collapsing them on a bare-dude click would tuck selectable attachments.

The hole that gate left: splay dude A (posse siblings dim to 0.25), click dimmed bare dude B — click is a no-op, B stays dim, A's fan stays open. During shooter / casualty / actin picks that is the actual pain: the dude you just clicked is still faded.

## Shipped
- `bindGoodsStackSplay`: bare shootout posse stacks now call `releaseBareDudeLocationFocus`, same as board seats.
- `closeOtherGoodsSplaysInShootoutPosse`: only the bare-click path closes sibling posse fans. Occupied-dude toggle still does not collapse other posse fans (2026-12-12 left that as a non-goal; no reason to widen it today).
- Bare stack is never marked splayed.
- Pointer cursor on dimmed bare posse dudes while a sibling fan is open.
- After the close, `restoreShootout24153AutoSplay` re-runs Hound highlights **only** when selectable goods attach nodes are actually in the overlay. WHY restore: otherwise a stray click on a bare opposing dude would tuck the goods the player is supposed to pick. During Hound the auto-splay coming back can re-dim unsplayed dudes; pickability wins in that one state. Shooter / casualty / inspect have no attach-node targets, so the posse stays undimmed. Restore strips old attach click handlers first so we do not stack listeners.

## Verification
Fixture posse: splay A dims B/C to 0.25; click bare B unsplays A and leaves A/B/C at opacity 1. Other posse fan stays independent. Town Square bare-click still undims. Mock Hound restore re-splays the goods stack. Fixture deleted. No live Studio table.

## First ship mistake
StrReplace left an extra `}` after `restoreShootout24153AutoSplay`, which closed the class early and made `Utilities.js` fail to import (`Unexpected token '{'`). `node --check` caught it. Don't trust a fixture whose module never bound.

## Not done
Occupied shootout splay still does not enforce one fan per posse. Flee still skips sibling dim via CSS.
