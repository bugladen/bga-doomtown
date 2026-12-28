> Part of **create-good**. Open from [SKILL.md](SKILL.md) when Text has player-choice Shootout / Noon / React abilities on a Goods card.

## Pattern B — Player-choice Actions on a Good

Canonical Shootout Goods Action with a pull: **Faithful Hound `_24153`** (`Action_24153` + `State_shootout24153` + `State_shootout24153Joker` + `State_shootout24153Choice`). Canonical no-pull Shootout Boot that targets an opposing Dude: **Shotgun `_24151`** (`Action_24151` + `State_shootout24151` only — no Joker, no choice). Canonical confirm-only Shootout Boot that buffs the host: **Winchester Model 1873 `_24160`** (`Action_24160` + `State_shootout24160`).

### Classify the timing word

| Printed timing | Hub |
|---|---|
| `<b>Shootout, Boot:</b>` / `<b>Shootout:</b>` | Shootout plays — `isShootoutAction() === true`; choose via `actShootoutPlayChosen` |
| *"You may attach this card … as a Shootout play"* | Shootout plays — play the **Goods from hand**. Not an in-play ability. Canonical: `_24149` |
| `<b>Noon, Boot:</b>` / `<b>Noon:</b>` | High Noon Actin' — default `CardAction` (not shootout/resolution); mirror create-deed / create-outfit |
| `<b>Resolution…</b>` | Shootout Resolution — `isResolutionAction() === true`; mirror Baker (`_24085`) or LeMat (`_24162`). Gamblin' has no plain Resolution window |
| `<b>Cheatin' Resolution…</b>` | Both `isResolutionAction()` and `isCheatinResolutionAction()`; max 1 per cheatin' opponent per hand (`_24162`). If the text does **not** require a shootout, posse, or shooter, also offer it on `GAMBLIN_CHEATIN_RESOLUTION` (`_24165`) |
| `<b>React…</b>` | **Not** an Action — own `React_NNNNN` (`IHasReacts` + `ReactTrait`). Any-phase: shared `playerReaction` hub ([create-deed pattern-react](../create-deed/pattern-react.md)); `getReactDescription` uses `parent::getReactDescription` (`{Title} > React:` / `Play Hand > {Title} > React:`). |

### Good card shell

```php
class _NNNNN extends Goods implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();
        // … printed fields …
        $this->Actions = [
            new Action_NNNNN(),
        ];
        $this->resetCard();
    }
}
```

`Card::getPropertyArray` already exposes Actions for hover when `IHasActions`.

### Action availability gates (`isAvailableToPlayer`)

Always call `parent::isAvailableToPlayer($playerId, $game)` first (checks controller, `!$this->Used`, and `$owner->isInPlay()` — `.cursor/rules/actions-in-play.mdc`). **Exception:** a printed attach-from-hand Shootout play (`_24149`) skips that parent gate — see below.

