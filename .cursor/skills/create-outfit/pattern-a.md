> Part of **create-outfit**. Open from [SKILL.md](SKILL.md) only when the shape table routes here — keep WHYs intact.

## Pattern A — Passive / Forced / deferred Nightfall via `handleEvent`

For outfit text with **no Actin' menu choice** ("While you have …", "At Nightfall …", cleanup when a pending dude leaves play), override `handleEvent` on the outfit class. Always call `parent::handleEvent($event)` first.

When the card also has Noon Actions, still forward events into each Action:

```php
public function handleEvent(Event $event): void
{
    parent::handleEvent($event);

    foreach ($this->getActions() as $action) {
        $action->handleEvent($event);
    }

    // … outfit-local gates …
}
```

### Identity and scope gates

1. **Event type** — `instanceof EventXxx` (read the event class for field names).
2. **Identity** — `$event->cardId` / `$event->dudeId` / ControllerId match `$this->…`.
3. **Liveness** — outfit is still controlled (`ControllerId > 0`) and at `Home-{id}` when the text requires it in play.
4. **Pending state** — clear stashed ids when the referenced dude is discarded / aced / no longer qualifies.

### Deferred Nightfall check (canonical — The Sloane Gang)

Printed: Noon Action boots a dude in Town Square; **at Nightfall** if still in TS → reward.

WHY stash on the outfit (`PendingDudeId`), not a global: the pending dude is outfit-scoped; serialization on the card survives the day; Nightfall can find it via `getInPlayCardsWithActionsForPlayer`.

```php
if ($event instanceof EventCardDiscardedFromPlay
    && (int) $event->cardId === $this->PendingDudeId
    && $this->PendingDudeId > 0
) {
    $this->PendingDudeId = 0;
    $this->IsUpdated = true;
    return;
}

if ($event instanceof EventDudeAced
    && (int) $event->dudeId === $this->PendingDudeId
    && $this->PendingDudeId > 0
) {
    $this->PendingDudeId = 0;
    $this->IsUpdated = true;
    return;
}

if (!($event instanceof EventNightfallBegin) || $this->PendingDudeId <= 0) {
    return;
}

$dude = $event->world->game->world->getCardById($this->PendingDudeId);
if (!$dude instanceof Dude
    || (int) $dude->ControllerId !== (int) $this->ControllerId
    || !$event->world->game->isTownSquareLocation($dude->Location)
) {
    $this->PendingDudeId = 0;
    $this->IsUpdated = true;
    return;
}

// Auto-resolve when only one legal reward; else EventTransition into a choice GameState.
if ($dude->ModifiedControl > 0) {
    $action->resolveGhostRockReward($event->world->game);
    return;
}

$transition = EventFactory::createTransitionEvent(
    (int) $this->ControllerId,
    $this->Id,
    '24012',          // key on NIGHTFALL_BEGIN_EVENTS.transitions
    $action->Id
);
$event->world->queueEvent($transition);
```

WHY `EventTransition` + hub key (not `nextState` from inside `handleEvent`): Nightfall runs inside `stRunEvents`. Transition events are how card abilities re-enter a player GameState mid-drain — same idea as 7s `createTransitionEvent`.

WHY clear pending on discard/ace: otherwise Nightfall could reward a ghost id or soft-lock a choice state.

### Conditions (hover stamps for pending state)

Outfit pending fields (`PendingDudeId`, …) are **server-only** — clients never see them. When players need to know "which Dude is waiting on Nightfall?", stamp a **Condition** on the Dude (7s Soline/Tomoe pattern).

```php
// Game.php (+ FakeGame + JS mirror constant)
final const SLOANE_GANG_CONDITION = 'The Sloane Gang (Town Square at Nightfall)';

$dude->addCondition(Game::SLOANE_GANG_CONDITION);
$game->notifyAllPlayers('sloaneGangConditionStarted', '', ['cardId' => $dude->Id]);
// … later …
$dude->removeCondition(Game::SLOANE_GANG_CONDITION);
$game->notifyAllPlayers('sloaneGangConditionEnded', '', ['cardId' => $dude->Id]);
```

Client: `appendConditionsRow` in Tippy (`attachImageTextTooltip`); Started/Ended handlers call `refreshTooltipForCard`. Empty log string — UI-only, like 7s Tomoe.

**Pending marker vs permanent label:**

| Use Condition when | Do not reuse that Condition for |
|---|---|
| Something that **starts and ends** in the same day (Noon boot → Nightfall clear) | Forever "has permanent CP from X" — CP already shows on the control badge; a forever stamp never fires Ended |

WHY clear Condition **before** wiping `PendingDudeId` (or load the dude from the pending id first): once the id is 0 you cannot find the Dude to remove the stamp. Outfit `handleEvent` clear paths (left TS / discard / ace / missing Action) must notify Ended too — not only zero the pending field. Helper: `_24012::clearPendingDude` + `Action_24012::clearSloaneGangCondition*`.

### Passive "While …" clauses

Still Pattern A — listen for the events that change the condition (Stash changes, Nightfall discard window, etc.). Prefer mutating durable fields / notifying once on edge transitions rather than recomputing every tick without a no-op gate.

Reference for a stub that still needs this wired: `_24001` Text has a While-GR Nightfall discard passive + a separate Noon Action (Pattern B).

### Do not

- Put player choice menus inside `handleEvent` without a GameState (use Pattern B).
- Invent phase events — use existing `EventNightfallBegin` / Refresh / Booted / DiscardedFromPlay / DudeAced.
- Mutate printed `Dude::$Control` for permanent CP — use Pattern B `BonusControl`.
- Leave a Condition stuck on hover after clearing pending — every clear path must Ended-notify.
