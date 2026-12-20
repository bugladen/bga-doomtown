# Buy Goods / Learn Spell / Invent Gadget Select Dude: orphaned click listener

## Problem
After selecting a Dude in `highNoonBuyGoodsSelectDude` and leaving the state, clicking any previously selectable Dude still applied the yellow selection border (`.dt-buy-goods-selected`).

## Root Cause & WHY
Both `OnEnteringState.js` and `OnUpdateActionButtons.js` invoke `async showHighNoonBuyGoodsSelectDude(args)`.
1. Call #1 runs `clearBuyGoodsDudeUi()`, then yields at `await this.showPlayHand(hand)`.
2. Call #2 runs `clearBuyGoodsDudeUi()` (nothing bound yet), then also yields at `await this.showPlayHand(hand)`.
3. Call #1 resumes and binds `handler1` (`target._dtBuyGoodsClick = handler1; target.addEventListener('click', handler1)`).
4. Call #2 resumes and binds `handler2`, **overwriting** `target._dtBuyGoodsClick` without removing `handler1`.
5. On `onLeavingState`, `clearBuyGoodsDudeUi()` removes `handler2`, leaving `handler1` orphaned on the Dude DOM element forever.

`showHighNoonLearnSpellSelectDude` had the exact same orphaned `_dtLearnSpellClick` bug, and `showHighNoonInventGadgetSelectInventor` had the post-leave `await` race (though it already had defensive `removeEventListener`).

## Fix
- Added per-flow sequence counters (`_buyGoodsDudeUiSeq`, `_learnSpellDudeUiSeq`, `_inventGadgetUiSeq`) bumped on both entry and `clear*Ui()`, dropping any superseded or post-leave continuation after `await this.showPlayHand(hand)`.
- Defensively removed any existing `_dtBuyGoodsClick` / `_dtLearnSpellClick` before re-binding in `applyBuyGoodsDudeHighlights()` and `applyLearnSpellDudeHighlights()`.
- Switched `refreshHighNoonBuyGoodsSelectDudeButtons()` and `refreshHighNoonLearnSpellSelectDudeButtons()` to `this.bga.statusBar.removeActionButtons()`.
- Guarded `.then(...)` in `OnUpdateActionButtons.js` for all three states on the active attachable/inventor ID set so stale continuations never re-add buttons after leaving the state.