1. `$owner instanceof _NNNNN` and (`!$owner->Booted` when `Boot` is a printed cost). The printed Boot is on the **Good**. Do **not** require `!$host->Booted` unless the text boots the dude (`_24151`, `_24153` leave a booted host legal). *"Boot this dude"* is a second boot cost — a booted host cannot pay it (`_24160`).
2. Host Dude from `Location` `Dude-{id}` (`getHostDude`), controlled by `$playerId`.
3. Timing/location gate:
   - **Shootout (standard)**: `$game->isDudeInPlayerPosse($host->Id, $playerId)` (rulebook: attachment's host Dude must be in your posse).
   - **Shootout (joins posse, DT2e p. 24 — canonical `_24145`)**: if the ability moves/joins the host Dude into your posse, allow use from **anywhere in play** when the host is not yet in your posse. If the host is **already** in your posse, require at least one legal target for any secondary effect (e.g. an unbooted opposing posse dude) so it never offers a no-op.
   - **Shootout Resolution on a Good**: host Dude must be in your posse. DT2e: Resolutions can only affect dudes in the shootout unless the ability brings a dude into the posse.
   - **Gamblin' Cheatin' Resolution**: no posse gate. The host only has to be controlled and in play. A Cheatin' Resolution that says "during a shootout", "in a posse", or "shooter" stays out of Gamblin' (DT2e Cheatin' While Gamblin').
   - **Noon**: follow printed location / nearby / control gates.
4. At least one real legal target exists (never offer an Action that can only reject). A draw-hand Cheatin' Resolution whose own condition fails (Quickdraw: own hand must already be legal) is a no-op and must not be offered. DT2e: if no part of an ability changes the game state, it cannot be used.

### Attach this Goods from hand as a Shootout play (`_24149`)

Bowie Knife: *"You may attach this card to your dude in a posse (paying all costs) as a Shootout play (even to a booted dude, or at a location you don't control)."*

This is **playing the Goods**, not using a Shootout ability on an attached card. `.cursor/rules/actions-in-play.mdc` still bars printed in-play abilities from leaking out of hand. The printed sentence is the exception: only this attach play may be offered from hand.

- `IHasActions` + `Action_NNNNN` with `isShootoutAction() === true`. Do **not** extend `HandAction` — that class requires `owner instanceof Action`.
- `isAvailableToPlayer` does **not** call `parent::` (the parent requires in-play). Gate: owner is this Goods, `OwnerId`, location `Hand-{playerId}`, shootout active, player is leader or mark, stash covers `getEffectiveCost()`, at least one legal host.
- Legal hosts: controlled Dude in **your** posse who does **not** already have that keyword (`if ($game->dudeHasAttachedKeyword($dudeId, 'Weapon')) continue;`). Booted hosts and uncontrolled locations are legal because the parenthetical waives those 4.2 limits. "Paying all costs" still means Ghost Rock, Unique, and the one-Weapon-per-Dude limit.
- Unique: Buy Goods already checks `isUniqueTitleAlreadyInPlay`. This hand play does not inherit that check — add it if the Goods prints Unique. Bowie is non-Unique, so `_24149` skips it.
- Only the shootout leader or mark may play it. Knife enters unbooted; a booted host stays booted (`attachGoodsToDude`).
- Back is legal: costs are not paid until `actSelectNNNNN`. Zombie attaches to the first eligible host.
- Noon 4.2 Buy Goods still uses the normal unbooted + controlled-location rules. The Shootout play is extra, not a replacement.
- Scanner: `getAvailableShootoutActionsForPlayer` walks `getHandGoodsWithActionsForPlayer`. Do **not** add Goods to `getHandCardsWithActionsForPlayer` — that helper is Action-card only, and Noon Actin' would otherwise list the attach.
- After attach, `isAvailableToPlayer` is false (card left hand). Override `getActionsArray` to return `[]` while in play so hover does not show a fake unused "attach" row.
- `getPropertyArray`: `fromHand => true` and `cost` so Shootout Plays buttons can show `(N GR)`.
- GameState `findAction()` looks in **hand** Goods (`getHandGoodsWithActionsForPlayer`), `CHOSEN_ACTION` first. Do not search in-play copies.
- Resolve: pay GR, `attachGoodsToDude(..., false)`, `attachGoods` notify (reuse the Buy Goods client path so the card flies from hand), `raiseCardEnteredPlayEvent` after the notify, `notifyPosseSync()`, `advanceShootoutPlaysAfterPlay()`.
- Do **not** `setUsed`. The card is now in play; there is no once-per-turn ability to refresh.
- JS: panel-only pick of own posse dudes (`#dt-shootout-overlay .dt-shootout-dude`), `applyHandActionContextHighlight(cardId)`, Confirm → `actSelectNNNNN`. Mirror `showShootout24149`.
- Two copies in hand are non-Unique: `CHOSEN_ACTION` must attach the copy that was clicked.

### Joining a posse via Shootout ability (`joinDudeToPosseByAbility`)

When a Good's Shootout ability joins its host Dude to your posse (e.g. **La Quema `_24145`** with optional secondary boot, or **Pinto `_24163`** confirm-only):

- Call `$game->joinDudeToPosseByAbility($host, $playerId)` (`ShootoutTrait`). It moves the dude to `SHOOTOUT_LOCATION` if needed (without booting the dude and preserving `$host->Booted` so already-booted hosts stay booted — booting the Good is the printed cost), applies `applyPrivateShootoutBounty()`, adds them to the posse, emits `posseJoined` + `notifyPosseSync()`, and fires `fireDudeJoinedPosse()` so join-triggered traits (Mahogany, Jacqueline, etc.) still react.
- **No secondary effect (`_24163`)**: gate `isAvailableToPlayer` on `!$game->isDudeInPlayerPosse($host->Id, $playerId)` (never offer when host is already in posse), allow booted hosts, and use a confirm-only state (`actConfirmNNNNN` + `actBack`) with `CHOSEN_ACTION`-first lookup.
- **Reload owner before `setUsed`**: after multiple `runEvents(true)` steps (`EventCardBooted`, `joinDudeToPosseByAbility`, optional target boot), reload `$owner = $game->getCardObjectFromDb($owner->Id)`, add it to `world`, call `setUsed($game, true)` on the fresh action instance, and drain `runEvents(true)` so `Used` and `notif_actionUsed` persist reliably.

### Cheatin' Resolution & Resolution abilities (`_24162`, `_24165`)

When a Good prints `<b>Cheatin' Resolution…</b>` or `<b>Resolution…</b>` (or both, as two separate `CardAction` subclasses in `$this->Actions`):

- **Cheatin' Resolution (`Action_24162Cheatin`)**:
  - Override both `isResolutionAction(): bool` and `isCheatinResolutionAction(): bool` to return `true`.
  - Gate on the cheatin' opponent's hand currently being cheatin' **and** `!$game->hasCheatinResolutionBeenUsedAgainst($opponentId)` (DT2e: max 1 Cheatin' Resolution per cheatin' opponent per hand, never on yourself).
  - Shootout opponent: `$game->getShootoutOpponentId($playerId)`.
  - On resolve, call `$game->markCheatinResolutionUsedAgainst($opponentId)`. Shootout clears this in `stShootoutReveal()`; Gamblin' clears it in `finishGamblinResolution()`.
- **Shooter / Stud / Discard-pile checks (`Action_24162`)**:
  - Shooter check: `$game->getShootoutShooterIdForPlayer($playerId) === $host->Id`.
  - Stud check: `$game->getEffectiveBulletType($host) === 'Stud'` (respects Dave `_24086` all-Draw and Stud overrides).
  - Top of discard pile: `$game->getTopCardInPlayerDiscard($playerId)` (`DeckTrait`), combined with `$hand->faces` (`PokerHand::$faces`, which already holds resolved Joker ranks).
- **Hand rank changes**: call `$game->raiseShootoutHandRank($playerId, $delta)`, emit `shootoutHandRankChanged` (with `card_inject_code`, `hand_rank`, `handRank`, `delta`), and finish with `$game->advanceShootoutResolutionAfterPlay()`.

LeMat's Cheatin' Resolution is shootout-only today. Do **not** copy that availability onto a card whose text never mentions a shootout.

### Draw-hand Cheatin' Resolution in Gamblin' (`_24165`)

DT2e Gamblin': each player "draws a five card hand from their deck (a draw hand)" and they "Reveal your draw hands". A Cheatin' Resolution that talks about a draw hand, and does not require a shootout, is legal during Lowball. Plain `Resolution:` is not: the Dealer-order list says play a Resolution during a Shootout, and Gamblin' only opens a Cheatin' Resolution window.

- **Availability mode** (`Action_24165::getMode`): `shootout` when `SHOOTOUT_ACTIVE` or `SHOOTOUT_LOCATION` is set; `gamblin` when `GAMBLIN_LOWBALL_PENDING` is 1; otherwise unavailable. Evaluate Lowball hands with `evaluateGamblingHand($playerId, true)`.
- **One shared GameState** (`State_cheatinResolution24165`, `4024165`) on both `SHOOTOUT_RESOLUTION` and `GAMBLIN_CHEATIN_RESOLUTION`. Transitions: `back` / `next` for shootout, `back_gamblin` / `next_gamblin` for Gamblin'. Shootout Back uses `actBack()`; Gamblin' Back clears `CHOSEN_ACTION` and takes `back_gamblin` directly, because `actBack` returns to whatever window `states.inc.php` names for the current state. Coachwhip `_24224` is the other shared Cheatin' Resolution state.
- **Finish** with `advanceShootoutResolutionAfterPlay()` or `advanceGamblinCheatinResolutionAfterPlay()` according to mode.
- **Booted host is legal.** The printed Boot cost is on the Good. Do not require `!$host->Booted` unless the text says so.
- Wire `transitionToChosenResolutionAction` and **both** hub transition maps.

### Live Lowball hands while Cheatin' Resolutions are open

Quickdraw cannot swap hands that were already discarded. Whenever **any** Lowball hand is cheatin', `finishGamblinResolution` sets `GAMBLIN_LOWBALL_PENDING` and holds the hands. The Dealer is chosen later in `stGamblinPhaseEnd` → `settlePendingLowball()`. Legal-only Lowball still crowns the Dealer and discards immediately.

Do **not** hold hands only when Quickdraw is available. Future hand-changing Cheatin' Resolutions (`_24214`, `_24184`, `_24144`) need the same live hands, and a reveal trait can change what is available after the check. Because the new Dealer is not set until phase end, the Gamblin' Cheatin' window still starts with the **previous** Dealer (`DEALER` has not moved yet).

A tie broken after that window redraws without reopening Cheatin' Resolutions. In the current 2-player table a Quickdraw swap cannot create a new identical-hand tie.

### Exchange draw hands and "considered legal" (`_24165`)

Call `$game->exchangeDrawHands($playerId, $opponentId, $sourceCardId, $lowball, true)`.

- **Move the cards** between `GamblingHand-{id}` locations. Leave `OwnerId` alone. Every later reader (compare, LeMat faces, reconnect) then sees the new hand.
- **Discard to the owner.** `discardGamblingHand` sends each card to `Discard-{OwnerId}`, and a Joker to that owner's Boot Hill. Collect discard-pile props in a **second** pass after both hands are discarded, because exchanged cards land in the other player's pile.
- **Hand-rank deltas stay with the player.** `SHOOTOUT_HAND_RANK_DELTAS` is keyed by player id. Leave it alone so an earlier raise applies to the new hand. Use the current DT2e rulebook for rules questions; the Reloaded compendium is not the authority here.
- **"Considered legal"** is `DRAW_HANDS_CONSIDERED_LEGAL`, a player-id list. `evaluateGamblingHand` ranks the cards normally, then `applyDrawHandLegalityOverrides` calls `withCheatin(false)`. Rank and faces stay as dealt.
- Apply that flag **after** Studio debug overrides so the printed effect wins. When the exchange marks a hand considered legal, `exchangeDrawHands` also clears `DEBUG_FORCE_CHEATIN_HANDS` for the receiver and the other player. That Studio flag is keyed to the player, so after a swap it would otherwise keep the cheatin' player's new hand cheatin'. Leave sticky `DEBUG_FORCE_LEGAL_HANDS` alone. Clear the force flag in `exchangeDrawHands`, not in `DeckTrait::setDrawHandConsideredLegal` — `DeckTraitHost` has no `ShootoutTrait`.
- **Clear the flag when the hand ends.** `discardGamblingHand` drops that player. Shootout compare, Lowball settle, and redraws all discard through that method. `stShootoutReveal`, `stGamblinResolution`, and `clearShootoutState` also call `clearDrawHandsConsideredLegal()`.
- After a Lowball exchange, call `syncGamblinHandLegality()` so `GAMBLIN_CHEATIN_PLAYERS` and `GAMBLIN_HAND_LEGAL` match the live hands. Coachwhip and Philip read those snapshots.
- A shootout exchange sets `SHOOTOUT_DRAW_HANDS_EXCHANGED`. Reveal traits such as Tommy `_24067` must ignore a later `EventCheatinHand`: the swap is not a new reveal, and a raise that already fired stays.
- Raise `EventDrawHandsExchanged`. The hub sends `drawHandsExchanged` and logs both new hands. The client repaints only the local draw-hand row.
- Lowball's first reveal pass still calls `applyDebugGamblingHandOverrides` only. That is fine while no card marks a hand legal **before** reveal. A future such card must use `applyDrawHandLegalityOverrides` on that first pass too.

### Noon Move via card effect (`_24155`)

When a Good prints `<b>Noon, Boot:</b> Move this dude <i>(without booting)</i>` (e.g. **Mustang `_24155`**):

- **Booted hosts are legal (DT2e p. 21 Example 1 — "Via Card Effect")**: do **not** gate `isAvailableToPlayer` on `!$host->Booted`. Moving via card effect allows moving a dude who is already booted, and does not boot an unbooted dude.
- **Destinations**: walk `$game->getAllPlayLocations()`, skip `$host->Location`, and set `'willBoot' => false` on every entry.
- **Resolve order**:
  1. Pay Boot cost on the Good via `EventCardBooted` (`buildWorld()` + `addCardToWorld($owner)` + `runEvents(true)`).
  2. Reload `$host`, call `$game->moveCard($host->Id, $location, $locationArg, $host)` without touching `$host->Booted`.
  3. Emit `moveDude` (using `$destDeed->getInjectCode()` for deed destinations, or `'i18n' => ['destination']` for Town Square / homes).
  4. Call `$game->refreshDeedControlAfterMove($from, $location)`.
  5. Reload `$owner`, add to `world`, call `setUsed($game, true)` + `runEvents(true)`, then `$game->advanceHighNoonAfterPlay()`.

### Targeting opposing Goods vs opposing Dudes

Classify "opposing" per `.cursor/rules/opposing-keyword.mdc` (in a shootout = opposing posse). A dude, goods, or spell must be present in the shootout to be targeted (DT2e p. 24).

- **Opposing posse Goods** (`_24153`): walk `$game->getOpposingPosseDudeIds($playerId)` → `$game->getCardsAttachedToDude($dudeId)` → keep `$attached instanceof Goods` (**exclude Spells**). Gate the goods' **host dude** with `canOpposingShootoutAbilityAffectDude()`.
- **Opposing posse Dudes** (`_24151`): walk `$game->getOpposingPosseDudeIds($playerId)`, keep `$card instanceof Dude`, and filter each candidate through `$game->canOpposingShootoutAbilityAffectDude($dude, $playerId)` (Hiding in the Shadows `_24226`). Re-run that same list on confirm so a Condition that appeared after the target list was built still rejects.
- **Already-booted targets**: unless card text says "unbooted goods/dude", allow targeting an already-booted card (e.g. Faithful Hound can still choose Discard instead). When the Boot branch resolves against an already-booted target, log `${target_inject_code} is already booted` instead of queueing a duplicate `EventCardBooted`.

### Shootout host +N bullets and Stud (`_24160`)

Winchester: *"Shootout, Boot: Boot this dude to give them +1 bullets and make them a stud."*

- **Two boot costs.** `Shootout, Boot:` boots the Winchester. *"Boot this dude"* boots the host. Rulebook: if you cannot boot a card, you cannot use that boot ability. Gate `!$owner->Booted` **and** `!$host->Booted`. Do not copy Shotgun `_24151`.
- **Confirm-only.** *"This dude"* is the host already in the posse. No target state pick. Mirror Pinto `_24163` / `showShootout24160` (Confirm / Back only).
- **Duration = end of the shootout** (DT2e Shootout Plays: Shootout abilities last until the shootout ends). `addShootoutBulletsToDude($host, +1, $owner->Id)` and `markDudeStudUntilShootoutEnd($host->Id, $owner->Id)`. Do **not** use `TurnBullets` / `NextNoonBullets`.
- **Already Stud is still legal.** +1 bullets still changes the game. A Draw host becomes Stud in shootout math and on the board (`getDudeCurrentBulletType()`).
- **Reload the host after both boots** before `addShootoutBulletsToDude`. `persistDudeBooted` writes Booted; a stale host object writes `Booted = false` back.
- **Events.** Bullet delta → `EventCardBulletsChanged` (via `addShootoutBulletsToDude`). Type edge → `markDudeStudUntilShootoutEnd` raises `EventCardBulletTypeChanged` with `shootoutOnly` true and **drains** it. Already-Stud host: bullets event only. EventHub sends `dudeBulletTypeChanged` so the **board** badge updates. Panel pulse-then-swap stays on `shootoutPanelBulletTypes`. Future Reacts listen in `handleEvent` and can ignore or require `shootoutOnly`. Do **not** write the Stud grant into `ModifiedShooter`. Reuse this helper; do not invent a second Stud-until-end path.
- Pay both boots **before** the +1 / Stud. Then reload `$owner`, `setUsed`, `advanceShootoutPlaysAfterPlay()`.
- Shootout end (`clearShootoutState`) clears `ShootoutBullets` and Stud-until-end and restores board type. Used stays until Nightfall (once per turn, not once per shootout).

### Value vs bullet rating (`_24151`)

Shotgun: *"Ace an opposing dude with value lower than this dude's bullet rating."*

- **Target value** is an opposing card effect. Call `$dude->getValueForCardEffect($game, $playerId)` so Tusk `_24154` +5 counts. Do **not** read raw `$dude->ModifiedValue` or `$dude->Rank`. See `.cursor/rules/dude-value-for-card-effects.mdc`.
- **Host bullet rating** is current `$host->ModifiedBullets` (DT2e grit: "current bullet rating (i.e. number of bullets)"). After attach, this already includes the Good's own `+N`. Do **not** read printed `$host->Bullets` or the Good's printed `Bullets` alone. Reload the host from DB after `refreshDudeAttachmentBonuses`.
- Compare **strictly lower** (`<`). Equal value is illegal. If no opposing posse dude is strictly lower, the Action is a no-op and must stay off Shootout Plays.
- Log the compared numbers on resolve (`value` and `bullet_rating`) so the table sees why the ace was legal.

### Ace an opposing Dude via Shootout ability (`_24151`)

Call `$ended = $game->aceOpposingDudeByAbility($target)`. That helper awards bounty, removes the dude from the posse, discards attachments to their owners, and raises `EventDudeAced`. It returns true when a posse emptied.

Then reload `$owner`, `setUsed($game, true)` + `runEvents(true)`, and `$game->advanceShootoutPlaysAfterPlay($ended)`. Passing `$ended` ends the shootout with no flee window when the last opposing dude is aced. Do **not** call JobTrait `aceDudeFromPlayByEffect` during a shootout — that path skips posse lists.

Pay the printed Boot on the Good **before** the ace (`EventCardBooted`). Booting a non-Melee Weapon also restores Bowie Knife `_24149` through EventHub; do not add Bowie-specific code on the ace card.

### Pulls & Jokers (pre-pull log required)

Follow `.cursor/rules/pull-pre-log.mdc` on **every** pull:

1. Validate target and stash `Game::SHOOTOUT_ABILITY_TARGET_ID` (or Noon equivalent).
2. Pay printed costs first (`EventCardBooted` on the Good → `runEvents(true)` — use `buildWorld()` + `addCardToWorld($owner)`).
3. **Immediately before pulling**, log what the pull is for and the exact target value:
   - **Skill test**: use `$game->startSkillPull($playerId, $host, $skill, $difficulty)`.
   - **Non-skill pull** (e.g. comparing pull to a card's value): emit a `message` notify with card inject codes and target value, then call `$game->startPull($playerId)`.
4. If `$pull instanceof Joker` → transition `'joker'` to `State_shootoutNNNNNJoker` (`50NNNNN`). No Back button after costs/pull are paid.
   - `zombie()` on the Joker state: pick **`1`** when lower pulls succeed (`_24153`), or **`13`** when higher pulls succeed (skill tests).
5. In `resolveAfterPull($game, $pullValue)`:
   - Call `$game->finishPull($playerId, $pull)` (discards normal pulls; aces Jokers to Boot Hill) and clear `Game::PULL_CARD_ID = 0`.
   - Compare carefully (`<` vs `<=` vs `>=` — Faithful Hound is strictly `<`).
   - On failure: log, mark Action **Used** (`setUsed($game, true)` + `runEvents(true)`), clear target global, `advanceShootoutPlaysAfterPlay()`.

### Optional replacement choice ("You may discard [this] to … instead")

- Only enter the choice state (`60NNNNN`) if the preceding condition succeeded — "instead" replaces the success effect, so a failed pull never offers the discard choice.
- **Boot / keep branch**: queue `EventCardBooted` on target (if not already booted), mark Action Used (`setUsed($game, true)` + `runEvents(true)`), advance.
- **Discard-instead branch**:
  1. Capture `$ownerFrom = $owner->Location` and `$targetFrom = $target->Location` **before** discarding.
  2. Queue `EventCardDiscardedFromPlay` for both cards (`buildWorld` + `addCardToWorld` for both) and `runEvents(true)`.
  3. Call `$game->refreshDudeAttachmentBonuses($host, $discardedId)` for each former host Dude (parses `Dude-(\d+)` from `$from`) so lost `Bullets` / `Influence` / `Control` update immediately.
  4. Call `$game->notifyPosseSync()` during shootouts so panel bullet types (e.g. losing a `Stud` weapon) and totals sync immediately.
  5. Do **not** call `setUsed` on a card that was just discarded (`EventCardDiscardedFromPlay` already moved and reset it).

### State IDs

| Step | Constant pattern | Example |
|---|---|---|
| Choose target / confirm | `40` + card code → `4024153` / `4024151` / `4024160` | `SHOOTOUT_24153` / `SHOOTOUT_24151` / `SHOOTOUT_24160` |
| Shared shootout + Gamblin' Cheatin' Resolution | `40` + card code → `4024165` | `CHEATIN_RESOLUTION_24165` |
| Joker value | `50` + card code → `5024153` | `SHOOTOUT_24153_JOKER` |
| Post-pull choice | `60` + card code → `6024153` | `SHOOTOUT_24153_CHOICE` |

Always grep `States.php` for the numeric literal before adding (`.cursor/rules/unique-state-ids.mdc`).

### Do not

- Forget `Game::CHOSEN_ACTION` in `findAction()` — Goods are non-Unique, so two copies in the same posse **or in hand** must resolve the exact copy clicked.
- Put a hand-attach Shootout play on `HandAction` or widen the Action-card hand scanner.
- Mark Used when the Shootout play was attaching the Goods from hand.
- Allow Back after the Good is already booted or the pull is revealed.
- Call raw `pullTopCardFromPlayerDeck()` without logging the pull description + target value immediately before it.
- Highlight board `#card-{id}` seats during a shootout — panel nodes only.
- Treat every Good Cheatin' Resolution as shootout-only. Read the printed text: a draw-hand Cheatin' Resolution with no shootout requirement also belongs on the Gamblin' hub.
- Discard an exchanged draw hand into the current holder's pile. Cards return to their owner.
- Leave `DRAW_HANDS_CONSIDERED_LEGAL` set after the hand is discarded.
- Clear Studio force-cheatin' from `DeckTrait`. Do it in `exchangeDrawHands`.
- Hold Lowball hands only when Quickdraw happens to be available. Hold them whenever any Lowball hand is cheatin'.
- Copy Faithful Hound's pull / Joker / choice states onto a no-pull Shootout ability. Shotgun `_24151` is one `40NNNNN` target state.
- Read raw Dude `ModifiedValue` / `Rank` when the ability compares an opposing dude's value. Use `getValueForCardEffect`.
- Compare against printed `Bullets` when the text says "this dude's bullet rating". Use host `ModifiedBullets`.
- Require an unbooted host when the printed Boot is on the Good **and** the text does not boot the dude. *"Boot this dude"* **does** require an unbooted host (`_24160`).
- Copy Shotgun's "booted host is legal" onto a Good whose text boots the dude.
- Persist a shootout Stud grant into `ModifiedShooter`. Use `markDudeStudUntilShootoutEnd`.
- Use `TurnBullets` for a Shootout +N bullets grant. Use `addShootoutBulletsToDude`.
- Ace a shootout Dude with `aceDudeFromPlayByEffect`. That helper is for Jobs after posses are gone. Use `aceOpposingDudeByAbility` and pass the empty-posse flag into `advanceShootoutPlaysAfterPlay`.
