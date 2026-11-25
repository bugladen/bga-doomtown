> Part of **create-outfit**. Open from [SKILL.md](SKILL.md) to pick an exemplar — mirror rather than invent.

## Reference implementations

| File | What it demonstrates |
|---|---|
| `modules/php/cards/Outfit.php` | Base outfit type: Wealth, Production, `ModifiedProduction`, Gang fields. |
| `modules/php/cards/dt2/_24001.php` | **Constructor-only / stub Text.** Gang Anarchists; Wealth 19 / Production 3; Text still has While + Noon clauses to implement later (Pattern A + B). Use for field layout when the ability is not wired yet. |
| `modules/php/cards/dt2/_24009.php` | **Multi-step Noon Boot.** Law Dogs; `TargetDudeId`; `__wakeup`; no Nightfall. |
| `modules/php/cards/dt2/actions/Action_24009.php` | Target eligibility by max unbooted `ModifiedInfluence`; booters filter (`<= 0` skipped); multi-select resolve; `Dude::$Bounty` + `dudeBountyChanged`. |
| `modules/php/States/dt2/State_highNoon24009.php` | Step 1 target picker; `'boot'` → step 2; Back → Actin list via `Game::actBack`. |
| `modules/php/States/dt2/State_highNoon24009Boot.php` | Step 2 multi-select; Back clears pending + `nextState('back')` **without** `Game::actBack`; `dude_ids` CSV action. |
| `modules/php/cards/dt2/_24012.php` | **Canonical full Outfit.** Outlaws; Noon Boot Actin' + Nightfall deferred reward; `IHasActions` + `PendingDudeId`; `handleEvent` clears pending on discard/ace and gates Nightfall; auto-GR vs `EventTransition('24012')`; `__wakeup` restores Actions. |
| `modules/php/cards/dt2/actions/Action_24012.php` | **Canonical Outfit Action.** Availability (unbooted outfit + TS dudes); args for Noon + Nightfall states; boot via `EventCardBooted`; GR stash notify with `outfit_id`; permanent CP via **`BonusControl`** + `dudeControlChanged`; Condition place/clear helpers. |
| `modules/php/States/dt2/State_highNoon24012.php` | High Noon dude picker GameState; Back → Actin choose; zombie first eligible. |
| `modules/php/States/dt2/State_nightfallBegin24012.php` | Nightfall GR-or-CP choice; returns to `NIGHTFALL_BEGIN_EVENTS`. |
| `modules/php/FrameworkActionsTrait.php` (`actActin`, `transitionToChosenNoonAction`, `getAvailableNoonActionsForPlayer`) | Shared Actin' hub — extend the `instanceof` map for new Actions. |
| `states.inc.php` (`HIGH_NOON`, `HIGH_NOON_ACTIN_CHOOSE_ACTION`, `NIGHTFALL_BEGIN_EVENTS`) | Hub transition keys `"24009"` / `"24012"` — pattern for every new outfit Action. |
| `modules/php/States.php` | `HIGH_NOON_ACTIN_CHOOSE_ACTION`, `HIGH_NOON_24009`, `HIGH_NOON_24009_BOOT`, `HIGH_NOON_24012`, `NIGHTFALL_BEGIN_24012`. |
| `modules/php/LocationTrait.php` (`refreshDudeAttachmentBonuses`) | WHY BonusControl exists — rebuild formula for ModifiedControl. |
| `modules/php/cards/Dude.php` (`$Bounty`) | Wanted while > 0; shipped in `getPropertyArray` as `bounty`. |
| `modules/php/cards/Card.php` (`Conditions` / add/has/remove) | Hover stamps; props `conditions`. |
| `modules/js/OnEnteringState.dt2.js` | DT2 enter hooks: Sloane single-select; Law Dogs multi-select + target reminder class. |
| `modules/js/OnUpdateActionButtons.dt2.js` | Confirm / disabled Confirm / Nightfall reward buttons — **refresh only**, no re-`show*`. |
| `modules/js/OnLeavingState.dt2.js` | Clear Sloane / Law Dogs selection UI. |
| `modules/js/PlayerActions.js` | `onSelectActinDude`, `onConfirmLawDogsBoot`, `onSloaneGangGain*`. |
| `modules/js/Utilities.js` | `createDudeWantedBadgeHtml`, `paintDudeStatBadges`, tippy Wanted row + Conditions row. |
| `modules/js/Notifications.js` | `notif_dudeBountyChanged` → `updateDudeInPlayStats`; Condition Started/Ended. |
| `modules/js/Setup.js` | Shared Actin' action list UI; shootout art includes wanted badge. |
| `doomtown.css` | `.dt-card-wanted` / `.dt-card-wanted-gr` (digit on the rock); `.dt-lawdogs-target` reminder outline. |
| `img/tokens/wanted_base.png` | Wanted strip art (WANTED left, parchment right for GR overlay). |
| `tests/regression/dt2/_24012_Test.php` | Full regression (availability, Actin choose, Noon resolve, Nightfall GR/CP, Conditions, pending clear, wakeup). |
| `tests/regression/dt2/_24009_Test.php` | Multi-step, influence threshold reject, bounty notify, zero-inf booters filtered, wakeup, state ids. |

## Which exemplar to mirror

| You are implementing… | Start from |
|---|---|
| Single-target Noon Boot + optional Nightfall | `_24012` + `Action_24012` |
| Multi-step Noon (target then subset / cost) | `_24009` + both `State_highNoon24009*` |
| Bounty / Wanted only (no new badge code) | `Action_24009::resolveBootDudes` notify shape + existing Utilities CSS |
| Hover "which Dude is pending?" | `_24012` Condition place/clear + tippy |
| Stats-only / stub Text | `_24001` constructor layout |

## 7s structure-only exemplars (do not copy lore / recipes)

| 7s area | Doomtown analogue |
|---|---|
| In-play Action choose list → CharacterAction state | `actActin` → `HIGH_NOON_ACTIN_CHOOSE_ACTION` → `Action_NNNNN` GameState |
| `createTransitionEvent` + EVENTS hub keys | `EventFactory::createTransitionEvent` + `NIGHTFALL_BEGIN_EVENTS.transitions` |
| `States/<expansion>/State_*.php` + JS `*.<expansion>.js` | `States/dt2/` + `On*State.dt2.js` |
| Conditions / Soline–Tomoe Started/Ended | `Card::$Conditions` + named notifs + `appendConditionsRow` |
| `create-character` skill progressive disclosure | This skill's pattern-a / pattern-b / wiring / checklist |

Do **not** use 7s `create-character` / `create-scheme` ability shape tables as Doomtown rules — only the skill *layout* and BGA wiring habits.
