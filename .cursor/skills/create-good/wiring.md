> Part of **create-good**. Open from [SKILL.md](SKILL.md) when wiring hubs, `CHOSEN_ACTION`, shootout panel JS, Gamblin' Cheatin' Resolutions, FakeGame, or regression tests.

## Shootout Action hub

```
shootoutPlays (args.actions)
  → actShootoutPlayChosen(actionId)    // sets Game::CHOSEN_ACTION
  → transitionToChosenShootoutAction   // instanceof Action_NNNNN → nextState('NNNNN')
  → State_shootoutNNNNN (+ optional Joker 50NNNNN / Choice 60NNNNN)
  → advanceShootoutPlaysAfterPlay      // pass streak clear / next / end; pass true when the ability emptied a posse
```

| Piece | Where |
|---|---|
| Flag | `CardAction::isShootoutAction()` — Noon + Resolution scanners skip |
| Scanner | `FrameworkActionsTrait::getAvailableShootoutActionsForPlayer` |
| Attachments | `FrameworkActionsTrait::getInPlayCardsWithActionsForPlayer` already walks `Dude-{id}` for controlled Dudes |
| Hand Goods attach plays | `FrameworkActionsTrait::getHandGoodsWithActionsForPlayer` — only Goods with `IHasActions`; Noon scanners must keep ignoring them (`isShootoutAction`) |
| Transition map | `FrameworkActionsTrait::transitionToChosenShootoutAction` (`instanceof Action_NNNNN`) |
| States | `states.inc.php` `SHOOTOUT_PLAYS` `"NNNNN" => States::SHOOTOUT_NNNNN` |
| Advance | `ShootoutTrait::advanceShootoutPlaysAfterPlay($endedByAbility)` |

### Multi-copy lookup (`CHOSEN_ACTION`)

Goods are non-Unique by default, so a player can have two copies in the same posse (e.g. two Faithful Hounds). Always check `Game::CHOSEN_ACTION` first in every GameState `findAction()`:

```php
$chosenId = (string) $this->game->globals->get(Game::CHOSEN_ACTION, '');
if ($chosenId !== '') {
    foreach ($this->game->getInPlayCardsWithActionsForPlayer($playerId) as $card) {
        foreach ($card->getActions() as $action) {
            if ($action instanceof Action_NNNNN && $action->Id === $chosenId) {
                return $action;
            }
        }
    }
}
```

Hand-attach Shootout plays (`_24149`) search `getHandGoodsWithActionsForPlayer` instead of the in-play walker:

```php
if ($chosenId !== '') {
    foreach ($this->game->getHandGoodsWithActionsForPlayer($playerId) as $card) {
        foreach ($card->getActions() as $action) {
            if ($action instanceof Action_NNNNN && $action->Id === $chosenId) {
                return $action;
            }
        }
    }
}
```

## Resolution & Gamblin' Cheatin' hubs

```
shootoutResolution (args.actions)
  → actShootoutResolutionChosen(actionId)   // sets Game::CHOSEN_ACTION
  → transitionToChosenResolutionAction      // instanceof Action_NNNNN → nextState('NNNNN')
  → State_shootoutResolutionNNNNN           // or a shared State_cheatinResolutionNNNNN
  → advanceShootoutResolutionAfterPlay      // pass streak clear / next / compare
```

```
gamblinCheatinResolution (args.actions)
  → actGamblinCheatinResolutionChosen(actionId)
  → transitionToChosenResolutionAction($action, 'gamblin')
  → shared State_cheatinResolutionNNNNN
  → advanceGamblinCheatinResolutionAfterPlay
```

