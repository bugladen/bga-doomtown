> Part of **create-dude**. Open from [SKILL.md](SKILL.md) when adding events, helpers, JS notifs, or tests.

## Posse-join event pipeline

```
ShootoutTrait (setPosseIds)
  → fireDudeJoinedPosse(dudeId, playerId, side, context='shootout')
  → EventFactory::createDudeJoinedPosseEvent
  → World::queueEvent → runEvents(true)
  → Card::handleEvent on in-world cards
```

| Piece | Path |
|---|---|
| Constant | `modules/php/world/Events.php` → `DudeJoinedPosse` |
| Event class | `modules/php/world/events/EventDudeJoinedPosse.php` |
| Factory | `EventFactory::createDudeJoinedPosseEvent` |
| Fire helper | `ShootoutTrait::fireDudeJoinedPosse` |
| Auto-join | `stShootoutBegin` (leader + mark) |
| Voluntary join | `actJoinPosse` (after posse list + `posseJoined` notif) |

**Job posse formation (future):** same helper, `context: 'job'`. Fire for every Dude that enters the leader's or opposing posse (including auto-join). Mahogany ignores `context`; Jacqueline-style text gates on it / `side`.

### Adding a *new* trigger event

1. `Events.php` constant + `world/events/Event*.php` fields.
2. `EventFactory::create…` (+ `EventFactory_Test` case).
3. Fire from **every** rules site that matches the printed trigger (grep for the mutating code).
4. Prefer `runEventHubAfterCards = false` when the card owns the effect; hub-after only when EventHub must mutate board after cards react.
5. Journal WHY the event exists (shared triggers beat one-off branches).

## Deck mill helper

`DeckTrait::discardTopCardsFromPlayerDeck(int $playerId, int $count): array`

Client: `Notifications.js` → `notif_cardDiscardedFromDeck` updates discard chrome; deck size via existing `playerDeckCount`.

## Regression layout

| Path | Role |
|---|---|
| `tests/regression/<expansion>/_NNNNN_Test.php` | Card behavior (join → mill, wrong dude, auto-join, actJoin) |
| `tests/regression/framework/EventFactory_Test.php` | New factory methods |
| `tests/regression/framework/DeckTrait_Draw_Test.php` | Mill / reshuffle helpers |
| `tests/regression/framework/Card_Base_Test.php` | Keyword rating / `inPlayValue` when changing Dude/Card |

Harness: `FrameworkActionsGame` + `world->addCardToWorld` for event delivery; seed deck with `createCardInLocation` into `Deck-{id}`.

Run:

```
php tests/run.php tests/regression/dt2/_NNNNN_Test.php
php tests/run.php
```

## Pattern B wiring

When a Dude gains Noon Actions, follow [`../create-outfit/wiring.md`](../create-outfit/wiring.md) (states, Actin hub, `.dt2` JS). Shootout Hex/Miracle/Spirit casts live on **Spells** — see [`../create-spell/wiring.md`](../create-spell/wiring.md).

### Resolution Actions (first: `_24085`)

| Piece | Where |
|---|---|
| `CardAction::isResolutionAction()` | Return true; Noon Actin scanner skips these |
| Hub | `shootoutResolution` — `actShootoutResolutionChosen` + `actions` args |
| Transition | `states.inc.php` key `"NNNNN"` → `States::SHOOTOUT_RESOLUTION_NNNNN` |
| Dispatch | `FrameworkActionsTrait::transitionToChosenResolutionAction` |
| Advance | `advanceShootoutResolutionAfterPlay` (clears pass streak) |
| Hand rank | `raiseShootoutHandRank` + `evaluateGamblingHandWithMods` in compare |

### Shootout Plays Actions (first spell: `_24181`)

| Piece | Where |
|---|---|
| `CardAction::isShootoutAction()` | Return true; Noon + Resolution scanners skip |
| Hub | `shootoutPlays` — `actShootoutPlayChosen` + `actions` args |
| Dispatch | `transitionToChosenShootoutAction` |
| Advance | `advanceShootoutPlaysAfterPlay` (empty posse → end, no flee) |
| Full cast / skill test | [`../create-spell/`](../create-spell/SKILL.md) |
| Dude pick UI | Overlay posse only — `.cursor/rules/shootout-panel-select.mdc`; mirror `applyShootout24181Highlights` |

## i18n / log

- Ability announce + mill lines: `clienttranslate` + `getInjectCode()` for the Dude / milled cards.
- Do not put `*_inject_code` in `'i18n' => […]`.
- Exception messages that reach players: wrap in `clienttranslate`.
