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
| Silver bullet / "This dude is a stud" | `clienttranslate('Stud')` | `ShootoutTrait::getEffectiveBulletType()` makes the host a Stud (`_24156` Pearl-Handled Revolver uses `Bullets = 0`, `Shooter = 'Stud'`) |
| Brass bullet (DTDB "Bonus N") | `clienttranslate('Bonus')` | Adds `Bullets` of the host's existing Stud/Draw type without forcing Draw (`_24151` Shotgun) |
| Draw bullet (rare) | `clienttranslate('Draw')` | Forces Draw type |

`Goods::getPropertyArray()` automatically re-reads printed `Bullets` / `Influence` / `Control` / `Shooter` via `printedCombatStats()`, and `LocationTrait::refreshDudeAttachmentBonuses()` folds them into the host Dude's `ModifiedBullets` / `ModifiedInfluence` / `ModifiedControl` (clamped at `>= 0`).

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
