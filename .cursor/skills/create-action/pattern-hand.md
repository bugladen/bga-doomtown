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

**Current behavior (user decision, 2026-12-10):** the card is discarded as soon as costs are paid and it is announced — `JobTrait::discardPlayedHandAction` called from `payAndTriggerInHandAction` right after `setUsed`. Do **not** move it back to resolve time. See journal `2026-12-10-05-hand-action-discard-on-announce.md`. (Older text here said "discard on success/fail" — superseded.)

### White highlight while choosing (required for every hand Action)

While the player is making choices **before the card is discarded** (choose leader, and any other pre-pay/pre-announce pick), the Action card in the hand must be **highlighted white** — the "locked-in context, not clickable" colour: `--dt-select-context: #ffffff` (see `.dt-callout-context` in `doomtown.css` for the outline pattern).

- Hand card only; no board seats lit for the card itself.
- Clear the highlight when the card is discarded / the pre-pay flow is left (cancel, confirm, reconnect into another state).
- Visible to the active player at minimum; follow the Call Out context precedent (public) if opponents can see the hand slot.
- Mugging (`_24216`) is the first consumer; new hand Actions must reuse the same helper rather than inventing a new colour/class.

### Non-Job hand Noon Actions (canonical: `_24223` Belligerence)

Still `HandAction` + Actin', with `RequiresLeaderSelected = false` so `actHighNoonActinChosen` calls `payAndTriggerInHandAction()` directly from `HIGH_NOON_ACTIN_CHOOSE_ACTION` (skipping chooseLeader).

- **Multi-ability Action cards**: register multiple `HandAction` subclasses (`Action_NNNNN_1`, `Action_NNNNN_2`) in `$this->Actions`, with distinct transition keys (`'NNNNN_1'`, `'NNNNN_2'`) and GameState classes (`State_highNoonNNNNN_1`, `State_highNoonNNNNN_2`).
- **Ability-level Ghost Rock cost** (e.g. `Noon, Pay 1 Ghost Rock:` on a 0-cost card): override `HandAction::getTotalGhostRockCost(Game $game): int` (`return parent::getTotalGhostRockCost($game) + N;`). Availability, Actin' `cost` badge, and `payAndTriggerInHandAction()` stash deduction all read it automatically.
- **No `actBack()` in post-pay target states**: because `payAndTriggerInHandAction()` already deducted GR and discarded the card to `Discard-{playerId}`, the target-selection GameState must NOT expose `actBack()` (or a client Back button).
- **`findAction()` reads globals, not hand**: look up the card from `Game::JOB_CARD_ID` + `Game::JOB_ACTION_ID` via `getCardObjectFromDb($cardId)` — the card is already in Discard when the GameState runs.
- **"Until Noon next turn" bonuses**: do **not** use `TurnBullets`/`TurnInfluence` (those clear on `EventNightfallRefresh`). Use `LocationTrait::addNextNoonBulletsToDude()` / `addNextNoonInfluenceToDude()`, which fold into `refreshDudeAttachmentBonuses()` and sweep-clear on `EventHighNoonBegin` via `EventHub` → `endNextNoonBonusesForAllPlayers()`.
- **Turn-long Conditions from discarded hand Actions (`_24226`)**: because hand Actions are discarded on announce, any turn-long effect stamped on a Dude must be cleared by `EventHub` on `EventNightfallRefresh` (never rely on the Action card still being in play). Mirror `Game::*_CONDITION` in `tests/harness/FakeGame.php` and `modules/js/Game.js`, emit `conditionNNNNNStarted` / `conditionNNNNNEnded` in `Notifications.js`, and reuse `showHighNoon24223` / `clearHighNoon24223` / `refreshHighNoon24223Buttons` for any post-pay single-dude-select state (`actinDudeIds` + `actSelectActinDude`).
- **Wanted & Event gotchas**: check wanted dudes via `$dude->Bounty > 0` (there is no `Dude::isWanted()`), and import `Bga\Games\doomtown\world\events\Event` (not `world\Event`).
- **Post-pay zombie**: do **not** call `isAvailableToPlayer` after announce. `HandAction` requires the card still in hand, so that check fails and the zombie would skip the effect. Pick the first remaining eligible target, or `advanceHighNoonAfterPlay` if none (`State_highNoon24223_1`, `State_highNoon24226`, `State_highNoon24238`).
- **Used after discard**: `payAndTriggerInHandAction` calls `setUsed(true)`, then `moveCard` to discard clears Used so a reshuffled copy is not permanently Used. Assert `actionUsed` notify flags `[true, false]`, not `$discardedCard->getActions()[0]->Used === true`.

