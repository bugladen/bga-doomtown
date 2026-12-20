> Part of **create-good**. Open from [SKILL.md](SKILL.md) when Text has player-choice Shootout / Noon / React abilities on a Goods card.

## Pattern B — Player-choice Actions on a Good

Canonical Shootout Goods Action: **Faithful Hound `_24153`** (`Action_24153` + `State_shootout24153` + `State_shootout24153Joker` + `State_shootout24153Choice`).

### Classify the timing word

| Printed timing | Hub |
|---|---|
| `<b>Shootout, Boot:</b>` / `<b>Shootout:</b>` | Shootout plays — `isShootoutAction() === true`; choose via `actShootoutPlayChosen` |
| `<b>Noon, Boot:</b>` / `<b>Noon:</b>` | High Noon Actin' — default `CardAction` (not shootout/resolution); mirror create-deed / create-outfit |
| `<b>Resolution…</b>` | Shootout Resolution — `isResolutionAction() === true`; mirror Baker (`_24085`) |
| `<b>React…</b>` | **Not** an Action — own `React_NNNNN` (`IHasReacts` + `ReactTrait`) |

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

Always call `parent::isAvailableToPlayer($playerId, $game)` first (checks controller, `!$this->Used`, and `$owner->isInPlay()` — `.cursor/rules/actions-in-play.mdc`):

1. `$owner instanceof _NNNNN` and (`!$owner->Booted` when `Boot` is a printed cost).
2. Host Dude from `Location` `Dude-{id}` (`getHostDude`), controlled by `$playerId`.
3. Timing/location gate:
   - **Shootout**: `$game->isDudeInPlayerPosse($host->Id, $playerId)` (rulebook: attachment's host Dude must be in your posse).
   - **Noon**: follow printed location / nearby / control gates.
4. At least one real legal target exists (never offer an Action that can only reject).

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

- Forget `Game::CHOSEN_ACTION` in `findAction()` — Goods are non-Unique, so two copies in the same posse must resolve the exact copy clicked.
- Allow Back after the Good is already booted or the pull is revealed.
- Call raw `pullTopCardFromPlayerDeck()` without logging the pull description + target value immediately before it.
- Highlight board `#card-{id}` seats during a shootout — panel nodes only.
