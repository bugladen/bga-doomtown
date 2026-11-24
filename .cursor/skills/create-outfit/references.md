> Part of **create-outfit**. Open from [SKILL.md](SKILL.md) to pick an exemplar — mirror rather than invent.

## Reference implementations

| File | What it demonstrates |
|---|---|
| `modules/php/cards/Outfit.php` | Base outfit type: Wealth, Production, `ModifiedProduction`, Gang fields. |
| `modules/php/cards/dt2/_24001.php` | **Constructor-only / stub Text.** Gang Anarchists; Wealth 19 / Production 3; Text still has While + Noon clauses to implement later (Pattern A + B). Use for field layout when the ability is not wired yet. |
| `modules/php/cards/dt2/_24012.php` | **Canonical full Outfit.** Outlaws; Noon Boot Actin' + Nightfall deferred reward; `IHasActions` + `PendingDudeId`; `handleEvent` clears pending on discard/ace and gates Nightfall; auto-GR vs `EventTransition('24012')`; `__wakeup` restores Actions. |
| `modules/php/cards/dt2/actions/Action_24012.php` | **Canonical Outfit Action.** Availability (unbooted outfit + TS dudes); args for Noon + Nightfall states; boot via `EventCardBooted`; GR stash notify with `outfit_id`; permanent CP via **`BonusControl`** + `dudeControlChanged`. |
| `modules/php/States/dt2/State_highNoon24012.php` | High Noon dude picker GameState; Back → Actin choose; zombie first eligible. |
| `modules/php/States/dt2/State_nightfallBegin24012.php` | Nightfall GR-or-CP choice; returns to `NIGHTFALL_BEGIN_EVENTS`. |
| `modules/php/FrameworkActionsTrait.php` (`actActin`, `transitionToChosenNoonAction`, `getAvailableNoonActionsForPlayer`) | Shared Actin' hub — extend the `instanceof` map for new Actions. |
| `states.inc.php` (`HIGH_NOON`, `HIGH_NOON_ACTIN_CHOOSE_ACTION`, `NIGHTFALL_BEGIN_EVENTS`) | Hub transition keys `"24012"` — pattern for every new outfit Action. |
| `modules/php/States.php` | `HIGH_NOON_ACTIN_CHOOSE_ACTION`, `HIGH_NOON_24012`, `NIGHTFALL_BEGIN_24012`. |
| `modules/php/LocationTrait.php` (`refreshDudeAttachmentBonuses`) | WHY BonusControl exists — rebuild formula for ModifiedControl. |
| `modules/js/OnEnteringState.dt2.js` | DT2 enter hooks for `highNoon24012` / `nightfallBegin24012`. |
| `modules/js/OnUpdateActionButtons.dt2.js` | Confirm / Nightfall reward buttons. |
| `modules/js/OnLeavingState.dt2.js` | Clear Sloane selection UI. |
| `modules/js/PlayerActions.js` | `onSelectActinDudeConfirmed`, `onSloaneGangGain*`. |
| `modules/js/Setup.js` (`refreshHighNoonActinChooseActionButtons`) | Shared Actin' action list UI (7s choose-action analogue). |
| `tests/regression/dt2/_24012_Test.php` | Full regression suite (availability, Actin choose, Noon resolve, Nightfall GR/CP, pending clear, wakeup). |

## 7s structure-only exemplars (do not copy lore / recipes)

| 7s area | Doomtown analogue |
|---|---|
| In-play Action choose list → CharacterAction state | `actActin` → `HIGH_NOON_ACTIN_CHOOSE_ACTION` → `Action_NNNNN` GameState |
| `createTransitionEvent` + EVENTS hub keys | `EventFactory::createTransitionEvent` + `NIGHTFALL_BEGIN_EVENTS.transitions` |
| `States/<expansion>/State_*.php` + JS `*.<expansion>.js` | `States/dt2/` + `On*State.dt2.js` |
| `create-character` skill progressive disclosure | This skill's pattern-a / pattern-b / wiring / checklist |

Do **not** use 7s `create-character` / `create-scheme` ability shape tables as Doomtown rules — only the skill *layout* and BGA wiring habits.
