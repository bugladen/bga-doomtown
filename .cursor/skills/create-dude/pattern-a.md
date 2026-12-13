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

**Jobs (live):** `JobTrait` fires the **same** helper with `context: 'job'` — leader auto-join + `joinLeaderJobPosse` → `side: 'leader'`; `joinMarkJobPosse` → `side: 'mark'` (the **opposing** posse). Do not invent a second join event. A Dude can also **leave** a job posse while it is still forming (`actLeaveJobPosse`) — there is no "left posse" event, so any join-granted *state* needs an explicit undo there (see Jacqueline below).

`runEvents(true)` (skipTransitions) — join fires mid form-posse / begin; stay in the current state.

### Posse-join gated by side — "mark's posse / opposing a job" (canonical — Jacqueline Isham `_24103`)

Printed: *When Jacqueline joins a mark's posse, or a posse opposing a job, she becomes a stud until the end of the shootout.*

**Side mapping (rulebook "Form the Mark's Posse", ruled out by reading `misc/Assets/rulebook.txt`):**

| Printed phrase | `EventDudeJoinedPosse` |
|---|---|
| "joins a mark's posse" (call-out defender; auto-join of the mark included) | `side === 'mark'`, `context: 'shootout'` |
| "a posse opposing a job" (any player may form it, not just the mark's controller) | `side === 'mark'`, `context: 'job'` |
| Call-out leader / job leader's posse | `side === 'leader'` — **never** qualifies |

So the gate is just `side === 'mark'`; do **not** also test `context`, `ControllerId === mark controller`, or location. Test through the real `actJoinJobPosse` / `actJoinPosse` / `stShootoutBegin` for **both** sides, not only synthetic events.

**"Becomes a stud until the end of the shootout"** is state with *shootout* lifetime — unlike Dave `_24086` (this round only):

| Piece | Where |
|---|---|
| Source of truth | `Game::SHOOTOUT_STUD_UNTIL_END` (JSON dude-id list); **not** a rewrite of `Shooter` |
| Rules choke | `getEffectiveBulletType`: all-Draw round wins → stud-until-end → goods/printed |
| Set / unset | `markDudeStudUntilShootoutEnd`, `unmarkDudeStudUntilShootoutEnd`, `clearStudUntilShootoutEnd` (all in `ShootoutTrait`) |
| Clear | `clearShootoutState` (shootout end) — **not** on chamber-next-round; plus `clearJobState` **only when no shootout is active** (job abandoned before its shootout would otherwise leak the flag into the next shootout) |
| Panel | `getShootoutPanelBulletTypeOverrides` merges per-dude Stud, then blanket Draw on top |

**WHY the Stud can be set before a shootout exists:** the job posse is formed *before* `SHOOTOUT_ACTIVE`. `notifyShootoutPanelBulletTypes` is a no-op while inactive, so the flag alone is invisible. Two consequences:

1. **Hover Condition + board-seat icon** (user-approved exception to "board seats stay printed"): `_24103::placeCondition24103` / `clearCondition24103(+ByDudeId)`, notifs `condition24103Started/Ended` (card-number names), `Game::STUD_UNTIL_END_CONDITION` mirrored in `FakeGame` + `Game.js`. Client `createDudeBulletsBadgeHtml` paints Stud when the Condition is present **unless** `card._bulletTypeOverridden` (set by `withShootoutPanelBulletType`, so Dave's all-Draw still wins). One source of truth → join / unjoin / shootout end / reconnect repaint identically. Repaint + pop in `repaintDudeBulletsAfterStudCondition`.
2. **Ship overrides inside `shootoutStarted`** (`all_draw_round`, `bullet_types` — both call-out and job senders). `stShootoutBegin` auto-joins the mark *before* it sends `shootoutStarted`; the earlier `shootoutPanelBulletTypes` notif arrives first and `notif_shootoutStarted` then **rebuilds `gamedatas.shootout` from scratch**, dropping the override. Any panel-only state set before the panel opens must ride in that notif.

**Unjoin (job form only today):** `actLeaveJobPosse` calls `unmarkDudeStudUntilShootoutEnd` for **mark side only**. **Order matters:** that action loads `$dude` early and the join-boot refund writes it back — clear the Condition **after** the refund block or the stale copy resurrects it (caught by the real-flow test). Join-time *mills* (Mahogany) are deliberately not rolled back; join-granted *state* is.

Tests (`tests/regression/dt2/_24103_Test.php`): both sides × shootout/job; auto-join; `actJoinPosse`; `actJoinJobPosse` + `actLeaveJobPosse` real flow (stud → unstud → rejoin); `shootoutStarted` payload carries the override (call-out **and** job); Condition placed / cleared at shootout end / cleared at job end without shootout / **kept** while the job's shootout is active; round clear keeps Stud but Dave all-Draw overrides.

### Deck mill / reshuffle

Use `DeckTrait::discardTopCardsFromPlayerDeck($playerId, $count)`:

- Empty deck → shuffle discard into deck (same as draw; rulebook).
- Both empty → **stop** and return what was milled (forced abilities must not soft-lock).
- Notifies `cardDiscardedFromDeck` per card + `playerDeckCount` once.

Do not reuse `cardDiscardedFromHand` (that removes hand UI nodes).

### Continuous "While …" clauses

Still Pattern A. Prefer mutating durable fields / notifying on **edge** transitions rather than recomputing every tick without a no-op gate.

#### Self-stat While on durable fields (canonical — Miranda Clarke `_24082`)

Printed: *While Miranda has a control point, she gets +1 influence. While Miranda has at least 2 bounty, she gets +2 bullets.*

**WHY fold into `refreshDudeAttachmentBonuses`, not a 7s Ise flag ±N:** Doomtown rebuilds `Modified*` from printed + BonusControl/TurnControl + goods on every attach/CP grant. A flag delta would be wiped unless also re-applied there — so put the bonus **in** the rebuild via `getAbilityInfluenceBonus()` / `getAbilityBulletBonus()` (base Dude returns 0; card overrides). Call order: rebuild control → goods → ability bonuses (so "While has a CP" can read `ModifiedControl`).

**WHY no `handleEvent` on Wanted / BountyChanged alone:** Miranda's bullet threshold is durable-field math folded into `refreshDudeAttachmentBonuses`. `setBountyOnDude` (and CP / TurnControl clear) must call refresh at mutate time so ModifiedBullets / influence are correct before clients see them — events alone would be too late for the badge.

**Client:** `dudeControlChanged` should pass `influence` (not only `control`) — CP can unlock continuous influence and stale `gamedatas.players.influence` would lie.

**Log:** override `notifyAbilityStatBonusChanged` — refresh tracks `AppliedAbilityInfluenceBonus` / `AppliedAbilityBulletBonus` and calls the hook only on edges (skip discard/Boot Hill). Use `message` + `getInjectCode()` (e.g. "gets +1 influence" / "no longer gets +2 bullets").

#### Per-dude deed-control metric (canonical — Rattler Young 'Un `_24094`)

Printed: *While Rattler Young 'Un is at a deed, he uses his bullet rating to determine control of the deed instead of his influence.*

**WHY not Rowdy on the deed:** Rowdy flips the *entire* location to bullets. Rattler's text only changes **his** contribution — other dudes at a non-Rowdy deed still add influence. Override `Dude::contributesBulletsToDeedControl()` (default false); `getControlContestTotalsAtDeed` uses bullets when the deed is Rowdy **or** the dude opts in. "While at a deed" is free — the contest loop only sums dudes already at that seat.

**Board reminder (no Condition):** players need a cue when the ability is active. Do **not** place/clear a Condition on every move — `location` is already the source of truth (same as the contest loop). Ship `contributesBulletsToDeedControl` from `Dude::getPropertyArray`; client `isDudeUsingBulletsForDeedControl` = flag && `/^Deed-\d+$/`.

| Piece | Habit |
|---|---|
| Props | `contributesBulletsToDeedControl` only when true (base Dude omits / false) |
| Reminder token | `.dt-card-bullets-for-control` reuses `img/tokens/rowdy.png` art ("control with bullets") but **not** Rowdy class/title — hover says "Uses bullets for deed control" |
| Influence chip | Keep influence chrome; digit swaps to `modifiedBullets` while active (`.dt-card-influence-uses-bullets`). Real `ModifiedInfluence` stays 0 for grit / town totals |
| Move sync | `DeckTrait::moveCard` → `notifyDudeBulletsForControlIfChanged` (edge-only `wasAtDeed !== nowAtDeed`; empty-log `dudeBulletsForControlChanged` + full `dude` props; skip leave-play) |
| Race with place | `notif_moveDude` always `updateDudeInPlayStats` after seat settles — activate notif may paint while the node is still at the old seat |

**Second clause is Pattern B:** printed `<b>Shootout:</b> If there is only one dude in the opposing posse…` is a hub Action (`Action_24094`), not a continuous While. Gate opposing size at **use** time; after resolve he stays Stud even if backups join. Duration = end of shootout → `markDudeStudUntilShootoutEnd` (Jacqueline helper). No join Condition — Shootout Plays already have a panel. See [pattern-b.md](pattern-b.md) § Confirm-only Shootout + [wiring.md](wiring.md).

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
- Mutate board-seat `shooter` for temporary shootout-only Stud/Draw changes — **exception:** a change that begins during Job posse formation (no panel yet), e.g. Jacqueline `_24103`, drives the board icon from a Condition (see section above), never from mutating `shooter`.
- Assume a panel-only notif reaches the client in order: anything that can fire before `shootoutStarted` (auto-join) must also be carried in that notif's payload.
- Clear a join-granted condition before a code path that writes back a previously loaded card object (`actLeaveJobPosse` unboot refund).
- Guess the phase when a user reports "no visual indication" — ask whether it was job posse formation, call-out posse, or the shootout panel; the cue lives in different places.
- Stamp Rowdy on a deed (or Condition) for "this Dude uses bullets for control" — override `contributesBulletsToDeedControl` instead (`_24094`).
- Place/clear a Condition on every move for location-gated board reminders — gate the client on `location` + a props flag; sync edges from `moveCard`.