### Hand Noon card-effect callouts (canonical: `_24238` Bounty Hunter)

`<b>Noon:</b>` text that **calls out** a dude is still a non-Job hand Action (`RequiresLeaderSelected` depends on who the caller is), then leaves High Noon through the shared callout machine.

- **Reuse, do not fork**: stage `Game::CALL_OUT_LEADER_ID` + `Game::CALL_OUT_MARK_ID`, call `ShootoutTrait::announceCallOutIssued($leader, $mark, $playerId)`, then transition. Same globals / `stShootoutBegin` as Noon 4.9 and Bass Reeves `_24077`. Card GameState needs `'callOutAccept' => States::SHOOTOUT_BEGIN`. If the mark **may refuse**, also add `'callOutRespond' => States::HIGH_NOON_CALL_OUT_RESPOND`, `changeActivePlayer($markController)`, and `giveExtraTime` (Bass pattern).
- **"Who cannot refuse" (`_24238`)**: skip the respond window even when the mark is unbooted or at home — same `callOutAccept` hop as a booted mark. Log that the mark cannot refuse. Default card-effect callouts **can** still be refused (rulebook 4.9); only skip respond when the card says cannot refuse, or the mark is booted.
- **Who is the leader**:
  - Token / spawned caller (`_24238`): `RequiresLeaderSelected = false`. The playing player does not need a dude in play. Spawn first, then the token is `CALL_OUT_LEADER_ID`.
  - "One of your dudes calls out …" (future `_24218`): that dude **is** the leader. Do not copy `_24238`'s no-leader flag.
- **Marks**: callouts require an **opposing** dude (`ControllerId !== acting player`), even if the printed text omits "opposing" (create-dude pattern-b; `stShootoutBegin` needs two controllers). Card-effect callouts **may** target a dude at their home (rulebook 4.9). Booted marks stay legal.
- **Gunslinger tokens at Noon**: call `ShootoutTrait::spawnGunslingerTokenAtLocation($playerId, $location)` — unbooted, not yet in a posse. Do **not** call `spawnGunslingerTokenInPosse` (needs an active shootout side) or `spawnGunslingerTokenInJobLeaderPosse` (needs a forming job). `stShootoutBegin` seeds the posse from `CALL_OUT_LEADER_ID`. Removal stays on `_24261::handleEvent(EventShootoutEnded)`. Log the token enter with `getInjectCode()` before the callout line.
- **JS**: post-pay single-dude pick reuses `showHighNoon24223` / `clearHighNoon24223` / `refreshHighNoon24223Buttons` (`actinDudeIds` + `actSelectActinDude`). No `actBack()`.

### Hand Resolution Actions (canonical: `_24257` Point Blank)

Printed **`<b>Resolution:</b>`** without **Cheatin'** is a Shootout Resolution only. Do **not** copy Coachwhip.

