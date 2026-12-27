---
name: create-spell
description: >-
  Implement or finish a Doomtown Spell card (modules/php/cards/<expansion>/_NNNNN.php
  extending Spell — Hex, Miracle, Spirit, Totem). Use when the user asks to implement,
  finish, scaffold, or wire up a Spell, or references a stub whose class extends Spell
  (e.g. "finish _24181", "implement Soul Blast", "wire Shootout Hex X"). Covers Learn a
  Spell attach prerequisites, Shootout/Noon cast Actions, skill tests / pulls / grit,
  joker pull values, and regression tests under tests/regression/<expansion>/.
---

# Creating a Spell

Spells attach to skilled Dudes (or locations for Totems) and cast via printed **Noon / Shootout / React** abilities that usually require a **skill test**. Casting uses World events + CardActions — not 7s Sorcerer recipes.

## How to use this skill (progressive disclosure)

1. Confirm the stub `extends Spell` (not `Dude` / `Outfit` / `Deed` / `Goods`).
2. Read the printed **Text** and **Keywords** against [`misc/Assets/rulebook.txt`](../../../misc/Assets/rulebook.txt) first (PDF if ambiguous). Verify Cost / Suit / Rank against the card JPG under `misc/Assets/…`.
3. Classify each Text clause with **Pick the Right Ability Shape** below.
4. **Read only the companion files that match** — do not load every pattern file.
5. Mirror a code exemplar from [references.md](references.md) rather than inventing.
6. Before finishing, run [checklist.md](checklist.md).

### Companion files

| File | Read when |
|---|---|
| [keywords.md](keywords.md) | Hex / Miracle / Spirit / Totem; caster skill schools |
| [casting.md](casting.md) | Skill tests, pulls, grit, Boot-as-cost order, jokers |
| [pattern-b.md](pattern-b.md) | `<b>Shootout Hex…</b>` / `<b>Noon Hex…</b>` player-choice cast Actions |
| [pattern-a.md](pattern-a.md) | Passive / Forced on spells (rare); post-cast React hooks (`React_NNNNN` on the listening card — never on the Spell Action) |
| [wiring.md](wiring.md) | Shootout hub, attachment scanner, FakeGame constants, panel JS, tests |
| [references.md](references.md) | card id → what it demonstrates |
| [checklist.md](checklist.md) | full finish / regression checklist |

> **Sibling skills:** [`create-dude`](../create-dude/SKILL.md) for casters / host gates. [`create-outfit`](../create-outfit/SKILL.md) for Actin' / multi-step Action habits (Noon Hex). [`create-deed`](../create-deed/SKILL.md) for Deed locations / nearby and the shared `playerReaction` React hub ([pattern-react](../create-deed/pattern-react.md)). [`create-action`](../create-action/SKILL.md) for hand Action cards / Noon Jobs. [`doomtown-bga`](../doomtown-bga/SKILL.md) for BGA architecture. Do **not** treat 7s Sorcerer / create-character tables as Doomtown rules — only progressive-disclosure *layout* and BGA wiring habits.

## Naming (card catalog exception)

Printed cards keep **`_NNNNN.php`** / `class _NNNNN` because `DeckTrait::getCardClassName` maps codes → `cards\{set}\_{code}`.

- Card: `modules/php/cards/dt2/_24181.php` → `class _24181`
- Action: `modules/php/cards/dt2/actions/Action_24181.php`
- **React (when the Spell prints a React):** `modules/php/cards/dt2/reacts/React_NNNNN.php` via `IHasReacts` — never put React resolve/`handleEvent` on the Spell class or as `Action_NNNNN` (7s `Reaction_*`; Doomtown = React). Any-phase: shared `playerReaction` hub ([create-deed pattern-react](../create-deed/pattern-react.md)).
- GameState: `modules/php/States/dt2/State_shootout24181.php` (Pascal `State_*` prefix)
- Sub-step (joker / multi-step): `State_shootout24181Joker` with id `50NNNNN` (mirror Law Dogs `5024009`)
- Test: `tests/regression/dt2/_24181_Test.php`

New **framework** classes stay Pascal Case (`Spell.php`, `CardReact.php`, pull helpers on `DeckTrait`). See `.cursor/rules/pascal-case-names.mdc`.

