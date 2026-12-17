> Part of **create-deed**. Open from [SKILL.md](SKILL.md) to pick an exemplar — mirror rather than invent.

## Reference implementations

| File | What it demonstrates |
|---|---|
| `modules/php/cards/Deed.php` | Base deed: Control / Production / Modified*; `getPropertyArray` + `IHasActions` hover. |
| `modules/php/cards/dt2/_24113.php` | **Canonical Controller Noon Boot deed.** Private; `TargetDudeId`; `IHasActions`. |
| `modules/php/cards/dt2/actions/Action_24113.php` | Wanted-any-location eligibility; multi-step stash; mode add/remove via `addBountyToDude` / `setBountyOnDude`; Boot via EventCardBooted only (no duplicate log); setUsed wipe trap. |
| `modules/php/States/dt2/State_highNoon24113.php` | Step 1 wanted-dude picker; `'mode'` → step 2; Back → Actin list. |
| `modules/php/States/dt2/State_highNoon24113Mode.php` | Step 2 Give/Remove; Back clears pending without `Game::actBack`; zombie prefers add. |
| `modules/php/FrameworkActionsTrait.php` (`getInPlayCardsWithActionsForPlayer`, `transitionToChosenNoonAction`) | Street-deed Actin' scan + `instanceof Action_24113`. |
| `modules/php/ShootoutTrait.php` (`isPrivateLocation`, `setBountyOnDude`, `addBountyToDude`) | Private keyword → bounty on join; bounty mutate + Wanted events. |
| `modules/php/LocationTrait.php` (`getAllInPlayDeeds`, `getDeedLocationName`, `isDeedRowdy`) | Street deeds vs dude seats; Rowdy contest. |
| `states.inc.php` / `States.php` | Hub keys `"24113"`; `HIGH_NOON_24113` / `HIGH_NOON_24113_MODE`. |
| `modules/js/OnEnteringState.dt2.js` | `showHighNoon24113` / `showHighNoon24113Mode`. |
| `modules/js/OnUpdateActionButtons.dt2.js` | Confirm + Give/Remove/Back refresh-only. |
| `modules/js/PlayerActions.js` | `onAddBounty24113` / `onRemoveBounty24113` / `onCancel24113Mode`. |
| `doomtown.css` (`.dt-location-anchor`) | Boot rotate needs `transform` in transition. |
| `tests/regression/dt2/_24113_Test.php` | Full regression (availability, elsewhere Wanted, Actin transition, mode, Wanted clear, Nightfall Used, Private seat, hover). |

### Related (not deed Actions — still useful)

| File | What it demonstrates |
|---|---|
| `modules/php/cards/dt2/actions/Action_24079.php` | Dude Noon that **targets a deed** (Rowdy Condition) — create-dude Pattern B. |
| `modules/php/cards/dt2/_24115.php` | Printed Rowdy + Private + Saloon Keywords (constructor-only until abilities). |
| `modules/php/cards/dt2/_24114.php` | Private + Ranch + Out of Town stub layout. |
| create-outfit `_24009` / `_24012` | Multi-step Actin' / Nightfall habits to reuse for richer deed Actions. |

## Which exemplar to mirror

| You are implementing… | Start from |
|---|---|
| Controller Noon Boot + pick dude + modal effect | `_24113` + both `State_highNoon24113*` |
| Controller Noon Boot + single confirm / self effect | `_24113` Action shape + Allie `_24078` confirm-only UX |
| Constructor / Keywords only (no ability yet) | Any stub deed (`_24114`, `_24115`) + [keywords.md](keywords.md) |
| Temporary Rowdy **from a Dude** | Ike `_24079` (create-dude) — not a deed Action |
| Multi-step influence / Nightfall like an Outfit | create-outfit `_24009` / `_24012`, then port onto Deed + street Actin' scan |