- **Flags & scanning**: override `isResolutionAction(): bool => true`. Leave `isCheatinResolutionAction()` false. `getAvailableResolutionActionsForPlayer()` scans hand `Action` cards automatically. `getAvailableGamblinCheatinResolutionActionsForPlayer()` lists only Cheatin' Resolutions — a plain Resolution must **not** appear there. Also assert it is absent from Actin' and Shootout Plays.
- **Pre-commit target select (`actBack()` allowed)**: `transitionToChosenResolutionAction()` should `nextState('NNNNN')`, **not** `beginResolution()`. The card stays in hand until confirm, same as hand Shootout Actions and in-play Resolution confirms (`_24085`). `State_shootoutResolutionNNNNN` exposes `actBack()` returning directly to `SHOOTOUT_RESOLUTION`, and the hand card uses `applyHandActionContextHighlight()` while picking. On confirm (`resolveConfirm()`), deduct stash if cost > 0, notify `actionCardPlayed`, `addCardToWorld` + `setUsed`, `discardPlayedHandAction`, apply the caster's cost/effect, then continue.
- **Do not discard on hub click.** A hand Cheatin' Resolution's `beginResolution()` (`_24224`, `_24240`) discards immediately because the Cheatin' "used against" mark happens at announce. A plain Resolution still has a caster target pick; Back must return to the Resolution hub without discarding.
- **Presence**: rulebook Resolution — abilities can only affect dudes in the shootout unless bringing a dude into the posse. "Your dude in this posse" is `isDudeInPlayerPosse` + `ControllerId`. Panel-only picks: `#dt-shootout-overlay .dt-shootout-dude[data-card-id="…"]` (`applyShootout24181Highlights`). Do not light board seats.
- **Boot as a cost**: if the text says Boot a dude, that dude must be unbooted. Stud checks use `$game->getEffectiveBulletType($dude)` (Dave all-Draw, Stud-until-end, attachments). Printed **non-token** excludes Gunslinger `_24261`, which is a Stud token.
- **Availability is the full effect**: if the caster must boot a stud **and** the opponent must ace a lower-bullet dude, list only studs that have at least one legal follow-up. Equal bullets are not "lower". Rulebook: if the ability cannot resolve, it cannot be used.
- **Hiding in the Shadows does not apply.** That Condition blocks **Shootout** abilities only. A Resolution that aces or boots an opposing posse dude must **not** call `canOpposingShootoutAbilityAffectDude()`. Add a regression that a protected opposing dude stays legal.
- **Opponent follow-up (`_24257`)**: if the printed text says the opponent **must** choose, do not let the caster pick both sides. After confirm, stash a card-local context global (`casterId`, `opponentId`, `cardId`, chosen dude / bullets), `changeActivePlayer($opponentId)`, `giveExtraTime`, and hop to a second GameState (`SHOOTOUT_RESOLUTION_NNNNN_ACE` / `502NNNN`). The opponent state has **no** `actBack()`. Then `removeDudeFromShootoutPosseIfPresent` + `aceDudeFromPlayByEffect($dude, $casterId, $cardId)` + `notifyPosseSync()`. Pass the **caster** as acting player so a Wanted dude's bounty is not skipped (the chooser is that dude's controller). Put `'end' => SHOOTOUT_END` on the ace state — acing the last opposing dude empties a posse, and `advanceShootoutResolutionAfterPlay()` already ends the fight.
- **Restore active player**: after the opponent chooses, `changeActivePlayer($casterId)` **before** `advanceShootoutResolutionAfterPlay()`. That helper then calls `activeNextPlayer()`. Regression: in a 2-player game, assert the **next** player is active after the ace, not the caster. Skipping the restore would advance from the opponent and give the caster another Resolution in a row.
- **findAction while still in hand**: scan `getHandCardsWithActionsForPlayer` by `CHOSEN_ACTION`, then `getAvailableResolutionActionsForPlayer`. After discard, the opponent state reads the context global, not the hand.
- **Cleanup**: clear the context global in `clearShootoutState()` and mirror it on `FakeGame`. Reload the dude after `EventCardBooted` + `runEvents(true)` before reading `Booted` / bullets (`EventFactory` is `Bga\Games\doomtown\EventFactory`).

### Hand Cheatin' Resolution Actions (canonical: `_24224` Coachwhip!)

