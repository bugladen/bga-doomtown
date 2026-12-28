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
| Silver bullet / unconditional "This dude is a stud" | `clienttranslate('Stud')` | `LocationTrait::getDudeAttachmentBulletType()` makes the host a Stud for attachment math and `ModifiedShooter`. Board seats and hover read `getDudeCurrentBulletType()` (attachment type unless a shootout override is active). `refreshDudeAttachmentBonuses()` queues `EventCardBulletTypeChanged` (`shootoutOnly` false) on `Draw` ↔ `Stud` transitions (`_24156` Pearl-Handled Revolver uses `Bullets = 0`, `Shooter = 'Stud'`). A Shootout ability that *makes* the dude a stud is Pattern B (`_24160`), not printed `Shooter = Stud` |
| Brass bullet (DTDB "Bonus N") | `clienttranslate('Bonus')` | Adds `Bullets` of the host's existing Stud/Draw type without changing bullet type (`_24151` Shotgun); ignored by `getDudeAttachmentBulletType()`. After attach, host `ModifiedBullets` already includes this `+N` — ability text that says "this dude's bullet rating" reads that folded total |
| Blue +N **and** text "This dude is a stud", possibly conditional | Printed `Shooter = Bonus`; Stud comes from `getEffectiveShooter()` | Do **not** bake Stud into printed `Shooter` when the grant can shut off (`_24149`) |
| Draw bullet (rare) | `clienttranslate('Draw')` | Forces Draw for attachment math and `ModifiedShooter`; board seats follow `getDudeCurrentBulletType()` (a shootout override can still flip it); queues `EventCardBulletTypeChanged` (`shootoutOnly` false) on transition |

`Goods::getPropertyArray()` automatically re-reads printed `Bullets` / `Influence` / `Control` / `Shooter` via `printedCombatStats()`, and `LocationTrait::refreshDudeAttachmentBonuses()` folds **effective** attach bullets (`getEffectiveBullets($game)`) into the host Dude's `ModifiedBullets` / `ModifiedInfluence` / `ModifiedControl` (clamped at `>= 0`) and `ModifiedShooter` from `getDudeAttachmentBulletType()` (which reads `getEffectiveShooter($game)`). Board seats and Dude hover read `Dude::getPropertyArray()['shooter']` = `getDudeCurrentBulletType()` so a shootout Stud/Draw override shows on the board copy as well as the panel. Do **not** write that override into `ModifiedShooter`. On the client, `notif_dudeBulletTypeChanged` repaints the **board** bullets badge; panel pulse-then-swap stays on `notif_shootoutPanelBulletTypes`.

## Conditional attach bullets / Stud (canonical `_24149`)

When text can turn the printed bonus or Stud grant off (Bowie Knife: *"If there is an unbooted non-Melee Weapon in the opposing posse, Bowie Knife provides no bullet bonus and does not make this dude a stud"*):

```php
public function hasConditionalAttachmentStats(): bool
{
    return true;
}

public function getEffectiveBullets(?Game $game = null): ?int
{
    return $this->isSuppressed($game) ? 0 : $this->Bullets;
}

public function getEffectiveShooter(?Game $game = null): string
{
    return $this->isSuppressed($game) ? $this->Shooter : clienttranslate('Stud');
}
```

