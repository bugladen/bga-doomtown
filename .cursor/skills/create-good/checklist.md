> Part of **create-good**. Run before marking a Good card done.

## When you finish

1. **Text clauses** — each printed clause maps to exactly one pattern (constructor stats / Keywords / Pattern A / Pattern B).
2. **Art check** — Title, Cost, Suit/Rank, Bullets/Influence/Control/Shooter, Keywords, Text match the card JPG (`misc/Assets/jpg/image_store/NNNNN.jpg`); `Code` / `Number` / `Image` match `_NNNNN`.
3. **`resetCard()`** called after printed fields (and after `$this->Actions` / `$this->Reacts`).
4. **Keywords** — `Weapon` / `Horse` / `Attire` / `Sidekick` / `Gadget N` / `Mystical` / `Improvement` / `Unique` exact and wrapped in `clienttranslate(...)`.
5. **i18n & log badges** — Title, Text, Flavor, Keywords, notify logs, and `UserException` messages use `clienttranslate(...)`; JS strings use `_()`. Log card names use `$card->getInjectCode()` / `*_inject_code` (not Titles; not in `i18n`).
6. **In-play gate** — every in-play `CardAction` / `CardReact` calls `parent::isAvailableToPlayer($playerId, $game)` so copies in hand never appear in Actin' or Shootout Plays (`.cursor/rules/actions-in-play.mdc`). Exception: a printed attach-from-hand Shootout play (`_24149`) gates on `Hand-{id}` and stays unavailable once attached.
7. **Reacts** (if printed) — own `reacts/React_NNNNN.php` via `IHasReacts`; never methods on the Goods class or as `Action_NNNNN`. Any-phase: shared `playerReaction` hub ([create-deed pattern-react](../create-deed/pattern-react.md)). `getReactDescription` calls `parent::getReactDescription` (in play `{Title} > React: `; play hand `Play Hand > {Title} > React: `) then appends the `${you} may …:` prompt. Client paints with `bga.statusBar.setTitle`, not 7s `updatePageTitle()`.
8. **Costs & Used** — pay Boot cost via `EventCardBooted` before pull/effect; mark Used via `setUsed($game, true)` + `runEvents(true)` on success and fail (unless the Good left play) (`.cursor/rules/ability-used.mdc`). If earlier `runEvents(true)` calls ran during resolve, reload `$owner` from DB and add it to `world` before calling `setUsed` on the fresh action. Attach-from-hand Shootout plays pay Ghost Rock (`getEffectiveCost`) and do **not** mark Used.
9. **Pre-pull log & Jokers** — log pull description + target value **immediately before** `startPull()` / `startSkillPull()` (`cardPulled`) (`.cursor/rules/pull-pre-log.mdc`); handle Joker `50NNNNN` state (`finishPull` aces Jokers; no Back after cost/pull; `zombie()` picks optimal bound `1` or `13`).
10. **Opposing targets & value/grit** — apply `.cursor/rules/opposing-keyword.mdc` (shootout = opposing posse; exclude Spells when Text says "goods"; a Shootout ability that targets an opposing **dude** must filter through `ShootoutTrait::canOpposingShootoutAbilityAffectDude()` — Hiding in the Shadows `_24226`; a Shootout ability that targets an opposing **goods** must check the goods' **host dude** with the same helper, `_24153`); read dude value/grit through `Dude::getValueForCardEffect($game, $playerId)` / `Dude::getGrit($game, $playerId)` so opposing-only bonuses like Tusk `_24154` apply (`.cursor/rules/dude-value-for-card-effects.mdc`); handle already-booted targets without duplicate `cardBooted`.
11. **Enter-play & card draws** — for "After this card enters play" traits, listen for `EventCardEnteredPlay` (fired after `attachGoods` via `raiseCardEnteredPlayEvent` so logs follow equipping); when drawing a card, emit a private `drawCard` log naming the drawn card (`Private: You drew ${card_inject_code} because of ${source_inject_code}.`), a public `message`, and `notifyPlayerDeckCount($playerId)`.
12. **Discard cleanup** — when discarding attached Goods, use `EventCardDiscardedFromPlay`, call `refreshDudeAttachmentBonuses` on each former host Dude, and call `notifyPosseSync()` in shootouts.
13. **Multi-copy lookup** — GameState `findAction()` checks `Game::CHOSEN_ACTION` first so multiple copies in the same posse **or in hand** resolve the exact card clicked. Hand-attach plays search `getHandGoodsWithActionsForPlayer`.
14. **State IDs & integrity** — unique (`40NNNNN` / `50NNNNN` / `60NNNNN`), grepped in `States.php`, wired in `states.inc.php` and `transitionToChosenShootoutAction` / `transitionToChosenResolutionAction` / `transitionToChosenNoonAction`, `States_Integrity_Test.php` passes.
15. **FakeGame** — any new `Game::` constant mirrored on `tests/harness/FakeGame.php`.
16. **JS `.dt2` layers** — enter owns highlights (`#dt-shootout-overlay #dt-shootout-attach-{id}` with auto-splay for shootout goods picks; `#dt-shootout-overlay .dt-shootout-dude` for posse dude picks; board seats inert); `onUpdateActionButtons` only refreshes buttons; `node --check` passes on modified JS files.
17. **Card-number identifiers & Pascal Case** — JS/PHP actions, notifs, and helpers use `NNNNN` (not titles); framework classes stay Pascal Case; printed card files keep `_NNNNN.php`.
18. **Regression** — `tests/regression/<expansion>/_NNNNN_Test.php` covering availability, hand/Spell/out-of-posse exclusions, success/fail, pre-pull log order before `cardPulled`, Joker, Nightfall refresh, multi-copy, and discard stat refresh. Conditional shutoff: opposing unbooted non-Melee Weapon drops the bonus; booting that Weapon via `EventCardBooted` restores it (not a DB-only Booted write). Hand-attach: booted posse host succeeds; dude who already has a Weapon is rejected; Noon Actin' does not list it. Seed posse globals with `json_encode`. Run `php tests/run.php`.
19. **Journal** — `.cursor/journal/YYYY-MM-DD-NN-<slug>.md` capturing the WHYs.

## Quick smoke (manual / table)

- Attach Good via Buy Goods (or Invent Gadget) → stat badges (`Bullets`/`Influence`/`Control`/`Stud`) appear and update host Dude.
- Enter Shootout with host Dude in posse → Shootout Action appears in `shootoutPlays` only when unbooted and legal targets exist.
- Bowie Knife in hand during Shootout Plays → attach button lists `(N GR)`; pick a posse dude in the panel (booted host allowed); opposing unbooted Shotgun drops Stud/+1; booting that Shotgun restores them.
- Selecting opposing Goods auto-splays opposing host stacks in the shootout panel; board seats stay unhighlighted.
- Game log shows pull description + target value right above `cardPulled` (including on Joker pull).
- Booting or discarding the Good updates both `#dt-shootout-attach-{id}` and host Dude stats cleanly.
- Noon Actin' does **not** list Shootout Goods Actions. In-play Goods abilities never appear from hand. A printed attach-from-hand Shootout play (`_24149`) **does** appear in `shootoutPlays` while the card is in hand.