Printed **`<b>Cheatin' Resolution:</b>`** `HandAction`s can be played during **both** `SHOOTOUT_RESOLUTION` and `GAMBLIN_CHEATIN_RESOLUTION`. A card that also prints a plain `<b>Resolution:</b>` ability is a second HandAction (or a second play path) — do not send the plain Resolution through this Gamblin' hop.

- **Flags**: override `isResolutionAction(): bool => true` and `isCheatinResolutionAction(): bool => true`. `FrameworkActionsTrait::getAvailableResolutionActionsForPlayer()` and `getAvailableGamblinCheatinResolutionActionsForPlayer()` both scan hand `Action` cards automatically.
- **Context detection**: `(string) $game->globals->get(Game::SHOOTOUT_LOCATION, '') !== ''` distinguishes shootout vs Gamblin'. In Gamblin', cheatin' players are stored in `Game::GAMBLIN_CHEATIN_PLAYERS`; `GAMBLIN_CHEATIN_RESOLUTION_CHECK` (`125`) skips straight to `GAMBLIN_PHASE_END` when empty.
- **Announce & shared state**: `transitionToChosenResolutionAction($action, $mode)` delegates to `Action_NNNNN::beginResolution($game, $mode)` which deducts stash if cost > 0, calls `discardPlayedHandAction($owner, $playerId)` (note arg order: `Card` first, `int` second), marks `markCheatinResolutionUsedAgainst($cheatinPlayerId)`, saves `Game::CHEATIN_RESOLUTION_CONTEXT` (`mode`, `casterId`, `cheatinPlayerId`, `chooserId`, `cardId`, `actionId`), switches active player to `$chooserId` when the cheatin' opponent chooses, and transitions into a single shared target-select GameState (`'next'` → `SHOOTOUT_RESOLUTION_CHECK`, `'next_gamblin'` → `GAMBLIN_CHEATIN_RESOLUTION_NEXT`). Route to the **check** states, never directly to `SHOOTOUT_RESOLUTION` / `GAMBLIN_CHEATIN_RESOLUTION`, so players with no remaining plays are auto-passed (see `.cursor/rules/shootout-state-entry.mdc`).
- **Announce details (`_24240`)**: in `beginResolution()`, pay any cost with `removeGhostRockFromPlayerStash()` (`adjustPlayerStash` does not exist), notify `actionCardPlayed`, `addCardToWorld` + `setUsed` + `runEvents(true)`, `discardPlayedHandAction`, then `runEvents(true)` again. The discard queues `actionUsed` false, and nothing else drains it before the pick state. Coachwhip skips `setUsed`; do not copy that. There is no `actBack()`, even when the caster makes the first pick.
- **"If your hand is legal"**: read what that clause changes on this card. Coachwhip moves the choice to the caster. `_24240` keeps the caster's pick either way and only unlocks a later clause. Ricochet `_24242` adds a bonus, and Flight of the Lepus `_24249` ("If you revealed a legal hand") allows one more target. A cheatin' caster can still play the card unless the printed text requires a legal hand.
- **Restore active player**: if another player is active (`$chooserId !== $casterId`, or an opponent follow-up), call `changeActivePlayer($casterId)` before `advanceShootoutResolutionAfterPlay()` / `advanceGamblinCheatinResolutionAfterPlay()` so turn order advances from the caster.
- **Acing a dude during a shootout**: call `ShootoutTrait::removeDudeFromShootoutPosseIfPresent($dude->Id)` + `aceDudeFromPlayByEffect($dude, $casterId, $cardId)` + `notifyPosseSync()` if removed from a posse.
- **JS target selection**: during a shootout, highlight `#dt-shootout-overlay .dt-shootout-dude[data-card-id="…"]` for posse dudes and `getDudeHighlightElement(id)` for non-posse / Gamblin' dudes — never dual-highlight board + panel for the same dude.

#### Changing a revealed draw hand (`_24240` This'll Hurt in the Mornin')

