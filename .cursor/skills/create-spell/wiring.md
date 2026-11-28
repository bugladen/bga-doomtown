> Part of **create-spell**. Open from [SKILL.md](SKILL.md) when adding hub transitions, helpers, JS, FakeGame, or tests.

## Shootout Action hub

```
shootoutPlays (args.actions)
  → actShootoutPlayChosen(actionId)
  → transitionToChosenShootoutAction (instanceof Action_NNNNN)
  → State_shootoutNNNNN …
  → advanceShootoutPlaysAfterPlay (pass streak clear / next / end)
```

| Piece | Where |
|---|---|
| Flag | `CardAction::isShootoutAction()` — Noon + Resolution scanners skip |
| Scanner | `getAvailableShootoutActionsForPlayer` |
| Attachments | `getInPlayCardsWithActionsForPlayer` also walks `Dude-{id}` for controlled dudes |
| Args | `argShootoutPlays` → `actions` |
| States | `states.inc.php` `SHOOTOUT_PLAYS` possibleaction + `"NNNNN"` transition |
| Advance | `advanceShootoutPlaysAfterPlay($endedByAbility)` |
| JS hub | `refreshShootoutPlaysButtons` — action buttons + Pass (mirror Resolution) |

### Globals

| Constant | Role |
|---|---|
| `Game::CHOSEN_ACTION` | Selected Action id |
| `Game::SHOOTOUT_ABILITY_TARGET_ID` | Target Dude during cast |
| `Game::PULL_CARD_ID` | Revealed pull awaiting `finishPull` |

**Critical:** mirror every new `Game::` constant on [`tests/harness/FakeGame.php`](../../../tests/harness/FakeGame.php) — bootstrap loads FakeGame instead of `modules/php/Game.php`.

## Host + opposing posse helpers

| Helper | Role |
|---|---|
| Location `Dude-{id}` | Host lookup via `preg_match` / `getHostDude` |
| `isDudeInPlayerPosse` | Host must be fighting |
| `getOpposingPosseDudeIds` | Legal opposing targets |
| `getSpellsAttachedToDude` | Attach inventory |

## Notifs / client

| Notify | Client |
|---|---|
| `cardPulled` | `notif_cardPulled` (reveal; card still on deck until finish) |
| `cardDiscardedFromDeck` | Existing mill/discard chrome |
| `cardAced` | Joker after pull; aced dudes |
| `cardBooted` / `moveDude` | Costs + send home |
| `attachSpell` | Learn a Spell (framework) |
| `shootoutPanelBulletTypes` | Panel Stud/Draw reminders only (e.g. Dave after Hex React) — see create-dude wiring |

## JS file map (dt2)

| Concern | File |
|---|---|
| Enter / clear / panel highlights | `OnEnteringState.dt2.js` |
| Leave cleanup | `OnLeavingState.dt2.js` |
| Button refresh only | `OnUpdateActionButtons.dt2.js` |
| `performAction` | `PlayerActions.js` |
| Hub Pass + action list | `Setup.js` `refreshShootoutPlaysButtons` |

Opposing-dude pick: `applyShootout24181Highlights` pattern — overlay posse only.

## Regression layout

| Path | Role |
|---|---|
| `tests/regression/<expansion>/_NNNNN_Test.php` | Availability, hub transition, success/fail/ace, joker, scanner finds attachment, state id uniqueness, `__wakeup` if present |
| `tests/regression/framework/LearnSpell_Test.php` | Attach path (school mapping) — do not duplicate unless changing 4.4 |
| `tests/regression/framework/States_Integrity_Test.php` | Unique machinestate / GameState ids |

Harness tips:

- Attach with `createCardInLocation('NNNNN', $game->getDudeAttachmentLocationName($host->Id), …)`.
- Seed pull: last card in `Deck-{id}` is top (`getCardOnTop`).
- Keep a spare opposing posse Dude when asserting `next` instead of `end`.
- Pick targets whose grit allows the intended margin (Huckster 1 + pull 13 max total 14).

```
php tests/run.php tests/regression/dt2/_NNNNN_Test.php
php tests/run.php
```

## Noon Hex (when first lands)

Reuse create-outfit Actin' wiring (`transitionToChosenNoonAction`, `HIGH_NOON_NNNNN`) + [casting.md](casting.md) costs. Still `IHasActions` on the Spell under `Dude-{id}` — scanner already includes attachments.
