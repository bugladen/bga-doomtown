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

### React after Shootout Hex cast (canonical — Dave `_24086` + `React_24086`)

Printed: *React: After Dave casts a Shootout Hex, you may discard the Hex to have all dudes currently in the shootout become a draw for this round.*

This is still **Pattern A** (event → `handleEvent`), **not** Pattern B hub Action. Hex casting lives on the **Spell** ([`create-spell`](../create-spell/SKILL.md)); the Dude owns a **`React_NNNNN` composite**.

**WHY `React_NNNNN` in its own class (7s `Reaction_*`):** printed Reacts are composites like Actions — `IHasReacts` + `ReactTrait` + `modules/php/cards/<exp>/reacts/React_NNNNN.php`. Card::handleEvent forwards to Reacts. Do **not** put React `handleEvent` / resolve methods on the Dude/Outfit/Spell class body, and do **not** use `Action_NNNNN` (hub scanners would treat it as a play).

**WHY shared `EventHexCastResolved`, not a Dave branch in `Action_24181::finishCast`:** every Shootout Hex needs the same after-window. Hex Actions call `ShootoutTrait::finishShootoutHexCast(...)` once; Reacts listen. Do not hardcode Dude ids inside spell Actions.

**WHY confirm/decline GameState (not `playerReaction` suite):** the shared React hub is still a scaffold. Optional "you may" mirrors Sloane Nightfall: React `handleEvent` stashes pending ids in globals → caller transitions to a card GameState. Decline ≠ Back — Back would imply aborting the cast (costs already paid).

**WHY no `IHasActions` / `Action_24086`:** the React is not a Noon/Shootout/Resolution play from a hub. Resolve lives on `React_24086` (`resolveConfirm` / `resolveDecline`). Hover lists Reacts under Abilities separately from Actions.

#### Timing (rulebook)

| Rule | Code |
|---|---|
| **"After"** = event completed | Fire *after* skill test + printed success/fail effects + Used |
| **"Casts"** (not "successfully casts") | Fire on **success and fail** — fail still Used the ability; Hex stays attached/booted |
| Emptied posse ends shootout | Skip React when `$ended` — Draw-for-round is moot; do not trap the player into discarding |

#### Pipeline

```
Hex Action finishCast (effects + Used)
  → finishShootoutHexCast(playerId, dudeId, hexId, success, margin, ended)
  → (if !ended) EventHexCastResolved + runEvents(true)
  → React_24086::handleEvent may set SHOOTOUT_HEX_CAST_REACT_DUDE_ID / _HEX_ID
  → nextState('24086')  OR  advanceShootoutPlaysAfterPlay($ended)
```

Hex GameStates that call `finishShootoutHexCast` need a `'NNNNN' => States::SHOOTOUT_NNNNN` transition (Soul Blast: `'24086'` on `State_shootout24181` + Joker).

#### `React_24086::handleEvent` gates

1. `instanceof EventHexCastResolved`
2. Owning card is `_24086`; `$event->dudeId === $owner->Id` (Dave must be the **caster**)
3. Hex still attached: `Spell` + `hasKeyword('Hex')` + Location === `Dude-{daveId}`
4. Skip when React `Used` (once per turn); set globals; do **not** `nextState` from the React — `finishShootoutHexCast` reads the globals
5. **Confirm** calls `setUsed(true)` + `runEvents` (hover); **Decline does not** — see `.cursor/rules/ability-used.mdc`

#### Round Stud/Draw effect

- Source of truth: `Game::SHOOTOUT_ALL_DRAW_ROUND` (or future per-dude map)
- Rules choke: `getEffectiveBulletType()` — do **not** rewrite every Dude's `Shooter` string (fights goods bullets + cleanup)
- Clear on chamber-next-round **and** `clearShootoutState`
- Panel reminder: `notifyShootoutPanelBulletTypes()` on start/end — board seats stay printed ([wiring.md](wiring.md) § bullet-type)

#### Discard the Hex

`EventFactory::createCardDiscardedFromPlayEvent` (attachment → owner discard). Announce the round effect separately if the discard notif already logged the Hex.

#### Tests

- Cast by this Dude → React offered (`['24086']`)
- Cast by **other** Huckster while Dude in play → no React
- Confirm → Hex discarded + flag / panel + React Used / `actionUsed`; Decline → Hex stays, **not** Used
- Used React blocks a second window; Nightfall refresh clears Used
- Fail cast still offers React; emptied posse skips React → `['end']`
- Coupled Hex suite (e.g. `_24181`): host may be this Dude — decline React before asserting `['next']`

### Do not

- Special-case one Dude inside `actJoinPosse` / `stShootoutBegin` / Hex `finishCast` without an event.
- Put deck mill / GR gain in EventHub for printed text.
- Invent phase events — use existing World events; add a new `Event*` only when no existing event means the trigger.
- Forget `parent::handleEvent` (breaks Action Used refresh when Pattern B is added later).
- Route **"React: After … casts a Shootout Hex"** through Pattern B / `IHasActions` — that is Pattern A + `React_NNNNN` + GameState.
- Put printed React logic on the Dude/Outfit/Spell class — use `React_NNNNN` (7s Reaction class split).
- Offer a post-cast React when the shootout already ended (`$ended`) if the effect only matters for this round's Draw.
- Mutate board-seat `shooter` for temporary shootout-only Stud/Draw changes.
