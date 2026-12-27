> Part of **create-good**. Open from [SKILL.md](SKILL.md) when Text has player-choice Shootout / Noon / React abilities on a Goods card.

## Pattern B — Player-choice Actions on a Good

Canonical Shootout Goods Action: **Faithful Hound `_24153`** (`Action_24153` + `State_shootout24153` + `State_shootout24153Joker` + `State_shootout24153Choice`).

### Classify the timing word

| Printed timing | Hub |
|---|---|
| `<b>Shootout, Boot:</b>` / `<b>Shootout:</b>` | Shootout plays — `isShootoutAction() === true`; choose via `actShootoutPlayChosen` |
| *"You may attach this card … as a Shootout play"* | Shootout plays — play the **Goods from hand**. Not an in-play ability. Canonical: `_24149` |
| `<b>Noon, Boot:</b>` / `<b>Noon:</b>` | High Noon Actin' — default `CardAction` (not shootout/resolution); mirror create-deed / create-outfit |
| `<b>Resolution…</b>` | Shootout Resolution — `isResolutionAction() === true`; mirror Baker (`_24085`) or LeMat (`_24162`) |
| `<b>Cheatin' Resolution…</b>` | Shootout Resolution — `isResolutionAction() === true` **and** `isCheatinResolutionAction() === true`; max 1 per cheatin' opponent per round (`_24162`) |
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

1. `$owner instanceof _NNNNN` and (`!$owner->Booted` when `Boot` is a printed cost).
2. Host Dude from `Location` `Dude-{id}` (`getHostDude`), controlled by `$playerId`.
3. Timing/location gate:
   - **Shootout (standard)**: `$game->isDudeInPlayerPosse($host->Id, $playerId)` (rulebook: attachment's host Dude must be in your posse).
   - **Shootout (joins posse, DT2e p. 24 — canonical `_24145`)**: if the ability moves/joins the host Dude into your posse, allow use from **anywhere in play** when the host is not yet in your posse. If the host is **already** in your posse, require at least one legal target for any secondary effect (e.g. an unbooted opposing posse dude) so it never offers a no-op.
   - **Noon**: follow printed location / nearby / control gates.
4. At least one real legal target exists (never offer an Action that can only reject).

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

### Cheatin' Resolution & Resolution abilities (`_24162`)

When a Good prints `<b>Cheatin' Resolution…</b>` or `<b>Resolution…</b>` (or both, as two separate `CardAction` subclasses in `$this->Actions`):

- **Cheatin' Resolution (`Action_24162Cheatin`)**:
  - Override both `isResolutionAction(): bool` and `isCheatinResolutionAction(): bool` to return `true`.
  - Gate on `$opponentId = $game->getShootoutOpponentId($playerId)` having `$oppHand->isCheatin()` **and** `!$game->hasCheatinResolutionBeenUsedAgainst($opponentId)` (DT2e: max 1 Cheatin' Resolution per cheatin' opponent per round, never on yourself).
  - On resolve, call `$game->markCheatinResolutionUsedAgainst($opponentId)` (cleared automatically in `stShootoutReveal()`).
- **Shooter / Stud / Discard-pile checks (`Action_24162`)**:
  - Shooter check: `$game->getShootoutShooterIdForPlayer($playerId) === $host->Id`.
  - Stud check: `$game->getEffectiveBulletType($host) === 'Stud'` (respects Dave `_24086` all-Draw and Stud overrides).
  - Top of discard pile: `$game->getTopCardInPlayerDiscard($playerId)` (`DeckTrait`), combined with `$hand->faces` (`PokerHand::$faces`, which already holds resolved Joker ranks).
- **Hand rank changes**: call `$game->raiseShootoutHandRank($playerId, $delta)`, emit `shootoutHandRankChanged` (with `card_inject_code`, `hand_rank`, `handRank`, `delta`), and finish with `$game->advanceShootoutResolutionAfterPlay()`.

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

Classify "opposing" per `.cursor/rules/opposing-keyword.mdc` (in a shootout = opposing posse).

- **Opposing posse Goods** (`_24153`): walk `$game->getOpposingPosseDudeIds($playerId)` → `$game->getCardsAttachedToDude($dudeId)` → keep `$attached instanceof Goods` (**exclude Spells**).
- **Already-booted targets**: unless card text says "unbooted goods/dude", allow targeting an already-booted card (e.g. Faithful Hound can still choose Discard instead). When the Boot branch resolves against an already-booted target, log `${target_inject_code} is already booted` instead of queueing a duplicate `EventCardBooted`.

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
| Choose target / confirm | `40` + card code → `4024153` | `SHOOTOUT_24153` |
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
