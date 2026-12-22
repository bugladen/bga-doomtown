> Part of **create-good**. Open from [SKILL.md](SKILL.md) when the Good has printed stat bonuses, trade/attach restrictions, or passive/forced `handleEvent` traits.

## Printed combat & stat modifiers

Set printed modifiers in `__construct()` before `$this->resetCard()`:

```php
$this->Bullets = 1;                         // null when none; 0 for Stud +0
$this->Influence = null;                    // int bonus or null
$this->Control = null;                      // int bonus or null
$this->Shooter = clienttranslate('Bonus');  // '' | 'Stud' | 'Bonus' | 'Draw'
```

### `Shooter` values

| Printed icon / text | `$this->Shooter` | Runtime effect |
|---|---|---|
| No bullet bonus | `''` | None |
| Silver bullet / "This dude is a stud" | `clienttranslate('Stud')` | `LocationTrait::getDudeAttachmentBulletType()` makes the host a Stud on board seats (`Dude::getPropertyArray()['shooter']`) and in shootouts (`ShootoutTrait::getEffectiveBulletType()`), and `refreshDudeAttachmentBonuses()` persists `Dude::ModifiedShooter` and queues `EventCardBulletTypeChanged` on `Draw` ↔ `Stud` transitions (`_24156` Pearl-Handled Revolver uses `Bullets = 0`, `Shooter = 'Stud'`) |
| Brass bullet (DTDB "Bonus N") | `clienttranslate('Bonus')` | Adds `Bullets` of the host's existing Stud/Draw type without changing bullet type (`_24151` Shotgun); ignored by `getDudeAttachmentBulletType()` |
| Draw bullet (rare) | `clienttranslate('Draw')` | Forces Draw type on board seats and in shootouts; queues `EventCardBulletTypeChanged` on transition |

`Goods::getPropertyArray()` automatically re-reads printed `Bullets` / `Influence` / `Control` / `Shooter` via `printedCombatStats()`, and `LocationTrait::refreshDudeAttachmentBonuses()` folds them into the host Dude's `ModifiedBullets` / `ModifiedInfluence` / `ModifiedControl` (clamped at `>= 0`) and `ModifiedShooter` (queuing `EventCardBulletTypeChanged` when `previousShooter !== newShooter`). On the client, `updateDudeInPlayStats(dude, { pulseChanged: true })` diffs `prev.shooter !== merged.shooter` to flip and pulse `.dt-card-bullets` automatically, while temporary shootout-only overrides (e.g. Dave `_24086` all-Draw) stay separate on `ShootoutTrait::getEffectiveBulletType()` / `panelBulletTypes`.

## Passive host Value bonus ("This dude gets +N value")

Override `Goods::getHostValueBonus(): int` on the card class (canonical: **La Quema `_24145`**):

```php
public function getHostValueBonus(): int
{
    return 3;
}
```

- `LocationTrait::refreshDudeAttachmentBonuses()` sums `getHostValueBonus()` across attached Goods and applies the delta to `Dude::ModifiedValue` via `Dude::AppliedAttachmentValueBonus` (mirroring `AppliedLocationValueBonus` for Cattle Market `_24122`), so attach / trade / discard never double-add or wipe Rank + Kung Fu or location bonuses.
- `refreshDudeAttachmentBonuses()` queues `EventCardValueChanged`, adds the updated `$dude` to `world`, and drains `runEvents(true)` so `EventHub::handleCardValueChanged()` fires `cardValueChanged` immediately on attach, trade, and detach (logging `gets +N value from ${source_inject_code}` for non-Deed sources).
- On the client, `notif_cardValueChanged` only merges `value` / `modifiedValue` into `this.cardProperties[id]` and pulses `.dt-card-value`, preserving other stat deltas so subsequent `attachGoods` / `tradeGoods` notifications still detect and pulse `.dt-card-bullets`, `.dt-card-influence`, etc.

## Trade restriction ("This card cannot be traded")

Override `Goods::canBeTraded()` on the card class:

```php
public function canBeTraded(): bool
{
    return false;
}
```

Both `LocationTrait::getTradableGoodsOnDude()` and `FrameworkActionsTrait::actTradeGoods()` already check `$goods->canBeTraded()`.

## Passive / Forced traits (`handleEvent`)

- Prefer typed world events under `modules/php/world/events/` (`.cursor/rules/world-events.mdc`) over ad-hoc side effects.
- Always call `parent::handleEvent($event)` so composites (if the Good also implements `IHasActions` or `IHasReacts`) still receive `EventNightfallRefresh` and other framework events.
- Guard every passive/forced reaction on `$this->isInPlay()` (attached to a Dude in play) so copies in hand, deck, discard, or Boot Hill never trigger.
- Look up the host Dude via `preg_match('/^Dude-(\d+)$/', $this->Location, $m)` — do not cache host Dude objects across turns (Goods can be traded between Dudes).
- When a Goods trait alters host Dude stats or conditions, notify with the updated `dude` payload and pass `{ pulseChanged: true }` on the client (`.cursor/rules/badge-value-pulse.mdc`).
