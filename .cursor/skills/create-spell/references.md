> Part of **create-spell**. Open from [SKILL.md](SKILL.md) to pick an exemplar — mirror rather than invent.

## Reference implementations

| File | What it demonstrates |
|---|---|
| `modules/php/cards/Spell.php` | Base spell; `getRequiredSpellcasterSkill`; Action props when `IHasActions` |
| `modules/php/cards/dt2/_24181.php` | **Canonical Spell Pattern B (Shootout Hex).** IHasActions + ActionTrait |
| `modules/php/cards/dt2/actions/Action_24181.php` | `isShootoutAction`; host/posse/grit gates; boot→pull→test; fail boots host |
| `modules/php/States/dt2/State_shootout24181.php` | Select opposing Dude (`4024181`) |
| `modules/php/States/dt2/State_shootout24181Joker.php` | Joker value 1–13 (`5024181`); no Back |
| `modules/php/DeckTrait.php` | `pullTopCardFromPlayerDeck`, `finishPull`, `resolveSkillTest` |
| `modules/php/cards/Dude.php` | `getGrit`, `getInPlayValue`, `getKeywordRating` |
| `modules/php/ShootoutTrait.php` | Opposing posse; ability send-home/ace; `advanceShootoutPlaysAfterPlay`; `actShootoutPlayChosen` |
| `modules/php/FrameworkActionsTrait.php` | Shootout scanners; attachment walk; `transitionToChosenShootoutAction` |
| `modules/js/OnEnteringState.dt2.js` | Panel-only opposing highlights for Soul Blast |
| `tests/regression/dt2/_24181_Test.php` | Full cast matrix + hub + FakeGame constants |
| `tests/regression/framework/LearnSpell_Test.php` | 4.4 attach; Totem excluded; school matching |
| `modules/php/cards/dt2/_24182.php` … | Stub Shootout Hex texts (next Pattern B consumers) |
| `modules/php/cards/dt2/_24206.php` | Stub Spirit X / grit send-home (same grit + cast shape) |
| `modules/php/cards/dt2/_24086.php` + `reacts/React_24086.php` | **Canonical post-cast React.** `IHasReacts` + `React_24086` on `EventHexCastResolved` → `State_shootout24086` (see create-dude). `descriptionMyTurn` breadcrumb `{Title} > React:`. |

## Framework exemplars (reuse, do not reinvent)

| Need | Start from |
|---|---|
| Shootout Action hub UX | Resolution hub + Baker `_24085` |
| Noon multi-step / Boot cost events | create-outfit `_24009` / `_24012` |
| Confirm-only Actin' | Allie `_24078` |
| Attach to Dude stack | Learn a Spell / Buy a Goods tuck UI |

## Which exemplar to mirror

| You are implementing… | Start from |
|---|---|
| Shootout Hex/Spirit/Miracle with skill test | `_24181` + [casting.md](casting.md) |
| Variable X = grit | `_24181` + `Dude::getGrit` |
| Success / by-N / fail branches | `Action_24181::finishCast` |
| Joker pull value | `State_shootout24181Joker` |
| Attach-only / Keywords only | Constructor + [keywords.md](keywords.md) |
| Noon Hex | `_24181` cast costs + create-outfit Actin' hub |
| After-cast React on a Dude | `React_NNNNN` + shared cast event (not inside Hex Action; not on Dude class) |
| Any-phase printed React | Shared `playerReaction` hub — [`create-deed` pattern-react](../create-deed/pattern-react.md), canonical `_24126` |

## 7s structure-only (do not copy lore / recipes)

| 7s area | Doomtown analogue |
|---|---|
| create-character Pattern A/B progressive disclosure | This skill’s companions |
| CardAction + expansion JS layers | Spell Pattern B + `.dt2` |
| Sorcerer / spell cards | **Ignore ability shapes** — DT2e Hex/Miracle/Spirit + skill tests only |

Do **not** use 7s create-character ability tables as Doomtown rules.