**Actions / Reacts / JS / notifs use the card number, never the title** (`actConfirm24181`, `notif_cast24181`, `animate24181Bolt` — not SoulBlast). See `.cursor/rules/card-number-identifiers.mdc`.

## Base Anatomy

```php
namespace Bga\Games\doomtown\cards\dt2;

use Bga\Games\doomtown\cards\Spell;

class _NNNNN extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = 'NNNNN';
        $this->Title = clienttranslate('...');
        $this->Gang = clienttranslate('Neutral');   // most spells are Neutral
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = NN;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout Hex X, Boot:</b> ...');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Hex'),                 // or Miracle / Spirit / Totem
        ];
        $this->Illustrator = '...';
        $this->Image = 'NNNNN.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 1;
        $this->Value = 'Hearts1';
        $this->Cost = 1;

        $this->resetCard();
    }
}
```

Field notes:

- **`Keywords`** drive attach school via `Spell::getRequiredSpellcasterSkill()` — Hex→Huckster, Miracle→Blessed, Spirit→Shaman; **Totem→null** (not Learn a Spell).
- **`resetCard()`** after printed fields.
- **Location in play** — non-Totem spells sit under `Dude-{id}` (same stack as goods). Totems attach to locations (separate Noon plant — not this skill’s Learn path).
- **Verify Title / Cost / Text / Keywords against card art** before shipping.
- All player-facing strings: `clienttranslate(...)`. Log card names use `$card->getInjectCode()` — see `.cursor/rules/game-log-card-inject.mdc`.

### Attach lifecycle (framework — already shipped)

High Noon **4.4 Learn a Spell** pays GR and attaches Hex/Miracle/Spirit to a matching unbooted caster at a controlled location (`actLearnSpell` → select spell → select dude → `attachSpell`). Spells are never Goods — Trade Goods already excludes them. Finishing a Spell card does **not** re-implement Learn a Spell; it must still print the correct school Keyword so attach gates work.

## Pick the Right Ability Shape

| Card phrase | Pattern |
|---|---|
| **Keywords / flavor only** (empty ability body) | Constructor + [keywords.md](keywords.md). |
| **`<b>Shootout Hex N, Boot:</b>`** / **`Spirit N`** / **`Miracle N`** | Pattern B + [casting.md](casting.md). Canonical: `_24181` Soul Blast. |
| **`<b>Shootout Hex X, Boot:</b>`** (X = grit / other computed) | Same; difficulty from target at confirm (`Dude::getGrit()`). |
| **`<b>Noon Hex N, Boot:</b>`** | Pattern B on Actin' hub (create-outfit habits) + skill test costs. |
| **`<b>React … Hex …</b>`** | Printed React → own `React_NNNNN` class (`IHasReacts`), not methods on the card and not `Action_NNNNN`. Dave-style after-cast uses Pattern A + confirm/decline GameState (create-dude). Any-phase React uses the shared `playerReaction` hub ([create-deed pattern-react](../create-deed/pattern-react.md)). |
| **"If successful / unsuccessful / by N or more"** | [casting.md](casting.md) — skill test margin; ability still **Used** on fail. |
| **"If unsuccessful, boot this Huckster/Blessed/Shaman"** | Fail effect boots the **host Dude**, not only the spell (spell often already Booted as cost). |
| **"Totem"** | Keywords only for attach mapping (null skill). Plant is a separate Noon play — do not route through Learn a Spell. |

When in doubt: **rulebook first**, then mirror [references.md](references.md).

## Finish (short)

1. Each Text clause → exactly one pattern; school Keyword correct for attach.
2. Constructor: Code/Number/Image match; Cost / Text verified against **card JPG**; `resetCard()`.
3. Cast Actions: `isShootoutAction()` or Noon path; availability gates host skill + location/posse + unbooted spell; unique state ids.
4. Skill test: targets → costs (Boot + pull) → effects; joker → value GameState; `finishPull`.
5. Regression `tests/regression/<expansion>/_NNNNN_Test.php` + `php tests/run.php`. Mirror new `Game::` constants on **FakeGame**.
6. Journal under `.cursor/journal/` (WHY of non-obvious choices).

**Deep checklist:** [checklist.md](checklist.md)