- **Which hand**: "an opponent's cheatin' hand" is the revealed draw hand, `GamblingHand-{id}`. Philip `_24066` discards from the play hand; do not copy that. `getGamblingHandCards()` is protected, so card code reads `getCardPropertiesInGamblingHand()`.
- **Live legality**: gate on `evaluateGamblingHand($opponentId, $lowball)`. In Gamblin', pass `true` and also require the opponent in `GAMBLIN_CHEATIN_PLAYERS`. Lowball hands stay live while the Cheatin' window is open (`GAMBLIN_LOWBALL_PENDING`), and the winner is settled afterward. `_24240` stores the caster's legality in `CHEATIN_RESOLUTION_CONTEXT` at announce because only the opponent's hand changes. If a card changes the caster's own hand, decide when the clause is checked.
- **Owner vs holder**: a draw hand can hold another player's cards (Quickdraw `_24165`, Bottom Dealin' `_24214`). Discarded cards go to `Discard-{OwnerId}` and aced cards to the owner's Boot Hill. Draw replacements from the deck the text names (`_24240`: the discarded card's owner; `_24214`: the caster) with `playerDrawCardTo($deckOwnerId, getPlayerGamblingHandName($holderId))`.
- **Sentence by sentence**: finish every discard, including its log line, before drawing any replacement. Interleaving them lets a reshuffle on an empty deck take back only some of the discarded cards.
- **After the change**: keep five cards, because `evaluateGamblingHand()` returns null otherwise. In Gamblin', call `syncGamblinHandLegality()` so the snapshots Coachwhip and Philip read stay current. Leave `SHOOTOUT_HAND_RANK_DELTAS` alone; they belong to the player. Do not raise `EventCheatinHand` again, since reveal traits (Tommy `_24067`) already resolved. `markCheatinResolutionUsedAgainst` still blocks a second Cheatin' Resolution even if the new hand is cheatin'.
- **Event and sync**: after the cards move, call `buildWorld()`, queue `EventFactory::createDrawHandCardsReplacedEvent($holderId, $sourceCardId, $lowball, $discardedIds, $drawnIds)`, and `runEvents(true)`. The hub repaints the holder's row, updates deck counts, logs the new hand, and sends `drawHandCardsReplaced` with `discards` keyed by owner. `notifyCardsDiscarded()` is log-only, so any other path that moves cards into or out of discard must ship the refreshed piles on a notify the client handles. Bottom Dealin' `_24214` can reuse this event. Comin' Up Roses `_24234` changes suit and value in place, so it needs its own event or an extension of this one.
- **Open question, Jokers**: `discardGamblingHand()` aces a Joker after use, but `_24240` currently sends a discarded Joker to the discard pile. Ask the user before relying on either behavior for a new card.
- **Picker UI**: `#gambling-hand` shows only the local player's draw hand, and the opponent's revealed cards appear only in the log. Ship their props in state args and reuse `mount24240Panel(label, cards)` / `unmount24240Panel()` in `OnEnteringState.dt2.js`. It returns `{ node, cardId }` entries; attach click handlers and paint selection yourself, as `showCheatinResolution24240` and `refreshCheatinResolution24240Buttons` do. A multi-card pick sends a comma-separated string to PHP, which dedupes and re-validates it. If you build another panel inside `#starting-hand-wrapper`:
  - Set `pointer-events: auto`. The floating desktop wrapper is `pointer-events: none`, so clicks fall through. Mobile hides this bug.
  - Place it above `#gambling-hand-row`, whose negative bottom margin covers anything below it.
  - Open `#starting-hand-placeholder` if it is hidden (empty play hand), and restore it on leave. On mobile, scroll the panel into view.
  - Give nodes their own ids (`dt-NNNNN-card-{id}`), because board lookups own `card-{id}`.
  - Paint selectability in the `refresh…Buttons()` handler, so a player marked active after state entry can still pick.
  - Keep confirm on the status bar. A full-screen modal like the upkeep overlay would cover it.
  - PHP tests cannot see this. Click through the panel on desktop, or hit-test it in a local page that loads the real Game module.