| Piece | Where |
|---|---|
| Resolution flag | `CardAction::isResolutionAction()` — Noon and Shootout Plays scanners skip |
| Cheatin' flag | `CardAction::isCheatinResolutionAction()` — Gamblin' scanner lists only these |
| Shootout scanner | `getAvailableResolutionActionsForPlayer` (in-play cards with Actions, plus hand `HandAction`s) |
| Gamblin' scanner | `getAvailableGamblinCheatinResolutionActionsForPlayer` |
| Transition map | `FrameworkActionsTrait::transitionToChosenResolutionAction` |
| Shootout hub | `states.inc.php` `SHOOTOUT_RESOLUTION` `"NNNNN" => States::…` |
| Gamblin' hub | `states.inc.php` `GAMBLIN_CHEATIN_RESOLUTION` `"NNNNN" => States::…` |
| Entry gates | Shootout Resolution enters through `SHOOTOUT_RESOLUTION_CHECK`. Gamblin' enters through `GAMBLIN_CHEATIN_RESOLUTION_NEXT`. See `.cursor/rules/shootout-state-entry.mdc` |

A Cheatin' Resolution that also works in Lowball needs **both** hub entries and a shared state whose `back` / `next` depend on mode (`_24165`, `_24224`). `findAction()` must search the shootout Resolution list or the Gamblin' list according to that mode, and still honor `CHOSEN_ACTION` first.

### Globals & FakeGame

| Constant | Role |
|---|---|
| `Game::CHOSEN_ACTION` | Selected Action id |
| `Game::SHOOTOUT_ABILITY_TARGET_ID` | Target Dude or Goods id during shootout ability |
| `Game::SHOOTOUT_CHEATIN_RESOLUTION_USED_AGAINST` | JSON int list of opponent IDs who already had a Cheatin' Resolution used against them this hand (cleared in `stShootoutReveal` and `finishGamblinResolution`) |
| `Game::GAMBLIN_LOWBALL_PENDING` | 1 while Lowball hands stay out for Cheatin' Resolutions; winner is chosen in `stGamblinPhaseEnd` |
| `Game::GAMBLIN_CHEATIN_PLAYERS` | JSON int list of players whose Lowball hand is currently cheatin' |
| `Game::GAMBLIN_HAND_LEGAL` | JSON int list of players whose Lowball hand is legal |
| `Game::DRAW_HANDS_CONSIDERED_LEGAL` | JSON int list of players whose current draw hand is legal by a card effect |
| `Game::SHOOTOUT_DRAW_HANDS_EXCHANGED` | 1 after a shootout draw-hand swap this round; reveal traits must not treat the swap as a new cheatin' reveal |
| `Game::PULL_CARD_ID` | Revealed pull awaiting `finishPull` |

**Critical:** mirror any new `Game::` constant on [`tests/harness/FakeGame.php`](../../../tests/harness/FakeGame.php) — bootstrap loads `FakeGame` instead of `modules/php/Game.php`.

Shootout tests that seed posse globals must `json_encode` the id list. `ShootoutTrait::getPosseIds()` `json_decode`s a string; a raw PHP array never becomes posse membership, so Bowie shutoff / attach hosts silently fail.

## World RAM for attachments

`World::buildWorld()` loads Goods/Spells under each in-play Dude's `Dude-{id}` stack. `eventCheck` and NightfallRefresh walk that RAM set, so an attached immunity (`_24179`) or attached Action must be present on a **fresh** BGA request. `addCardToWorld` during attach does not survive into the next click.

A test that attaches the hat and immediately resolves Mayor's Office can pass from leftover RAM even when `buildWorld` would have missed the hat. Always add a case that replaces `$game->world` with a new `World` (or otherwise rebuilds from DB) before the veto.

## Host + attachment helpers

