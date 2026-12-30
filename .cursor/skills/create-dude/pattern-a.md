> Part of **create-dude**. Open from [SKILL.md](SKILL.md) only when the shape table routes here — keep WHYs intact.

## Pattern A — Passive / Forced (`handleEvent` **or** Dude hooks)

For Dude text with **no printed Actin' / Shootout / Resolution Action** ("Whenever … joins a posse", "While …", "When …"), prefer `handleEvent` on the Dude class. Always call `parent::handleEvent($event)` first (forwards to Actions when the card also has Pattern B).

**Exception — framework-math hooks:** some printed forced traits must be known *before* a click is legal (casualty cover, deed-control metric, continuous While bonuses). Those override a `Dude::` method folded into ShootoutTrait / LocationTrait / refresh — **not** `handleEvent` on a leave-play event. Exemplars: `_24042` casualty ace, `_24094` bullets-for-control, `_24082` ability Inf/Bullet bonuses, `_24070` attachment While Inf / Stud.

**Exception — forced join choice:** *"pay N ghost rock or discard him"* still starts in `handleEvent`, then opens a Pay / Discard GameState after the join drain. That menu is the trait resolving, not Pattern B. Canonical: `_24093` § Ramiro.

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
| `stShootoutBegin` | Leader + mark **auto-join** (rulebook) — two events, sequential |
| `actJoinPosse` | After `setPosseIds` + `posseJoined` notif |
| `joinDudeToPosseByAbility` | Pinto `_24163` / La Quema `_24145` fire the event inside the helper. The **Action caller** hops after `setUsed` (resume `shootoutPlays`). Do **not** hop inside the helper — Used would still be pending. |
| Gunslinger tokens | `spawnGunslingerTokenInPosse` / `spawnGunslingerTokenInJobLeaderPosse` fire the same event. Printed text keyed to **this** Dude's id ignores tokens. Those spawn sites do **not** hop today — add a hop if a later join-choice Dude can be a token. |

**Jobs (live):** `JobTrait` fires the **same** helper with `context: 'job'` — leader auto-join + `joinLeaderJobPosse` → `side: 'leader'`; `joinMarkJobPosse` → `side: 'mark'` (the **opposing** posse). Do not invent a second join event. A Dude can also **leave** a job posse while it is still forming (`actLeaveJobPosse`) — there is no "left posse" event, so any join-granted *state* needs an explicit undo there (see Jacqueline below).

**Job shootouts do not re-fire joins.** `stJobCheckOpposition` copies job posses into the shootout lists. A "whenever joins a posse" trait already resolved during job form — do not charge Ramiro a second time when the opposed job becomes a shootout.