- Keep printed `Bullets` / `Shooter` matching the JPG. Hover stays printed. Gameplay reads the effective hooks.
- Outside a shootout there is no opposing posse, so the grant is fully on.
- Shutoff keys off the **Weapon card** being unbooted, not the host Dude. Booting the dude does not restore the knife. A Melee Weapon does not count as a non-Melee Weapon.
- A Dude While (Erik `_24070` "While Erik has a Melee Weapon, he is a stud") still applies after goods grants, via `getAbilityShooterOverride()`. Suppressing Bowie Knife does not strip Erik's own Stud.
- Override `hasConditionalAttachmentStats()` so `refreshConditionalGoodsAttachmentBonuses()` re-folds the host when the predicate can change without attaching/detaching this card.
- Sweep call sites already wired: shootout begin (call-out + job), `EventShootoutStarted`, `notifyPosseSync()`, Goods boot/unboot (EventHub persists Goods `Booted` **before** the sweep — `getGoodsAttachedToDude` reads DB), `EventCardDiscardedFromPlay` for Goods, dude ace/discard (casualty discard of attachments does **not** raise `EventCardDiscardedFromPlay`; the dude leave-play handler sweeps), `attachGoodsToDude`, `clearShootoutState`.
- Restore coverage: boot of the opposing Weapon (`EventCardBooted`), discard of that Weapon, ace/discard of its host, sending that dude home (Pistol Whip — gun stays attached but leaves the opposing posse, `notifyPosseSync` sweeps). Booting the **dude** does not restore. Another remaining unbooted non-Melee Weapon keeps shutoff on.
- Regression restore path: fire `EventCardBooted` and `runEvents(true)`. Setting `Booted` in DB and calling the sweep yourself would miss the persist-before-read bug.
- Bowie restore always changes `ModifiedBullets` (`+0` ↔ `+1`), so `dudeBulletsChanged` ships the new shooter. `refreshDudeAttachmentBonuses` only drains that bullets event when bullets actually change. A card that only toggles Stud with `+0` bullets still persists `ModifiedShooter` and **queues** `EventCardBulletTypeChanged` (`shootoutOnly` false). EventHub now handles that event and sends `dudeBulletTypeChanged` for the board badge, but refresh still does **not** drain a type-only change. Attach / trade / later `runEvents` usually deliver it; if you ship a +0 Stud-only toggle, drain `EventCardBulletTypeChanged` yourself or the board type can stay stale until the next paint.
- Rapier `_24174` uses the same opposing-gun shutoff for bullets only (`+2` → `+0`) and also prints *"This dude gets +1 value"* (`getHostValueBonus(): 1`). Reuse these hooks; do not invent a second fold path. Rapier is a 4.2 Weapon, not a hand Shootout attach.

Do **not** implement this as printed `Shooter = Stud` plus a later subtract: board type would stay Stud unless `getDudeAttachmentBulletType()` was also gated. Do **not** put the predicate only in the knife's `handleEvent`: opposing gun boot/discard would never reach that card.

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

## Conditional host Value bonus ("+N value for the purpose of opposing card effects")

Override `Goods::getHostValueBonusForOpposingEffects(): int` on the card class (canonical: **Tusk `_24154`**):

```php
public function getHostValueBonusForOpposingEffects(): int
{
    return 5;
}
```

- Intentionally does **not** modify `Dude::ModifiedValue`, own card effects, or the board value badge.
- `Dude::getValueForCardEffect(?Game $game, int $effectControllerId): int` adds attached Goods' `getHostValueBonusForOpposingEffects()` when `$effectControllerId > 0 && $effectControllerId !== $this->ControllerId`.
- `Dude::getGrit(?Game $game = null, int $effectControllerId = 0): int` delegates to `getValueForCardEffect()` before the `1–13` clamp when `$effectControllerId > 0` (e.g. Soul Blast `Action_24181`). See `.cursor/rules/dude-value-for-card-effects.mdc`.

## Trade restriction ("This card cannot be traded")

Override `Goods::canBeTraded()` on the card class:

```php
public function canBeTraded(): bool
{
    return false;
}
```

Both `LocationTrait::getTradableGoodsOnDude()` and `FrameworkActionsTrait::actTradeGoods()` already check `$goods->canBeTraded()`.

## Immunity / veto (`eventCheck`) — canonical `_24179`

When printed text says the host **cannot** be affected in a certain way (Fancy New Hat: *"This dude's influence cannot be reduced by other players' abilities"*):

1. Create a typed **permission** event (`EventCardInfluenceReducing`) — the *ing* event, not the *Changed* result.
2. Call `World::eventCheck($event)` **before** boot / mutate so the Good can throw `UserException`.
3. Override `eventCheck` on the Goods class; call `parent::eventCheck($event)` first.

```php
public function eventCheck(Event $event): void
{
    parent::eventCheck($event);

    if (!($event instanceof EventCardInfluenceReducing) || !$this->isInPlay()) {
        return;
    }
    if (preg_match('/^Dude-(\d+)$/', $this->Location, $matches) !== 1) {
        return;
    }
    if ((int) $matches[1] !== (int) $event->cardId) {
        return;
    }

    $hostControllerId = (int) $event->controllerId;
    $game = $event->world->game ?? null;
    if ($game !== null) {
        $host = $game->getCardObjectFromDb((int) $matches[1]);
        if ($host instanceof Dude) {
            $hostControllerId = (int) $host->ControllerId;
        }
    }
    if ((int) $event->playerId === $hostControllerId) {
        return; // own abilities still apply
    }

    throw new UserException(clienttranslate(
        'This dude\'s influence cannot be reduced by other players\' abilities.'
    ));
}
```

### Scope (DT2e text + AEG FAQ)