| Helper | Where | Role |
|---|---|---|
| `getDudeAttachmentLocationName($dudeId)` | `LocationTrait` | Returns `Dude-{id}` |
| `getCardsAttachedToDude($dudeId)` | `LocationTrait` | All Goods + Spells under `Dude-{id}` (filter `instanceof Goods` when excluding Spells) |
| `getGoodsAttachedToDude($dudeId)` | `LocationTrait` | Goods only under `Dude-{id}` |
| `refreshDudeAttachmentBonuses($dude, $sourceId)` | `LocationTrait` | Rebuilds `ModifiedBullets`/`ModifiedInfluence`/`ModifiedControl` (floored ≥ 0) from **effective** goods bullets and `ModifiedValue` (`AppliedAttachmentValueBonus` from `getHostValueBonus()`), draining `EventCardValueChanged` immediately |
| `dudeHasAttachedKeyword($dudeId, $keyword)` | `LocationTrait` | One Weapon / Horse / Attire check for card-effect attach (`_24149`) |
| `refreshConditionalGoodsAttachmentBonuses($sourceId)` | `LocationTrait` | Re-folds dudes whose Goods override `hasConditionalAttachmentStats()` (Bowie Knife shutoff). Called from shootout begin, posse sync, Goods boot/unboot, goods/dude leave play, attach, shootout end |
| `eventCheckAbilityInfluenceReduction($dude, $sourceId, $amount)` | `LocationTrait` | Raises `EventCardInfluenceReducing` through `World::eventCheck` so Fancy New Hat `_24179` can veto. Call before boot/mutate. Do not `queueEvent` the Reducing event |
| `joinDudeToPosseByAbility($dude, $playerId)` | `ShootoutTrait` (`public`) | Moves host to `SHOOTOUT_LOCATION` without booting them, applies private shootout bounty, joins posse, notifies `posseJoined` + `notifyPosseSync()`, and fires `fireDudeJoinedPosse()` |
| `aceOpposingDudeByAbility($dude)` | `ShootoutTrait` (`public`) | Shootout ability ace: bounty, leave posse, discard attachments to owners, `EventDudeAced`. Returns true if a posse emptied — pass that into `advanceShootoutPlaysAfterPlay($ended)` (`_24151`) |
| `getShootoutOpponentId($playerId)` / `getShootoutShooterIdForPlayer($playerId)` | `ShootoutTrait` (`public`) | Opposing shootout player ID / chosen shooter Dude ID for a shootout participant |
| `hasCheatinResolutionBeenUsedAgainst($playerId)` / `markCheatinResolutionUsedAgainst($playerId)` | `ShootoutTrait` (`public`) | Enforces DT2e's 1-Cheatin'-Resolution-per-cheatin'-opponent-per-hand rule |
| `evaluateGamblingHand($playerId, $lowball)` | `ShootoutTrait` (`public`) | Ranks the live draw hand, then applies Studio overrides and `DRAW_HANDS_CONSIDERED_LEGAL` |
| `exchangeDrawHands(...)` | `ShootoutTrait` (`public`) | Swaps `GamblingHand-{id}` cards, moves considered-legal flags with the cards, clears Studio force-cheatin' when a hand becomes considered legal, syncs Lowball snapshots, and raises `EventDrawHandsExchanged` |
| `syncGamblinHandLegality()` | `ShootoutTrait` (`public`) | Rewrites `GAMBLIN_CHEATIN_PLAYERS` / `GAMBLIN_HAND_LEGAL` from the live Lowball hands |
| `isDrawHandConsideredLegal` / `setDrawHandConsideredLegal` / `clearDrawHandsConsideredLegal` | `DeckTrait` (`public`) | Per-player "considered legal" for the current draw hand. Cleared by `discardGamblingHand` |
| `shootoutDrawHandsWereExchanged()` | `ShootoutTrait` (`public`) | Reveal traits skip a post-swap `EventCheatinHand` |
| `getTopCardInPlayerDiscard($playerId)` | `DeckTrait` (`public`) | Returns top `Card` of `Discard-{id}`, or `null` if empty |
| `notifyPosseSync()` | `ShootoutTrait` (`public`) | Syncs shootout panel posse props & effective Stud/Draw bullet types |
| `addShootoutBulletsToDude` / `markDudeStudUntilShootoutEnd` | `LocationTrait` / `ShootoutTrait` | Shootout-duration +N bullets and Stud (`_24160`). Stud helper raises `EventCardBulletTypeChanged` (`shootoutOnly` true) on a real type edge |
| `getDudeCurrentBulletType($dude)` | `ShootoutTrait` | Board/hover shooter: posse all-Draw, else Stud-until-end, else attachment type |

`discardGamblingHand` discards to each card's **owner** and clears that player's considered-legal flag. After both players discard, collect discard props in a second pass.

## Notifs / client (already wired for Goods)

