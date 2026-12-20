# `notif_cardValueChanged` clobbered `cardProperties` before `attachGoods` badge pulse

## Bug
When equipping La Quema (`_24145`, `+1` Bonus bullet and `+3` value) to a Dude, the Dude's `.dt-card-bullets` badge updated to the new number without pulsing.

## Root Cause & WHY
1. `LocationTrait::refreshDudeAttachmentBonuses()` updates `ModifiedBullets`, `ModifiedInfluence`, `ModifiedControl`, and `ModifiedValue`, and then drains `EventCardValueChanged` (added for La Quema's `+3` value) **before** `actConfirmBuyGoodsDude()` emits `attachGoods`.
2. `EventHub::handleCardValueChanged()` sends `cardValueChanged` with `'card' => $card->getPropertyArray($this)` — which already contains the updated `modifiedBullets`.
3. `notif_cardValueChanged` in `modules/js/Notifications.js` spread the entire `args.card` into `this.cardProperties[cardId]`.
4. When `notif_attachGoods` arrived immediately afterward and called `updateDudeInPlayStats(args.dude, { pulseChanged: true })`, `prev.modifiedBullets` was already equal to `merged.modifiedBullets`, so the diff saw no change and skipped `pulseDudeStatBadge()`.

## Fix
- Updated `notif_cardValueChanged` in `modules/js/Notifications.js` to only merge `value` and `modifiedValue` when `this.cardProperties[cardId]` already exists, preserving the previous stat values so the subsequent `updateDudeInPlayStats(..., { pulseChanged: true })` (from `attachGoods`, `tradeGoods`, `cardDiscardedFromPlay`, etc.) still detects the stat delta and pulses the badge.
- Bumped `tradeGoods` queue duration in `modules/js/Notifications.js` from `500` ms to `650` ms per `badge-value-pulse.mdc`.