`runEvents(true)` (skipTransitions) — join fires mid form-posse / begin; stay in the current state **unless** a join trait queued a player choice. Then the **caller** hops after the drain ([§ Ramiro](#forced-choice-pay-1-gr-or-discard-him-canonical--ramiro-mendoza-_24093)).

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

**WHY fold into `refreshDudeAttachmentBonuses`, not a 7s Ise flag ±N:** Doomtown rebuilds `Modified*` from printed + BonusControl/TurnControl + goods on every attach/CP grant. A flag delta would be wiped unless also re-applied there — so put the bonus **in** the rebuild via `getAbilityInfluenceBonus(Game $game)` / `getAbilityBulletBonus(Game $game)` (base Dude returns 0; card overrides). Call order: rebuild control → goods → ability bonuses (so "While has a CP" can read `ModifiedControl`). Every override takes `$game`; PHP rejects dropping the parameter.

**WHY no `handleEvent` on Wanted / BountyChanged alone:** Miranda's bullet threshold is durable-field math folded into `refreshDudeAttachmentBonuses`. `setBountyOnDude` (and CP / TurnControl clear) must call refresh at mutate time so ModifiedBullets / influence are correct before clients see them — events alone would be too late for the badge.

**Client:** `dudeControlChanged` should pass `influence` (not only `control`) — CP can unlock continuous influence and stale `gamedatas.players.influence` would lie.

**Log:** override `notifyAbilityStatBonusChanged` — refresh tracks `AppliedAbilityInfluenceBonus` / `AppliedAbilityBulletBonus` and calls the hook only on edges (skip discard/Boot Hill). Use `message` + `getInjectCode()` (e.g. "gets +1 influence" / "no longer gets +2 bullets").

#### Attachment-keyed While (canonical — Erik Samson `_24070`)

Printed: *While Erik has a Mystical goods, he gets +1 influence. While Erik has a Melee Weapon, he is a stud.* Keyword Blessed 0 is attach/cast only.

This is still a continuous While, **not** Pattern B and **not** `handleEvent` on attach. Attach (`attachGoodsToDude`) and trade (`moveAttachedGoodsToDude`) already rebuild through `refreshDudeAttachmentBonuses`. A flag ±N would be wiped on the next rebuild, same as Miranda.

**Influence — `getAbilityInfluenceBonus(Game $game)`:** scan `$game->getGoodsAttachedToDude($this->Id)` for `hasKeyword('Mystical')`. Two Mystical goods still grant **+1 once** ("has a", not "for each"). Off-board (`!isInPlay()`) return 0. Log edges with `notifyAbilityStatBonusChanged`.

**WHY `Game $game` on the influence hook:** Miranda only reads `ModifiedControl`. Erik must see attachments. Same lesson as Bobo's bullet hook — the no-arg form cannot see the board. Update every override, including Miranda.

**"Mystical goods" is goods, not spells.** Hexes / Miracles / Spirits share `Dude-{id}`, but `getGoodsAttachedToDude` already filters `Goods`. An attached Miracle must not grant the +1. Test that explicitly.

**Stud — `getAbilityShooterOverride(Game $game)`:** return `'Stud'` when any attached goods has **both** `Melee` and `Weapon` (Rapier, Hydro-Puncher, Silver-Weaved Staff). Shotgun is Weapon only — stays Draw. Return `null` when the predicate fails so printed/goods type stands.

**WHY fold into `getDudeAttachmentBulletType` after the goods loop:** board seats and hover already read that helper for permanent Stud/Draw (Pearl-Handled Revolver). This While is **not** shootout-only — do **not** use `SHOOTOUT_STUD_UNTIL_END`, a Condition, or a rewrite of printed `Shooter`. Apply the Dude override **after** goods Stud/Draw so "he is a stud" wins if a Draw-granting goods is also attached. Dave all-Draw still wins later in `getEffectiveBulletType`; board props stay Stud.

**WHY not `moveCard` host refresh:** attach holds the caller's Dude object; a mid-move DB refresh of the host would stale-write it (same trap as Bobo). Keep attach/trade refresh where it already lives.

**Discard must drop the While.** Generic `EventCardDiscardedFromPlay` used to leave host `Modified*` stale (hat influence, revolver Stud, Erik both). EventHub now refreshes a still-in-play host and ships `dude` props on `cardDiscardedFromPlay`; the client repaints badges. Skip refresh when the host already left play (dude discard/ace discards attachments after the dude is gone). Do **not** reimplement that refresh on the card.

**World RAM trap:** `World::buildWorld()` does **not** load `Dude-{id}` attachments. Queueing `EventCardDiscardedFromPlay` without `addCardToWorld` on the goods makes the hub no-op (`getCardById` null). Tests and Studio helpers must add the goods (and host) first. Faithful Hound `_24153` already does this.

**Tests (`_24070_Test`):** no goods → printed Inf / Draw; Mystical → +1 + log; two Mystical still +1; non-Mystical attire does not unlock the While (Fancy New Hat's printed +1 is not Erik's ability); attached Miracle no +1; Melee Weapon → Stud on board + shootout; Shotgun stays Draw; Mystical Melee grants both; EventHub discard drops Inf / Stud and discard notif carries `dude` props; trade Melee away → Draw; other dude's Mystical ignored; all-Draw round overrides shootout type only; Blessed 0 can attach a Miracle; hand returns no bonus.

#### Board-reading continuous bullet bonus (canonical — Bobo `_24045`)

Printed: *Bobo gets a bullet bonus equal to the highest Huckster skill rating in play.* Keyword Abomination is targeting-only.

Miranda's hook only reads this Dude's own fields. A bonus keyed to **other dudes** must override `getAbilityBulletBonus(Game $game)` and scan the board (`getHighestSkillRatingInPlay('Huckster')` — highest, not sum; bare keyword = 0; no skill in play = 0). Off the board (`!isInPlay()`) return 0 so discard / Boot Hill cannot keep a phantom bonus. `resetCard` on leave-play clears `AppliedAbilityBulletBonus`.

**WHY `Game $game` on the hook:** the no-arg form cannot see other dudes. Every override, including Miranda, takes `$game`. PHP rejects an override that drops the parameter.

**Refresh when the in-play set changes:** `DeckTrait::moveCard` is the funnel for recruit, move, discard, and ace. On an in-play edge only, call `refreshInPlayAbilityBulletBonuses`. Dirty-check `getAbilityBulletBonus($game) !== AppliedAbilityBulletBonus` so unchanged dudes are not rewritten. When the moved card is the one being refreshed, use the caller's object — the caller writes it again later, and a stale copy would wipe the bonus. Re-add other refreshed dudes to World RAM.

**Mid-play keyword grant is not an enter-play edge.** A Huckster arriving already printed is covered by `moveCard`. A dude *getting* Huckster (or a higher rating, or losing a grant) must go through `grantKeywordToDude` / `removeGrantedKeywordFromDude`, which queue `EventDudeKeywordChanged` (previous and new rating; `null` = keyword absent). Bobo's `handleEvent` refolds only when `$event->keyword === 'Huckster'` and he is in play. Do **not** refresh bullets inside the grant helper — the test that bullets stay put until `runEvents` is what proves the card responded. Caller drains.

**Granted keywords:** store grants on `GrantedKeywords`, not by mutating printed `Keywords`. `hasKeyword` / `getKeywordRating` read both and keep the higher rating (same keyword twice still counts once). `resetCard` clears grants. Hover `keywords` ships the merged list.

**Badge and hover:** `refreshDudeAttachmentBonuses` drains `EventCardBulletsChanged`; EventHub sends `dudeBulletsChanged` with full `dude` props. Do not add a second `dudeBulletsChanged` from the card. Hover must show `modifiedBullets` (and printed bullets when they differ). `refreshTooltipForCard` needs the card object, not a bare id.

**Tests:** no Huckster → printed bullets; opponent Huckster counts; highest not sum; Huckster 0 → no bonus; enter/leave play notifies `dudeBulletsChanged` with `dude.modifiedBullets`; in-play moves stay silent; grant updates only after `runEvents`; non-Huckster grant ignored; hand grant ignored; discard clears the stored bonus.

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

### Casualty-ace remaining reduction (canonical — The Brute `_24042`)

Printed: *When you ace The Brute to cover casualties in a shootout, reduce your remaining casualties by 2.*

This is Pattern A **without** `handleEvent` — a Dude hook folded into Take Your Lumps cover math. Same family as Harrowed (baked into cover), not Mahogany (post-join mill) or Job/Soul Blast aces.

**WHY not `EventDudeAced` handleEvent:** Take Your Lumps subtracts cover *after* `aceDudeFromPosseAsCasualty` (which already `runEvents`). "Suffer all you can" / `maxCasualtyCoverage` / `getCasualtyAllowedModes` must know the extra −2 *before* the click is legal. An after-ace event is too late for the legality model and races the cover subtract.

**WHY Dude hook, not hardcode `24042` in ShootoutTrait:** `Dude::getCasualtyAceRemainingReduction()` default 0; card overrides. Coverage model carries `aceBonus`. Ace-via-ability (Soul Blast, Job success, etc.) does **not** call this — only `applyShootoutCasualty` mode `ace` ("to cover casualties").

| Piece | Habit |
|---|---|
| Excess gate | Still **base** ace cover (2 / Harrowed 3) — cannot ace for 1 remaining (bonus does not relax the gate) |
| Effective cover | `min(base + bonus, remaining)` for maximize asserts |
| Apply | `$remaining -= base; $remaining = max(0, $remaining - bonus)`; leftover-reduce notify only when leftover was actually reduced |
| `maxCasualtyCoverage` | Base ace must fit **entirely**; bonus may **partial-fill** up to the limit (`min($limit, $sum + $baseAce + $aceBonus)`) |

**WHY partial-fill (mid-impl trap):** first draft treated ace as a fixed leave option `2 + bonus` that had to fit the limit entirely. Lone Brute vs 3 → options `{0,1,4}` → max=1 (discard only!) — ace illegal under "suffer all you can" inverted. Correct: base is exact (same as excess); bonus may clip to the remaining. Same distinction as "cannot partial-apply the base 2."

Abomination keyword on this card is targeting-only — see [keywords.md](keywords.md). Wiring: [wiring.md](wiring.md) § Casualty-ace remaining reduction.

#### Tests (`_24042_Test`)

| Case | Expect |
|---|---|
| Lone Brute vs 4 | modes = ace only; ace clears; leftover-reduce notify amount 2 |
| Lone Brute vs 3 | modes = ace only; ace clears (bonus eats leftover 1); notify amount 1 |
| Lone Brute vs 2 | ace clears; **no** leftover-reduce notify |
| Lone Brute vs 1 | ace illegal (excess); discard only; discard does **not** trigger bonus |
| Ace a non-Brute | remaining −2 only; no Brute message |
| `maxCasualtyCoverage` unit | Brute alone: 4@5, 3@3 (partial), 2@2, 1@1 (cannot ace); + plain discard; plain alone unchanged |

**Harness gotcha:** empty posse clears shortfall to 0 (existing Take Your Lumps behavior). To assert "leaves 2 remaining" after a plain ace, keep a **second** posse dude so remaining stays visible.

### Forced choice ("pay 1 GR or discard him") (canonical — Ramiro Mendoza `_24093`)

Printed: *Whenever Ramiro joins a posse, pay 1 ghost rock or discard him.* Ship JPG stats and flavor (DT2e Jessica Patchett). Classic dtdb flavor is a different quote — do not paste that line.

This is a **forced trait** with a player choice, not a React and not Pattern B. Traits cannot be ignored. **"Or"** is a real choice when both sides are legal: the player may discard even with GR in stash. Traits are **not** once-per-turn — each join asks again. Do **not** mark Used.

**WHY not Nightfall `EventTransition`:** Pattern A used to say queue `createTransitionEvent` like Sloane `_24012`. Nightfall already drains with `runEvents(false)`, so that hop works there. Posse join drains with `runEvents(true)`, and `World` **consumes** a non-reaction `EventTransition` without hopping (`World_Test`: skipTransitions still consumes `'24216'`). A `'24093'` transition from `handleEvent` would vanish and the player would never see Pay / Discard. Philip `_24066` already solved the same mid-drain problem with a pending global + caller hop. Mirror Philip, not Nightfall.

**WHY enqueue, not resolve in `handleEvent` when the stash can pay:** the choice cannot auto-pay. After the join drain, the fire-site caller calls `openPending24093Window($resume)` and `jumpToState`. `jumpToState` because join / job-begin / ability-join callers sit on many GameStates that do not share a `'24093'` transition.

**WHY 0 GR auto-discards inside `handleEvent`:** paying is impossible, so the "or" collapses. Do not open a window whose only legal button is Discard. Callers then see an empty pending offer and continue.

**WHY traits before Reacts:** rulebook resolves traits first. After `fireDudeJoinedPosse`, hop for Ramiro **before** `openPendingReactWindow`.

#### Resume

A hop mid-`stShootoutBegin` must not skip the mark auto-join or `shootoutStarted`. Split begin into leader-join / mark-join / panel finish, stash a resume token, and continue from the matching step after the choice. Same for `beginJobAfterMarkEffects` after the leader auto-join (`jobStarted` waits). Ability joins (Pinto / La Quema) finish the play (`setUsed`) **first**, then hop; resume calls `advanceShootoutPlaysAfterPlay`, which ends the fight when a posse is empty. After 0 GR auto-discard (no window), begin / form callers still run `endShootoutIfAnyPosseEmpty` before continuing.

| Resume token | Continues |
|---|---|
| `shootoutBeginAfterLeader` | Mark auto-join, then panel |
| `shootoutBeginAfterMark` | `shootoutStarted` + form leader |
| `shootoutFormPosse` | Re-enter form leader/mark |
| `jobBegin` | `continueJobBeginAfterLeaderJoin` |
| `jobFormPosse` | Re-enter job form leader/mark |
| `shootoutPlays` | Advance Shootout Plays (end if a posse emptied) |

Resume hub `JOIN_POSSE_24093_RESUME` (`5024093`) needs every named hop those continuations use, including `'shootoutEnd'`. Choice state is `State_24093` (`4024093`). Pay `actPay24093` / discard `actDiscard24093`. No Back — the join already happened.

#### Discard

Remove him from **shootout and job** posse lists **before** `discardDudeFromPlayByEffect`. `EventDudeDiscarded` does not pull posse ids. Self-discard does **not** award bounty (`awardBountyToPlayer` skips when the collector is the controller). Opponent discard/ace of a wanted dude still claims bounty (rulebook).

If the discard empties a shootout posse, the fight ends **as soon as** that happens (rulebook § Ending a Shootout). Do not continue form into Shootout Plays or Choose Your Shooters. `endShootoutIfAnyPosseEmpty`: windows pass `'end'`; resume hubs pass `'shootoutEnd'`. No flee window — flee-after-empty is for casualties only.

If the discarded Dude was the **job leader** and is no longer in play, `continueJobBeginAfterLeaderJoin` fails the job. Backups discarding during job form just leave that posse list.

Zombie: pay if the stash can cover the cost (rulebook AI always pays required GR when possible).

Pay uses `removeGhostRockFromPlayerStash`. Seed stash in tests — `FakeGame::seedPlayers` starts at **0**, so an unseeded Ramiro join auto-discards and looks like the choice never opened.

#### Tests (`_24093_Test`)

| Case | Expect |
|---|---|
| Join with stash | Offer queued; stash unchanged until Pay |
| Wrong dude joining | No offer |
| 0 GR join | Auto-discard; left posse; no window |
| Pay | Stash −1; stays in play; `'resume'` |
| Discard choice | Discard pile; left posse; stash unchanged |
| Pay with 0 GR | Rejected |
| Leader auto-join with stash | Choice before `shootoutStarted`; mark join has not fired |
| Pay after leader auto-join | Panel opens; form leader |
| 0 GR leader auto-join | Leader posse empty; panel never opens; `'end'` |
| Discard leader after the choice | Resume `'shootoutEnd'`; no Choose Shooters |
| `actJoinPosse` backup | Choice window; already in posse |
| Job leader join with stash | Choice before `jobStarted` |
| Zombie with stash | Pays |

Also test mark auto-join, job-form join, and Pinto/La Quema ability join if you add those fire sites to a later card with the same shape.

### Shootout reveal cheatin' hand (canonical — Bass Reeves `_24077`)

Printed: *If your opponent in Bass' shootout reveals a cheatin' hand and yours is legal, raise your hand rank by 1.*

**WHY `EventCheatinHand` (Pattern A), not a Resolution hook:** This is a forced trigger at reveal, not a player-chosen Resolution or Cheatin' Resolution. `ShootoutTrait::stShootoutReveal()` queues `EventFactory::createCheatinHandEvent($revealedPlayerId, $hand->handRank)` for each revealed cheatin' hand and drains `runEvents(true)`.

**WHY the event fires *after* `clearShootoutHandRankMods()` and `clearShootoutCheatinResolutions()`:** Those clears wipe per-round rank deltas. Firing `EventCheatinHand` before them would erase Bass's +1 before `stShootoutCompare`. Do **not** move the event earlier "for consistency." Firing it does not open Cheatin' Resolutions.

**Gates in `handleEvent`:** `instanceof EventCheatinHand` → `ControllerId > 0` → `$event->playerId !== $playerId` → `isDudeInPlayerPosse($this->Id, $playerId)` → `getShootoutOpponentId($playerId) === $event->playerId` → `evaluateGamblingHand($playerId)` non-null & `!isCheatin()` → `raiseShootoutHandRank($playerId, 1, $this->Id)`.

**WHY `$event->playerId` is the trigger:** `stShootoutReveal` queues one event per cheatin' draw hand, tagged with **that** player's id. `$event->playerId !== controller` plus `getShootoutOpponentId` means the raise fires because the **opponent** cheated. Evaluating the controller's hand is only for Bass's "and yours is legal" clause. Own-side cheatin' with a legal opponent must leave the delta at 0.

#### Amount upgrade when own hand is legal (canonical — Tommy Harden `_24067`)

Printed: *If your opponent in Tommy's shootout reveals a cheatin' hand, raise your hand rank by 1 this round. If your draw hand is also legal, raise it by 2 instead.*

Same Bass posse / shootout-opponent gates. Do **not** copy Bass's `!isCheatin()` early-return: Tommy still raises **+1** when the controller's hand is also cheatin'. Own legality only chooses the amount.

**WHY +2 instead, not +1 then +2:** "instead" replaces the +1. A legal own hand is a single `raiseShootoutHandRank($playerId, 2, $this->Id)`. Assert delta **2**, not 3.

**WHY `evaluateGamblingHand($playerId)` after the opponent gates:** that call reads the **controller's** draw hand for the amount. It is not a second cheatin' check on the trigger. If the hand is null, skip (no shootout hand to raise).

`raiseShootoutHandRank` already queues `EventShootoutHandRankChanged`; EventHub logs `shootoutHandRankChanged` with the source inject code. Do not add a second card `message` for the same raise.

#### Tests (Bass `_24077` / Tommy `_24067`)

| Case | Expect |
|---|---|
| Opponent cheatin', own legal, Dude in posse | Bass +1; Tommy +2 |
| Both hands cheatin' | Bass 0; Tommy +1 |
| Own cheatin', opponent legal | 0 (leader **and** mark) |
| Dude at home / not in posse | 0 |
| Synthetic `EventCheatinHand` tagged as the controller | 0, even if both hands are cheatin' |
| Synthetic `EventCheatinHand` tagged as the opponent | raise the controller only |
| Lowball `EventCheatinHand` | 0 ("…'s shootout") |

### Optional cheatin'-reveal trait (canonical — Philip Swinford `_24066`)

Printed: *Whenever an opponent reveals a cheatin' hand and yours is legal, you may discard a card from your play hand to draw a card.*

This is a **trait** (plain text), not a printed React and not a hub Action. Do **not** copy Bass's posse / shootout-opponent gates: Philip's text never says shootout, posse, or shooter. Rulebook Gamblin': those traits fire on Lowball unless the text requires being in a shootout. Shootout reveal fires the same `EventCheatinHand`.

**WHY enqueue, not resolve in `handleEvent`:** "you may" cannot auto-discard. Shootout reveal drains with `runEvents(true)`, which skips transitions. The card only calls `queueCheatinRevealTraitOffer`. After the drain, `stShootoutReveal` / Gamblin' resolution events hop to `CHEATIN_REVEAL_TRAITS_CHECK` (`128`) **before** Resolution or Gamblin' Cheatin' Resolutions (traits first).

**WHY snapshot Lowball legality (`GAMBLIN_HAND_LEGAL`):** `finishGamblinResolution` discards Lowball hands **before** `EventCheatinHand` is queued. After that, `evaluateGamblingHand` is null, so "yours is legal" would never be true. Snapshot legal player ids before discard. Do **not** delay the discard — existing tests and UI already treat Lowball as discarded at resolution. Shootout hands stay until later, so shootout still uses live `evaluateGamblingHand`.

**WHY not Used / not `React_NNNNN`:** traits are not once-per-turn abilities, and the card never says React. "Whenever" can fire every reveal. Decline is not a use.

**WHY play hand, not the poker draw hand:** printed cost is `Hand-{id}`. Reject a `GamblingHand-{id}` card id. Empty play hand → skip the offer ("do A to do B").

**Gates in `handleEvent`:** `instanceof EventCheatinHand` → `isInPlay()` → controller > 0 → `$event->playerId !== $playerId` → own draw hand legal (shootout: live evaluate; Gamblin': `isGamblinHandLegal`) → play hand count > 0 → enqueue `{dudeId, playerId, cheaterId}`.

**Trait order:** Gamblin' starts with the **previous** turn's Dealer (`GAMBLIN_TRAIT_DEALER`, saved before `setDealerFromLowball`). Shootout starts with the current Dealer. Check state pops illegal leftovers (Dude left play, empty play hand).

**Confirm:** validate discard id against play-hand ids **before** `getCardObjectFromDb`; `cardDiscardedFromHand` + `playerDrawCard` + private `drawCard`. Decline pops the offer only. Zombie declines.

**JS:** undim (`setPlayHandBlurred(false)`) and single-select the **acting player's** play hand only. Never remount or undim an opponent's hand. Keep the poker row visible but `selectionMode: 'none'`.

#### Tests (`_24066_Test`)

| Case | Expect |
|---|---|
| Shootout: opponent cheatin', own legal, Philip at home | offer + check opens `24066` |
| Own hand also cheatin' / opponent legal / Philip in hand / empty play hand | no offer |
| Confirm | play-hand card discarded, deck card drawn, queue empty |
| Confirm a poker draw-hand id | rejected |
| Decline | play hand unchanged |
| Gamblin' full flow | snapshot survives Lowball discard; drain offers Philip |
| Empty queue | resumes shootout Resolution check or Gamblin' Cheatin' Resolution check |

### React after Shootout Hex cast (canonical — Dave `_24086` + `React_24086`)

Printed: *React: After Dave casts a Shootout Hex, you may discard the Hex to have all dudes currently in the shootout become a draw for this round.*

This is still **Pattern A** (event → `handleEvent`), **not** Pattern B hub Action. Hex casting lives on the **Spell** ([`create-spell`](../create-spell/SKILL.md)); the Dude owns a **`React_NNNNN` composite**.

**WHY `React_NNNNN` in its own class (7s `Reaction_*`):** printed Reacts are composites like Actions — `IHasReacts` + `ReactTrait` + `modules/php/cards/<exp>/reacts/React_NNNNN.php`. Card::handleEvent forwards to Reacts. Do **not** put React `handleEvent` / resolve methods on the Dude/Outfit/Spell class body, and do **not** use `Action_NNNNN` (hub scanners would treat it as a play).

**WHY shared `EventHexCastResolved`, not a Dave branch in `Action_24181::finishCast`:** every Shootout Hex needs the same after-window. Hex Actions call `ShootoutTrait::finishShootoutHexCast(...)` once; Reacts listen. Do not hardcode Dude ids inside spell Actions.

**WHY confirm/decline GameState (not `playerReaction` suite):** Dave is shootout-only and still on `State_shootout24086`. The shared hub now exists for any-phase Reacts (`_24126`); do not clone Dave for those. Optional "you may" mirrors Sloane Nightfall: React `handleEvent` stashes pending ids in globals → caller transitions to a card GameState. Decline ≠ Back — Back would imply aborting the cast (costs already paid).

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
6. **Status bar** — `getReactDescription` calls `parent::getReactDescription` (`{Title} > React: `) then the prompt. Dave's GameState `descriptionMyTurn` must carry the same breadcrumb — his window is not `playerReaction`, so `applyPlayerReactionTitle` never runs.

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
- Put "ace to cover casualties → reduce remaining" on `EventDudeAced` handleEvent or hardcode a card id in ShootoutTrait — override `getCasualtyAceRemainingReduction` and fold `aceBonus` into the coverage model (`_24042`).
- Treat aceBonus as a fixed leave option that must fit the limit entirely — base ace is exact; bonus may partial-fill (otherwise lone Brute vs 3 cannot reach best=3).
- Treat **"While … has a Melee Weapon, he is a stud"** as a shootout-only Stud (`SHOOTOUT_STUD_UNTIL_END` / panel-only). It is a continuous board trait — override `getAbilityShooterOverride` and fold into `getDudeAttachmentBulletType` (`_24070`).
- Count attached Miracles / Hexes as **"Mystical goods"** — scan `getGoodsAttachedToDude`, not every card on `Dude-{id}`.
- Require only `Weapon` for **"Melee Weapon"** — both keywords must match; Shotgun is not Melee.
- Queue attachment discard without `addCardToWorld` — `buildWorld` skips `Dude-{id}`, so EventHub never sees the goods and the While stays on.
- Put host attachment refresh in `moveCard` for While-on-goods — attach still holds the caller's Dude; refresh in the hub discard path (and existing attach/trade helpers) instead.
- Copy Bass `_24077` posse / "Bass' shootout" gates onto a cheatin'-reveal trait whose text does **not** mention shootout, posse, or shooter (`_24066`).
- Copy Bass's `!evaluateGamblingHand()->isCheatin()` early-return onto a shootout-reveal raise whose text still pays +1 when the controller's hand is cheatin' (`_24067`). Own legality is an amount upgrade only when the card says so.
- Treat `$event->playerId` on `EventCheatinHand` as the controller. It is the player who **revealed** the cheatin' hand. Ignore the event when that id is the Dude's controller; require it to equal `getShootoutOpponentId`.
- Raise +1 and then +2 when the text says **"raise it by N instead"**. "Instead" is one raise of N.
- Emit a second `message` after `raiseShootoutHandRank` — EventHub already logs `shootoutHandRankChanged`.
- Treat **"Whenever … you may …"** cheatin'-reveal text as a printed React (`React_NNNNN` + Used). It is an optional trait: enqueue, confirm/decline, no Used.
- Auto-resolve an optional cheatin'-reveal trait inside `handleEvent`, or `nextState` from the card during `runEvents(true)`.
- Ask `evaluateGamblingHand` for "yours is legal" after Lowball hands are discarded — use `GAMBLIN_HAND_LEGAL`.
- Discard from / select the poker draw hand when the text says **play hand**.
- Undim or remount an opponent's private hand when opening the play-hand discard window.
- Queue a Nightfall-style `EventTransition` from a posse-join `handleEvent` — join drains `runEvents(true)` and **swallow** non-reaction transitions. Enqueue a pending offer and hop from the fire-site caller (`_24093`).
- Auto-pay a "pay N or discard" join trait, or force Discard when the player can still pay. "Or" is a choice. Auto-discard only when the stash cannot pay.
- Open the join-choice window **after** `openPendingReactWindow`. Traits resolve before Reacts.
- Return from `stShootoutBegin` / `beginJobAfterMarkEffects` after hopping on the leader join without a resume that still fires the mark join / `jobStarted`.
- Discard a posse Dude without removing him from shootout **and** job posse lists — `EventDudeDiscarded` does not.
- Award bounty to the controller who discarded their own Ramiro.
- Let formation continue into Shootout Plays / Choose Your Shooters after a join-trait discard emptied a posse. End the shootout as soon as a posse is empty.
- Hop for a join choice **inside** `joinDudeToPosseByAbility`. The Pinto / La Quema caller hops after `setUsed`.
- Re-fire `EventDudeJoinedPosse` when an opposed job copies posses into the shootout.
- Leave `seedPlayers` stash at 0 in a pay-or-discard test and then wonder why the choice never opened.