| Notify | Client behavior |
|---|---|
| `cardBooted` / `cardUnbooted` | `syncShootoutPanelBooted` toggles `.dt-booted` on `#dt-shootout-attach-{id}` and board `#card-{id}` |
| `cardDiscardedFromPlay` | `syncShootoutPanelAttachmentRemoved` destroys Tippy and removes `#dt-shootout-attach-{id}` without breaking panel handlers; EventHub also calls `refreshAllDeedAbilityProduction` |
| `cardPulled` / `cardDiscardedFromDeck` / `cardAced` | Standard pull reveal + discard / Joker Boot Hill ace |
| `posseFormed` (`notifyPosseSync`) | Refreshes panel dude props & Stud/Draw badges |
| `dudeBulletTypeChanged` | EventHub on `EventCardBulletTypeChanged`: board badge + hover follow `args.dude.shooter`. Panel pulse-then-swap stays on `shootoutPanelBulletTypes` |
| `shootoutPanelBulletTypes` | Panel-only Stud/Draw pulse-then-swap (`all_draw_round` + `bullet_types`) |
| `drawHandsExchanged` | `notif_drawHandsExchanged` repaints the local draw-hand row from `args.hands`; Lowball also updates `gamedatas.lowballReveals`. Queue duration is dynamic (`null`) |

## JS file map (dt2)

| Concern | File |
|---|---|
| Enter / clear / panel highlights | `modules/js/OnEnteringState.dt2.js` |
| Leave cleanup | `modules/js/OnLeavingState.dt2.js` |
| Button refresh only (`renderJokerPullValueButtons` for Jokers) | `modules/js/OnUpdateActionButtons.dt2.js` |
| `performAction` | `modules/js/PlayerActions.js` |

### Shootout panel Goods selection (auto-splay pattern)

Per `.cursor/rules/shootout-panel-select.mdc`, never highlight board `#card-{id}` nodes during a shootout:

- Query `#dt-shootout-overlay #dt-shootout-attach-${id}` only.
- **Auto-splay** each selectable attachment's parent `.dt-goods-stack` (`stack.classList.add('dt-goods-stack-splayed')` + `this.refreshGoodsStackMetrics(stack)`) so tucked opposing Goods immediately fan out and are one-click selectable.
- Reuse `.dt-actin-selectable` / `.dt-actin-selected` (`.dt-shootout-attach` already has `.dt-card` + `.dt-card-face`, so existing cyan/yellow selection CSS works automatically, and `clearActinDudeUi()` cleans up classes and `_dtActinClick` listeners).
- Mirror `showShootout24153` / `applyShootout24153Highlights` / `clearShootout24153`.

### Shootout panel Dude selection (attach-from-hand)

When the Shootout play attaches a hand Goods to a dude already in a posse (`_24149`):

- Highlight `#dt-shootout-overlay .dt-shootout-dude[data-card-id="…"]` only — board seats stay inert.
- Reuse `.dt-actin-selectable` / `.dt-actin-selected` and `clearActinDudeUi()`.
- `applyHandActionContextHighlight(cardId)` so the hand card stays locked-in while picking.
- Confirm calls `actSelectNNNNN` with `dude_id`. Mirror `showShootout24149`.

### Shootout panel Dude selection (opposing posse)

When an in-play Shootout ability targets a Dude already in a posse (`_24151`, Soul Blast `_24181`):

- Highlight `#dt-shootout-overlay .dt-shootout-dude[data-card-id="…"]` for `args.opposingDudeIds` only — board seats stay inert.
- Reuse `.dt-actin-selectable` / `.dt-actin-selected`, `clearActinDudeUi()`, and `applyShootout24181Highlights()`.
- Confirm calls `actConfirmNNNNN` with `dude_id`. Mirror `showShootout24151`. Do **not** auto-splay goods stacks for a dude pick.

### Confirm-only Shootout host buff (`_24160`)

No board or panel target. *"This dude"* is the host. `showShootout24160` shows the shootout panel, then Confirm / Back. Mirror Pinto `_24163` / Rattler `_24094`; do not highlight dudes.

### Confirm-only Cheatin' Resolution (`_24165`)

