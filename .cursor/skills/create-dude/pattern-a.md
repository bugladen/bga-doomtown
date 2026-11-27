> Part of **create-dude**. Open from [SKILL.md](SKILL.md) only when the shape table routes here — keep WHYs intact.

## Pattern A — Passive / Forced via `handleEvent`

For Dude text with **no Actin' / Shootout-play menu choice** ("Whenever … joins a posse", "While …", "When …"), override `handleEvent` on the Dude class. Always call `parent::handleEvent($event)` first (forwards to Actions when the card also has Pattern B).

```php
public function handleEvent(Event $event): void
{
    parent::handleEvent($event);

    if (!($event instanceof EventDudeJoinedPosse)
        || (int) $event->dudeId !== $this->Id
        || $this->ControllerId <= 0
    ) {
        return;
    }

    // … forced effect …
}
```

### Identity and scope gates

1. **Event type** — `instanceof EventXxx` (read the event class for field names).
2. **Identity** — `$event->dudeId === $this->Id` for "when **this** dude …"; ControllerId for "your …".
3. **Liveness** — `ControllerId > 0` and still in play (World delivers in-play / hand / discard / Boot Hill — draw decks are **not** in World).
4. **Side / context** — `$event->side` (`leader`|`mark`) and `$event->context` (`shootout`|`job`) when Text narrows the posse type.

### Posse-join forced (canonical — "Mahogany" Jackson `_24095`)

Printed: *Whenever Mahogany joins a posse, discard the top two cards of your deck.*

**WHY a shared event, not a Mahogany branch in `actJoinPosse`:** Irving (`_24026`), Ramiro (`_24093`), Jacqueline (`_24103`), and job-join text all need the same trigger. One `EventDudeJoinedPosse` + fire sites scales; per-card hardcoding does not.

**WHY mill on the card (7s Corncob), not EventHub:** EventHub mutates board (discard-from-play, boot, ace). Printed ability text belongs on the card so blanking / leave-play / future interrupts stay coherent.

```php
$game->notifyAllPlayers(
    'message',
    clienttranslate('${card_inject_code} joins a posse: discard the top two cards of ${player_name}\'s deck'),
    [
        'player_id' => $playerId,
        'player_name' => $players[$playerId]['player_name'] ?? $game->getPlayerNameById($playerId),
        'card_inject_code' => $this->getInjectCode(),
    ]
);
$game->discardTopCardsFromPlayerDeck($playerId, 2);
```

Fire sites today (`ShootoutTrait::fireDudeJoinedPosse`):

| Site | When |
|---|---|
| `stShootoutBegin` | Leader + mark **auto-join** (rulebook) — two events |
| `actJoinPosse` | After `setPosseIds` + `posseJoined` notif |

**Jobs:** no job posse formation yet. When jobs land, call the **same** helper with `context: 'job'` at every Dude that enters a job / opposing posse. Do not invent a second mill event. Agents do not need the user to say `context: 'job'` — it is the field value on the shared event.

`runEvents(true)` (skipTransitions) — join fires mid form-posse / begin; stay in the current state.

### Deck mill / reshuffle

Use `DeckTrait::discardTopCardsFromPlayerDeck($playerId, $count)`:

- Empty deck → shuffle discard into deck (same as draw; rulebook).
- Both empty → **stop** and return what was milled (forced abilities must not soft-lock).
- Notifies `cardDiscardedFromDeck` per card + `playerDeckCount` once.

Do not reuse `cardDiscardedFromHand` (that removes hand UI nodes).

### Continuous "While …" clauses

Still Pattern A — listen for events that change the condition (join/leave posse, shootout end, control change). Prefer mutating durable fields / notifying on **edge** transitions rather than recomputing every tick without a no-op gate.

### Forced choice ("pay 1 GR or discard him")

Do **not** put player menus inside `handleEvent`. Queue `EventFactory::createTransitionEvent` into a short GameState (Outfit Nightfall choice pattern) so `stRunEvents` can re-enter an activeplayer state.

### Do not

- Special-case one Dude inside `actJoinPosse` / `stShootoutBegin` without an event.
- Put deck mill / GR gain in EventHub for printed text.
- Invent phase events — use existing World events; add a new `Event*` only when no existing event means the trigger.
- Forget `parent::handleEvent` (breaks Action Used refresh when Pattern B is added later).
