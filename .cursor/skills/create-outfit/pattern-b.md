> Part of **create-outfit**. Open from [SKILL.md](SKILL.md) only when the shape table routes here — keep WHYs intact.

## Pattern B — Noon Actin' Action (`IHasActions` + `Action_NNNNN` + GameState)

Printed **`<b>Noon…</b>`** / **`<b>Noon, Boot:</b>`** / **`<b>Noon, Pay N:</b>`** on an Outfit is a High Noon **Actin'** Action — not a free High Noon button that short-circuits into the card state.

7s analogue: In-Play Action choose list → card-specific state. Doomtown names: `actActin` → `HIGH_NOON_ACTIN_CHOOSE_ACTION` → `transitionToChosenNoonAction` → `State_highNoonNNNNN`.

### Card class

```php
class _NNNNN extends Outfit implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();
        // … fields …
        $this->Actions = [
            new Action_NNNNN(),
        ];
        $this->resetCard();
    }

    // No __wakeup by default — see note below.
}
```

**`__wakeup` — skip while developing / Studio testing.** There are no live BGA tables with old serializations yet; new games construct Actions in `__construct`. Add `__wakeup` only when a production deploy must revive Actions on in-flight games (empty `Actions` → Actin' never lists the card). Same OwnerId trap still applies if `createCardInLocation` skipped `updateActionOwnerIds` — that is fixed at create time, not via wakeup.

```php
// Only when migrating live tables after Actions were added to an existing card:
public function __wakeup(): void
{
    $ref = new \ReflectionProperty($this, 'Actions');
    if (!$ref->isInitialized($this) || $this->Actions === []) {
        $this->Actions = [new Action_NNNNN()];
    }
    if ($this->Id > 0) {
        $this->updateActionOwnerIds($this->Id);
    }
}
```

### Action class

Path: `modules/php/cards/<expansion>/actions/Action_NNNNN.php`  
Extends `CardAction`. Set `$this->Name` with `clienttranslate` — that string is the Actin' list button.

Required overrides:

| Method | Role |
|---|---|
| `isAvailableToPlayer` | parent + outfit unbooted (if Boot cost) + eligible targets exist |
| `getArgsFromAction` | selectable ids / amounts for each GameState id |
| `actFromActionWithId` / resolve helpers | validate, notify, queue events, advance High Noon |

```php
public function isAvailableToPlayer(int $playerId, Game $game): bool
{
    if (!parent::isAvailableToPlayer($playerId, $game)) {
        return false;
    }
    $owner = $this->getOwningCard($game);
    if (!$owner instanceof _NNNNN || $owner->Booted) {
        return false;
    }
    return $this->getEligibleDudes($game, $playerId) !== [];
}
```

WHY gate availability on real targets: Actin' only appears when `getAvailableNoonActionsForPlayer` is non-empty (`argHighNoon` `canActin`). An Action that is "available" with zero legal picks opens a dead-end state.

### Boot as cost

Prefer `EventFactory::createCardBootedEvent` + `world->runEvents(true)` so EventHub notifs stay consistent. Re-load card objects from DB after the drain before stashing pending fields.

```php
$game->world->queueEvent(
    EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
);
$game->world->queueEvent(
    EventFactory::createCardBootedEvent($playerId, $dude->Id, $owner->Id, $this->Id)
);
$game->world->runEvents(true);
```

Call `$action->setUsed($game, true)` (not bare `$action->Used = true` — that skips hover `actionUsed`), set any pending fields, ensure World/DB are in sync, `runEvents(true)`, then `$game->advanceHighNoonAfterPlay()`. See `.cursor/rules/ability-used.mdc`.

### Permanent control points

**Only** mutate `Dude::$BonusControl`, then `refreshDudeAttachmentBonuses($dude)`.

```php
$dude->BonusControl += 1;
$game->refreshDudeAttachmentBonuses($dude);
// ModifiedControl = Control + BonusControl + goods
```

WHY: printed `Control` must survive attachment rebuild; `LocationTrait::refreshDudeAttachmentBonuses` rebuilds ModifiedControl from printed + BonusControl + goods. Mutating `Control` or only `ModifiedControl` is wiped on the next refresh.

Client: notify `dudeControlChanged` with `dude` property array + player `control` total (see `Action_24012::resolveControlPointReward`).

### Ghost Rock rewards

`$game->addGhostRockToStash($playerId, $amount)` + `stash` notify. Pass `outfit_id` when the client should fly GR from the outfit card into Stash.

### Actin' choose list (do not short-circuit)

`actActin` **always** enters `HIGH_NOON_ACTIN_CHOOSE_ACTION` when any Action is available — even if there is only one. WHY: matches 7s UX; Back from the card state returns to the list; future multi-Action outfits stay consistent.

Wire new Actions in `FrameworkActionsTrait::transitionToChosenNoonAction`:

```php
if ($action instanceof Action_NNNNN) {
    $this->gamestate->nextState('NNNNN');
    return;
}
```

Hub transitions (both High Noon **and** Actin choose) need `"NNNNN" => States::HIGH_NOON_NNNNN`.

### GameState class

Path: `modules/php/States/<expansion>/State_highNoonNNNNN.php`  
Namespace: `Bga\Games\doomtown\States\<expansion>`

- `id`: `States::HIGH_NOON_NNNNN` (convention: `4` + 5-digit code → e.g. `4024012`)
- `name`: `highNoonNNNNN`
- Transitions: `'back' => HIGH_NOON_ACTIN_CHOOSE_ACTION`, `'next' => HIGH_NOON`, `'done' => HIGH_NOON_END` as needed
- `#[PossibleAction]` methods call into the Action
- Implement `zombie()` — pick first legal target or `back`

Nightfall choice states: `State_nightfallBeginNNNNN`, id like `270` + code (`27024012`), transition `'events' => NIGHTFALL_BEGIN_EVENTS`, keyed from `NIGHTFALL_BEGIN_EVENTS.transitions["NNNNN"]` via Pattern A `createTransitionEvent`.

### Multi-step Noon (canonical — Law Dogs `_24009`)

When the printed Action needs **two player choices** (e.g. pick target, then pick which of your dudes to boot for a threshold), use **two GameStates**, not one mega-state.

| Step | Constant convention | Example |
|---|---|---|
| 1 (enter from Actin) | `4` + code | `HIGH_NOON_24009` = `4024009` |
| 2 (after first confirm) | `5` + code | `HIGH_NOON_24009_BOOT` = `5024009` |

WHY `5`+code for step 2: keeps step-1 `4`+code free and avoids inventing adjacent hub numbers that collide with phase constants. Grep `States.php` before shipping — see `.cursor/rules/unique-state-ids.mdc`.

**Stash mid-flow on the outfit** (`TargetDudeId`, etc.), same idea as Sloane `PendingDudeId`:

1. Step 1 resolve → write pending field → `gamestate->nextState('boot')`.
2. Step 2 resolve → clear pending → boots / effect → `advanceHighNoonAfterPlay()`.
3. Clear pending on abandon (Back from either step).

**Back semantics (do not conflate):**

| From | Back should | How |
|---|---|---|
| Step 1 (first pick) | Actin' choose list | `Game::actBack()` → `'back' => HIGH_NOON_ACTIN_CHOOSE_ACTION` |
| Step 2 (second pick) | Re-pick step 1 **inside** Actin' | Clear pending; `$game->gamestate->nextState('back')` only — **do not** call `Game::actBack()` |

WHY skip `Game::actBack` on step 2: it clears `CHOSEN_ACTION` and is meant for leaving the Actin flow entirely. Mid-flow Back must keep the player in the card Action.

Hub keys: only step 1 needs `"NNNNN"` on `HIGH_NOON` / `HIGH_NOON_ACTIN_CHOOSE_ACTION`. Step 2 is reached via the step-1 GameState transition map (`'boot' => …`).

### Eligibility: server is source of truth

Gate `isAvailableToPlayer` on a **real legal set**, not "any dude exists":

- Compare **`ModifiedInfluence` / `ModifiedControl` / `ModifiedBullets`**, never printed-only stats when goods/effects can change them.
- When text says **"greater than"**, equal fails — reject at resolve and keep Confirm disabled until the sum clears the bar.
- Filter useless picks in Action helpers (e.g. Law Dogs booters with `ModifiedInfluence <= 0`) so `booterIds` / highlights / zombie / resolve all agree. WHY server-side: client-only filters desync args and let cheats through.

### Bounty / Wanted

Rulebook (`BOUNTY & WANTED`): while a dude has bounty they are Wanted; GR from the bank sits on the dude; no upper limit; remains until leave play or an effect removes it.

```php
$dude->Bounty += 1;
$dude->IsUpdated = true;
$game->updateCardObjectInDb($dude);
$game->notifyAllPlayers(
    'dudeBountyChanged',
    clienttranslate('… ${dude_inject_code} … (bounty: ${bounty})'),
    [
        // … inject codes …
        'card_id' => $dude->Id,
        'bounty' => $dude->Bounty,
        'dude' => $dude->getPropertyArray($game), // required for badge refresh
    ]
);
```

Client: `notif_dudeBountyChanged` → `updateDudeInPlayStats` (repaints wanted strip). Do not invent a second bounty notify. Visual wiring in [wiring.md](wiring.md).

Do **not** invent "opposing" when the text only says "target dude" — any in-play dude the eligibility function accepts is legal (including your own, rarely).

### Availability traps (regression from Sloane / Law Dogs)

| Symptom | Cause | Fix |
|---|---|---|
| Actin' missing with unbooted TS dude | Stale `Location` on World RAM / Deck desync | `getCardObjectFromDb` syncs Location/OwnerId; `isTownSquareLocation` on Deck-backed dude |
| Actin' missing after code deploy (live tables only) | Serialized outfit `Actions === []` | `__wakeup` restores Actions + `updateActionOwnerIds` — **N/A in Studio testing**; restart the table instead |
| Actin' jumps straight into card state | Short-circuit in `actActin` | Always `nextState('actin')` to choose list |
| Action never listed | `OwnerId` 0 / wrong ControllerId | `createCardInLocation` → `updateActionOwnerIds`; ControllerId match in filters |
| Multi-select resets every button paint | `onUpdateActionButtons` re-calls `show*` | Enter owns highlights; button handler **only** refreshes buttons |
| Step-2 Back dumps to High Noon | Called `Game::actBack()` mid-flow | `nextState('back')` only; clear pending on the Action |
| Confirm missing until legal | Hid the button instead of disabling | Always add Confirm; toggle BGA `disabled` class |

### Log / i18n

- Card names in logs: `${outfit_inject_code}` / `${dude_inject_code}` via `getInjectCode()` — not plain Titles; do not put `*_inject_code` in `'i18n'`.
- Exception messages: `clienttranslate(...)`.
- Action `Name` and state descriptions: `clienttranslate(...)`.