No board or panel target. `showCheatinResolution24165` shows the shootout panel only when `args.mode === 'shootout'`, then Confirm / Back. Gamblin' mode leaves the Lowball row visible so the player can see the hands being exchanged. Mirror that enter / leave / button refresh; do not highlight dudes.

## Noon Goods Actions

For `<b>Noon…</b>` abilities on attached Goods, reuse Actin' wiring (`transitionToChosenNoonAction`, `HIGH_NOON_NNNNN`, `states.inc.php` `HIGH_NOON` + `HIGH_NOON_ACTIN_CHOOSE_ACTION` transitions). `getInPlayCardsWithActionsForPlayer` already includes `Dude-{id}` attachments, and `State_highNoonNNNNN::findAction()` should still check `Game::CHOSEN_ACTION` first so two non-Unique copies on different dudes resolve the exact copy clicked (canonical: `_24155`).

### Noon destination-picker JS reuse (`_24155`)

When a Noon Goods Action picks a destination to move its host Dude:

- Reuse `clearMoveDudeUi()`, `applyMoveDudeContextHighlight()` (yellow outline on `dudeId`), `.dt-move-selectable` / `.dt-move-selected`, `[data-move-location]`, `getPlayLocationElement()`, and `getPlayLocationHighlightElement()` in `OnEnteringState.dt2.js`.
- Write a dedicated `applyHighNoonNNNNNDestinationHighlights()` that calls your own `refreshHighNoonNNNNNButtons()` on click — do **not** call `Setup.js`'s `applyMoveDestinationHighlights()`, which is coupled to `refreshHighNoonMoveSelectDestinationButtons()`.

## Regression layout

| Path | Role |
|---|---|
| `tests/regression/<expansion>/_NNNNN_Test.php` | Metadata/keywords, availability gates (incl. in-play/hand, Spells excluded, out-of-posse excluded), happy & fail paths, Joker + Boot Hill ace, pre-pull log order before `cardPulled`, Nightfall refresh, multi-copy `CHOSEN_ACTION`, stat refresh on discard. Conditional Goods: shutoff on, restore when the opposing gun boots (`EventCardBooted`). Hand-attach: booted host legal, Weapon limit, Noon Actin' does not list it, two hand copies honor `CHOSEN_ACTION`. Immunity (`_24179`): opposing ability −1 rejected before boot; own −1 and opposing +1 still apply; Hustings trait still applies; hat is not retroactive; Nightfall still expires a temporary +1; hand copy does not veto; **fresh World** rebuild still rejects opposing −1. Draw-hand Cheatin' Resolution (`_24165`): own cheatin' hand unavailable; host outside the posse unavailable in a shootout and available in Gamblin'; exchange swaps ids; new hand is legal; rank bonus stays with the player; discarded cards and Jokers return to their owner; considered-legal clears after compare; Studio force-cheatin' clears on both players; Gamblin' exchange changes the Lowball winner; shared state Back returns to the matching hub; `CHOSEN_ACTION` boots the clicked copy. Shotgun (`_24151`): booted host still available; equal value is not listed; Tusk `_24154` +5 pushes a target out of range; Hiding in the Shadows excludes the dude; confirm aces to Boot Hill and discards attachments to the owner; last opposing dude ends the shootout (`end`); Nightfall clears Used (do not require `EventNightfallRefresh` to unboot the Good). Winchester (`_24160`): booted host unavailable; already-Stud host still available; confirm boots the Winchester **and** the host, `ShootoutBullets +1`, Stud-until-end, board `shooter` Stud, `EventCardBulletTypeChanged` `shootoutOnly`, `dudeBulletTypeChanged`; already-Stud host raises no type event; shootout end clears bonus and Stud but Used stays until Nightfall; `CHOSEN_ACTION` boots the clicked copy and its host. Noon Actin' assertion: the Shootout Action is absent — do not require the whole Noon list to be empty if the host has a Noon ability. |
| `tests/regression/framework/States_Integrity_Test.php` | Unique machinestate / GameState IDs & valid transitions |

```
php tests/run.php tests/regression/dt2/_NNNNN_Test.php tests/regression/framework/States_Integrity_Test.php
php tests/run.php
```
