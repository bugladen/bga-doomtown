> Part of **create-action**. Open from [SKILL.md](SKILL.md) for any Action card played from hand (Job or not).

## Pattern — Hand Action via Actin'

### WHY Actin' merge (not a separate hub)

Rulebook 4.7 (use a Noon ability in play) and 4.8 (use a Noon ability on an Action card in hand) are the same player intent: “make a Noon play.” The client already had **Actin'**. Hand Actions appear in `getAvailableNoonActionsForPlayer` alongside in-play Actions; choosing one branches:

| Choice | Flow |
|---|---|
| In-play Noon Action | `transitionToChosenNoonAction` → card GameState (Dude/Outfit Pattern B) |
| Hand Job / `RequiresLeaderSelected` | `chooseLeader` (229) → Confirm pays + triggers |
| Hand Action, no leader required | `payAndTriggerInHandAction` immediately |

### `HandAction` base

Path: `modules/php/cards/actions/HandAction.php`.

| Override / flag | Role |
|---|---|
| Skip `CardAction` ControllerId-in-play gate | Hand cards use `OwnerId` + `Hand-{playerId}` |
| `Used` / stash ≥ Cost / still in hand | Availability |
| `isJob()` | Default false; Jobs return true |
| `RequiresLeaderSelected` | Jobs set true (or rely on `isJob()`) |
| `getPropertyArray` | Adds `fromHand`, `cost`, `isJob` for Actin' list + cost badge |

```php
class Action_NNNNN extends HandAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('...');
        $this->RequiresLeaderSelected = true; // Jobs
    }

    public function isJob(): bool
    {
        return true;
    }
}
```

### Pay is atomic — no pay GameState

**Do not** revive `HIGH_NOON_IN_HAND_ACTION_PAY` (241). DT cost is Stash GR (same as Hire / Build). `HandAction::isAvailableToPlayer` already gates affordability. Leader Confirm labels **Pay N Ghost Rock** when cost > 0.

`payAndTriggerInHandAction`:

1. Deduct Stash if Cost > 0
2. Set `JOB_CARD_ID` / `JOB_ACTION_ID` / leader globals (Jobs)
3. Notify `actionCardPlayed` (hydrate `card` props — opponents need them)
4. **`addCardToWorld($owner)` then `setUsed` on the World-owned Action instance**
5. Queue `EventActionTriggered` → `runEvents(false)` so the card can transition

### World / Used trap (hand cards)

Hand cards are easy to miss in World RAM. `setUsed` on a fresh DB clone never reaches the instance `EventActionTriggered` broadcasts to.

Also: `World::getCardById` must prefer existing RAM before `buildWorld()` — otherwise `addCardToWorld` + `setUsed` rebuilds from DB and wipes Used. See journal `2026-12-09-05-inhand-action-pay-state.md`.

### Enter card GameState via events

```php
public function handleEvent(Event $event): void
{
    parent::handleEvent($event);

    if ($event instanceof EventActionTriggered && $event->actionId === $this->Id) {
        $event->world->queueEvent(
            EventFactory::createTransitionEvent(
                $event->playerId,
                $event->cardId,
                'NNNNN', // states.inc transition key
                $this->Id
            )
        );
    }
}
```

Wire `"NNNNN"` on the choose-leader / actin / endOfEvents seats that can drain into the card state — not only `transitionToChosenNoonAction` (hand Jobs never use that for the mark seat).

### Discard timing

Action card stays in hand (Used) through the Job so:

- Opponents can Tippy the job name on the shootout panel (`jobCard` props)
- Fail path still has a card to discard

`JobTrait::discardResolvedJobAction` runs on **success and fail** after resolve. Do not discard at announce.

### Non-Job hand Noon Actions

Still `HandAction` + Actin'. May set `RequiresLeaderSelected = false` and skip choose-leader. After pay+trigger, transition into whatever GameState the card needs. Prefer this skill’s pay/trigger helpers — do not invent a second hand-play pipeline.

### Do not

- Port 7s interactive Wealth-pay seats.
- Gate hand Actions with in-play `ControllerId` checks from `CardAction::isAvailableToPlayer` without going through `HandAction`.
- Call `setUsed` on the Actin'-list clone before seating the card in World.
- Show Actin' when Cost > Stash or no legal leaders/marks (availability must be a **real** set).
