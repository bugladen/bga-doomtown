# Buy Goods: hand goods highlight should match dude solid select

Last session shipped Shotgun `_24151`. Unrelated to this UI ask.

User: highlight around buyable goods in hand during `highNoonBuyGoodsSelectGoods` needs the same pattern as dudes in `highNoonBuyGoodsSelectDude`.

## What I found

Dude pick uses Call Out solid select on `.dt-card-face`: 2px cyan outline, offset 2px, soft glow; hover hotter; selected 3px yellow.

Hand buyable cards get `.dt-hand-buildable`, which *tries* the same outline + glow on `.bga-cards_card`. `#starting-hand .bga-cards_card { outline: none !important }` kills the ring. Same trap as the 2026-12-10 hand-action note. Dec 13 left hand staged/selected as drop-shadow for that reason, and also noted hand-buildable glow — but the outline never actually painted.

So goods currently show (at best) a wrapper box-shadow / selected yellow drop-shadow. Dudes show a crisp face-hugging cyan ring. That is the mismatch.

## Decision

Paint the solid select on `.dt-hand-card-front` (the hand analogue of `.dt-card-face`). Outline is not inherited, so the wrapper `outline: none !important` does not kill a face outline.

`.dt-hand-buildable` is shared with Build Deed / Recruit / Learn Spell / Invent / Long Strides horses. Same class is what Buy Goods uses, so fixing the class fixes this state and keeps other hand picks consistent. User named Buy Goods specifically; I am not inventing a second class.

Selected buyable goods should switch to the same yellow face outline as a selected dude. Suppress the generic yellow drop-shadow on `.dt-hand-buildable:has(.selected)` so the two cues do not stack. Keep the lift.

Staged goods on the dude-pick step stay drop-shadow yellow — that is locked-in context, not the available-goods ask.

## Shipped

CSS only in `doomtown.css`. JS already toggles `.dt-hand-buildable` in `applyHandBuyGoodsHighlights`. No PHP. No test suite change.

Fixture at `http://127.0.0.1:8765` (deleted after): computed outline/offset/glow on the goods face matched the dude face for available, hover, and selected. Studio table was not on the primary monitor, so no live Buy Goods pass. Hard-refresh after SFTP.

Felt right: the Dec 13 note already wanted hand-buildable to use this vocabulary; the wrapper `outline: none !important` was why it never looked like the dudes. Painting the face is the same WHY as board cards, not a new highlight language.