- **Abilities** are bold timing paragraphs (`Noon:`, `Shootout:`, …). **Traits** are plain text. Hustings `_24110` is a trait — the hat does **not** block it.
- **"Other players"** keys off ability controller vs host `ControllerId`. Own Mayor's Office −1 still applies.
- **Not retroactive.** A −1 already on the dude stays after the hat attaches. Only later ability reductions are vetoed.
- Nightfall expiry of a temporary +1 is the effect ending, not an ability reducing influence.
- Losing a goods +influence because that goods left play is not this event.
- Do **not** follow a broader "any subsequent influence reduction is ignored" reading — printed DT2e text and the FAQ both limit the hat to other players' abilities.
- A +1 from an opposing ability is legal. Do not "fix" a live +1 as a hat bug.

### Call sites

- Choke: `LocationTrait::eventCheckAbilityInfluenceReduction($dude, $sourceId, $amount)` resolves the ability controller from the source card, then `eventCheck`s `EventCardInfluenceReducing`.
- `addTurnInfluenceToDude` / `addNextNoonInfluenceToDude` already call that helper when `$amount < 0`.
- Player-choice abilities that boot first must also call the helper **before** `EventCardBooted` (Mayor's Office `Action_24105` minus path). A throw after boot would leave the deed booted and Used.
- New DT2 abilities that reduce influence must go through those helpers (or the same pre-boot check): Encroaching Darkness `_24005`, E.B. Farnum `_24038`, Blood Curse `_24189`. Thirst for Blood `_24254` reduces **your** dude — the hat allows that.

### Do not

- Veto on `EventCardInfluenceChanged`. That event fires after `ModifiedInfluence` has already moved.
- `queueEvent` the Reducing event. `World::queueEvent` catches the throw and logs it, so the rest of the ability would still run.
- Call `eventCheck` from `handleEvent`. `runEvents` does not catch `UserException`.
- Floor or restore influence inside `refreshDudeAttachmentBonuses`. That would also block Hustings and Nightfall expiry.
- Rely on a test that keeps the hat in World RAM from attach. Rebuild `World` the way a later BGA click does (`fresh World still rejects opposing Mayor's Office -1`).

`World::buildWorld()` loads `Dude-{id}` attachments so the hat's `eventCheck` runs on a fresh request. See [wiring.md](wiring.md).

## Passive / Forced traits (`handleEvent`)

- Prefer typed world events under `modules/php/world/events/` (`.cursor/rules/world-events.mdc`) over ad-hoc side effects.
- Always call `parent::handleEvent($event)` so composites (if the Good also implements `IHasActions` or `IHasReacts`) still receive `EventNightfallRefresh` and other framework events.
- Guard every passive/forced reaction on `$this->isInPlay()` (attached to a Dude in play) so copies in hand, deck, discard, or Boot Hill never trigger.
- Look up the host Dude via `preg_match('/^Dude-(\d+)$/', $this->Location, $m)` — do not cache host Dude objects across turns (Goods can be traded between Dudes).
- When a Goods trait alters host Dude stats or conditions, notify with the updated `dude` payload and pass `{ pulseChanged: true }` on the client (`.cursor/rules/badge-value-pulse.mdc`).

### "After this card enters play" (`EventCardEnteredPlay`)

Canonical: **Tusk `_24154`** (`After this card enters play, draw a card.`).

- Listen for `EventCardEnteredPlay` in `handleEvent(Event $event)`, guarding on `(int) $event->cardId === $this->Id && $this->isInPlay()`.
- **Log ordering after equip**: `FrameworkActionsTrait::attachGoodsToDude()` defaults `$emitEnteredPlay = true`, while callers that emit an `attachGoods` notify (`actAttachBuyGoods`, `resolveInventGadget`, `Action_24117`) pass `false` and call `$this->raiseCardEnteredPlayEvent($goods, $playerId, $goods->Location, ...)` **immediately after** `notifyAllPlayers('attachGoods', ...)`. Any new attach path that notifies `attachGoods` should follow the same pattern so enter-play logs appear after the equip log.
- **Drawing a card from a Good trait (7s5s exemplar)**:
  - Check both `Deck-{id}` and `Discard-{id}` are not empty before calling `$game->playerDrawCard($playerId)` (catch `SystemException` defensively).
  - Send a **private** `drawCard` notify to the controller detailing the drawn card (`clienttranslate('Private: You drew ${card_inject_code} because of ${source_inject_code}.')`, with `card_inject_code`, `source_inject_code`, and `'card' => $drawn->getHandPropertyArray($game, $playerId)`).
  - Send a **public** `message` notify (`clienttranslate('${player_name} drew a card because of ${card_inject_code}.')`) and call `$game->notifyPlayerDeckCount($playerId)`.