#### Per-card "pay you N ghost rock or ace the card" (`_24240`)

- **Queue**: store `pendingCardIds` in `CHEATIN_RESOLUTION_CONTEXT`, switch to the opponent, and open a second shared GameState (`5024240`). Resolve one card at a time and loop with a `'stay'` transition to the same state. The opponent may mix choices. The follow-up state needs the same `'next'` / `'end'` / `'next_gamblin'` exits.
- **Paying another player**: `removeGhostRockFromPlayerStash($payer, N)` then `addGhostRockToStash($receiver, N)`. The add helper sends nothing, so emit a `stash` notify for the receiver with `player_id` and `stash`, or their counter stays stale.
- **Cannot pay**: hide the pay button (`canPay` in args) and reject it in PHP. Payment comes from the stash only; borrowing from the bank is for the ante.
- **Acing a discarded card**: use `aceCardFromPlay($card, $actingPlayerId, …)`, even for a Dude card. It sends the card to its owner's Boot Hill and refreshes the discard pile it left. `aceDudeFromPlayByEffect()` is for dudes in play (bounty, attachments).
- **Reshuffled before the follow-up** (user ruling 2026-12-30 for `_24240`): keep printed order. If a replacement draw reshuffled the discarded card out of discard, whether it sits in the deck or was redrawn, it cannot be aced. The opponent must pay if able, and the card is skipped otherwise. `_24240` settles these automatically with a log line. For any later clause that acts on an earlier discarded card, re-check that the card is still in discard. If DT2e and the floor rules (`misc/Assets/doomtown_floor_rules_v1.5.pdf`) are silent, ask the user. The Reloaded compendium 1.9.2 is not an authority.
- **Explain each choice in the log**: name the source card, the card concerned, the other player, and where the card ends up. Pass the optional `$message` and `$extraArgs` to `removeGhostRockFromPlayerStash()` and `aceCardFromPlay()` so the choice is described on the existing `stash` / `cardAced` line. Extra args cannot override the helper's own payload. Give a forced outcome its own wording ("has no Ghost Rock … and must ace"), because "instead of paying" implies a choice. Keep `card_id` / `outfit_id` out of stash extra args; the client flies Ghost Rock from them. Hydrate hover with `card` / `source` props.

### Hand Shootout Actions (canonical: `_24236` Pinned Down)

`HandAction` subclasses can also be played during `SHOOTOUT_PLAYS`:

- **Flags & scanning**: override `isShootoutAction(): bool => true`. `FrameworkActionsTrait::getAvailableShootoutActionsForPlayer()` scans `getHandCardsWithActionsForPlayer()` automatically (mirroring `getAvailableResolutionActionsForPlayer()`), and `transitionToChosenShootoutAction()` routes to the card's `SHOOTOUT_NNNNN` GameState.
- **Pre-commit target select (`actBack()` allowed)**: unlike post-pay Noon states, the card is **not** paid or discarded until confirm — so `State_shootoutNNNNN` exposes `actBack()` (returning directly to `SHOOTOUT_PLAYS`), and the hand card uses `applyHandActionContextHighlight()` for the white context highlight while picking. On confirm (`resolveConfirm()`), deduct stash if cost > 0, notify `actionCardPlayed`, `addCardToWorld` + `setUsed`, `discardPlayedHandAction`, apply the effect, and call `advanceShootoutPlaysAfterPlay()` (which routes through `SHOOTOUT_PLAYS_CHECK`).
- **Panel-only selection & opposing protection**: filter candidates through `ShootoutTrait::canOpposingShootoutAbilityAffectDude()` (Hiding in the Shadows `_24226`) and highlight only `#dt-shootout-overlay .dt-shootout-dude[data-card-id="…"]` (e.g. `applyShootout24181Highlights`, per `.cursor/rules/shootout-panel-select.mdc`) **when the dude is already in a posse**. If the ability brings a dude into the posse (`_24220`), highlight board `#card-{id}` via `applyActinDudeHighlights` — that dude is not a panel member yet. Still show the shootout panel. Do not dual-highlight board + panel for the same dude.
- **Shootout-scoped stat modifiers (`Dude::$ShootoutBullets`)**: do **not** only subtract from a local variable in `calculatePosseBulletBonuses()` — that leaves board/panel bullet badges stale and hides the change from card effects reading `ModifiedBullets`. Use `LocationTrait::addShootoutBulletsToDude()` / `clearShootoutBulletsOnDude()` (folded into `refreshDudeAttachmentBonuses()`, clamped at `max(0, …)`, cleared in `Dude::resetCard()` and `ShootoutTrait::clearAllShootoutBullets()` during `clearShootoutState()`), which updates `ModifiedBullets` and emits `dudeBulletsChanged` with badge pulse.
- **Dual panel selection (`_24228` Pistol Whip)**: when a Shootout Action picks one dude from your posse and one from the opposing posse, keep both picks in a **single** `State_shootoutNNNNN` (`ownDudeIds` + `opposingDudeIds`, `actConfirmNNNNN($own_dude_id, $target_dude_id)`) with two independent `.dt-actin-selected` groups in `#dt-shootout-overlay` and Confirm enabled once both are chosen — avoids a second round-trip while keeping `actBack()` pre-commit.
- **Reload after `EventCardBooted` & empty-posse end (`_24228`)**: `EventFactory` is in `Bga\Games\doomtown\EventFactory` (not `world\EventFactory`). After queueing `EventCardBooted` + `runEvents(true)` on a dude, re-fetch via `getCardObjectFromDb()` before calling `addShootoutBulletsToDude()` so you don't overwrite `Booted = true` with a stale object. When sending an opposing posse dude home booted via `ShootoutTrait::sendOpposingDudeHomeBootedByAbility()`, check its `bool` return: if true (a posse emptied), transition to `'end'` (`SHOOTOUT_END`) instead of calling `advanceShootoutPlaysAfterPlay()`.
- **"Your dude" / presence (`_24231`)**: rulebook Shootout Plays — a dude must be **present in the shootout** to be targeted by a Shootout ability. "Give your dude …" without "in this posse" still means a dude **you control in your posse**, not any in-play dude. Include **booted** own-posse dudes unless the printed text boots that dude. Do **not** copy `_24228`'s unbooted filter onto a card with no boot cost. Do **not** copy `_24228`'s send-home `'end'` hop unless the card can empty a posse.
- **Join from outside (`_24220`)**: rulebook Shootout Plays — a dude outside the shootout can be the target of a Shootout ability if it **brings that dude into the shootout**. "One of your dudes joins your posse" is that exception. Do **not** copy `_24231`'s "already in your posse" filter. List own in-play dudes not already in a posse (booted, adjacent, or far stay legal unless the card names a location). Confirm with `joinDudeToPosseByAbility($dude, $playerId)` — it moves them if needed, keeps current boot state, applies Private shootout bounty, and fires `EventDudeJoinedPosse`. Then apply any follow-up (`markDudeStudUntilShootoutEnd` when the text says become a stud) **before** `openPending24093Window(Game::RESUME_24093_SHOOTOUT_PLAYS)` (Pinto hop; Used already set). `_24171` Shadow Walk and similar "joins your posse" stubs should reuse this path.
- **Ability join is not Form Posses (`_24220`)**: Cards Rule All — via card effect, do just what the card says and disregard the normal rules. Form Posses nearby / adjacent boot applies while **forming** a posse (`actJoinPosse` / `getPosseJoinInfo`). An ability that says "joins your posse" does **not** boot the dude and does **not** require them to be nearby, even when the printed text omits `(moving if necessary)`, `(from any location)`, or `(without booting)`. Those parentheticals are reminders (Pinto, La Quema, Carter's). Do **not** call `getPosseJoinInfo`, `persistDudeBooted`, or record `SHOOTOUT_JOIN_BOOTED_IDS` for an ability join. Private bounty still applies. "Cannot" still beats "can."
- **Become a stud (`_24231`)**: Shootout "become a stud" lasts until the end of the shootout. Call `ShootoutTrait::markDudeStudUntilShootoutEnd($dudeId, $sourceId)` (Jacqueline / Winchester / Nabbe). `clearShootoutState()` already runs `clearStudUntilShootoutEnd()`. Do **not** write the grant into `ModifiedShooter`, and do **not** invent a per-card Stud Condition. Keyword gates use `$dude->hasKeyword('Deputy')` so printed Deputy **and** `GrantedKeywords` (Tin Star, Bobo, Studio `debug_AddKeywordToCard`) both count. `+N` bullets still go through `addShootoutBulletsToDude` (same helper as `-N`).
- **Become a draw (`_24221`)**: Shootout "becomes a draw" lasts until the end of the shootout. Call `ShootoutTrait::markDudeDrawUntilShootoutEnd($dudeId, $sourceId)`. `clearShootoutState()` already runs `clearDrawUntilShootoutEnd()`. Do **not** reuse Dave `_24086` all-Draw (round-scoped, posse-wide), do **not** write `ModifiedShooter`, and do **not** invent a per-card Draw Condition for a Shootout-play grant (panel already open). Board/hover follow `getDudeCurrentBulletType()`. Last-applied wins vs Stud-until-end: marking Draw drops the Stud list and clears `_24103`'s hover Condition (the board badge backup still paints Stud while that Condition is present); marking Stud drops the Draw list. Dave all-Draw still wins for the round. `_24241` Rabbit's Sweeping Snare should reuse this helper.
- **"Target dude in this shootout" (`_24221`)**: not "opposing" — own posse and opposing posse are both legal, same as Pinned Down `_24236`. Still filter through `canOpposingShootoutAbilityAffectDude()`. Booted dudes stay legal unless the printed text boots them.
- **Caster modal after the pick (`_24221`)**: printed "A or B. You may spend N ghost rock to give both" is the **caster's** choice. Keep it in **one** `State_shootoutNNNNN`: panel-pick the dude, then mode buttons that confirm (`actConfirmNNNNN($dude_id, $mode)`). Do **not** open a second GameState unless the **opponent** must choose (`_24257`). Ship `modesByDudeId` in state args so JS shows only legal buttons. Optional GR is **not** `getTotalGhostRockCost()` — card Cost stays 0, availability stays true at 0 stash, and the optional spend is deducted on confirm only when Both is chosen.
- **Skip no-op modes (`_24221`)**: rulebook — if no part of an ability changes the game, it cannot be used. `-N` is legal only when `ModifiedBullets > 0` (clamp-to-zero on a 0-bullet dude is a no-op). "Become a draw" is legal only when `getEffectiveBulletType()` is not already Draw (Dave all-Draw counts). A dude with no legal mode is not a target. **Both** is listed only when stash can pay **and both** printed effects would change the game; if only one effect is legal, hide Both (paying GR for a duplicate of the free single mode is not "give both effects"). Gate this in the same PHP mode list that `resolveConfirm` re-checks — hiding the button in JS alone would still let a crafted confirm spend GR.
- **Stackable shootout effects & cleanup**: Shootout abilities last until the end of the shootout (`clearShootoutState()`). If multiple copies can stack on the same dude (e.g. two copies of Pinned Down giving `-6` bullets), store the global list with duplicates allowed and deduplicate when clearing the hover `Condition`. `clearAllShootoutBullets()` sweeps `getAllInPlayDudes()` automatically, so plain `ShootoutBullets` bonuses/penalties do not need a per-card global.

### Do not

- Port 7s interactive Wealth-pay seats.
- Gate hand Actions with in-play `ControllerId` checks from `CardAction::isAvailableToPlayer` without going through `HandAction`.
- Call `setUsed` on the Actin'-list clone before seating the card in World.
- Show Actin' when Cost > Stash or no legal leaders/marks (availability must be a **real** set).
