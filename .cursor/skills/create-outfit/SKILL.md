---
name: create-outfit
description: >-
  Implement or finish a Doomtown Outfit card (modules/php/cards/<expansion>/_NNNNN.php
  extending Outfit). Use when the user asks to implement, finish, scaffold, or wire up
  an Outfit / starting gang, or references a stub whose class extends Outfit (e.g.
  "finish _24012", "implement The Sloane Gang", "wire this Noon Boot outfit ability").
  Covers Actin' Noon Actions, Nightfall deferred effects, GameState classes, dt2 JS
  expansion layers, and regression tests under tests/regression/<expansion>/.
---

# Creating an Outfit

Outfits are starting-gang cards placed at `Home-{playerId}` during `buildDecks`. They set starting **Wealth** (Stash) and **Production**. Printed abilities use the same Action / event patterns as other in-play cards — not 7s Leader recipes.

## How to use this skill (progressive disclosure)

1. Confirm the stub `extends Outfit` (not `Dude` / `Deed` / `Goods`).
2. Read the printed **Text** against [`misc/Assets/rulebook.txt`](../../../misc/Assets/rulebook.txt) first (PDF if ambiguous).
3. Classify each Text clause with **Pick the Right Ability Shape** below.
4. **Read only the companion files that match** — do not load every pattern file.
5. Mirror a code exemplar from [references.md](references.md) rather than inventing.
6. Before finishing, run [checklist.md](checklist.md).

### Companion files

| File | Read when |
|---|---|
| [pattern-a.md](pattern-a.md) | Passive / Forced / `handleEvent` / deferred Nightfall |
| [pattern-b.md](pattern-b.md) | `<b>Noon…</b>` Actin' Action + GameState steps |
| [wiring.md](wiring.md) | States, Actin' choose list, JS `.dt2` layers, tests |
| [references.md](references.md) | card id → what it demonstrates |
| [checklist.md](checklist.md) | full finish / regression checklist |

> **Sibling skills:** [`doomtown-bga`](../doomtown-bga/SKILL.md) for BGA architecture. Future `create-dude` / `create-deed` skills will cover those types — do not treat 7s `create-character` / `create-scheme` as Doomtown recipes.

## Naming (card catalog exception)

Printed cards keep **`_NNNNN.php`** / `class _NNNNN` and `Action_NNNNN.php` because `DeckTrait::getCardClassName` maps codes → `cards\{set}\_{code}`.

- Card: `modules/php/cards/dt2/_24012.php` → `class _24012`
- Action: `modules/php/cards/dt2/actions/Action_24012.php`
- GameState: `modules/php/States/dt2/State_highNoon24012.php` (Pascal `State_*` prefix)
- Test: `tests/regression/dt2/_24012_Test.php`

New **framework** classes stay Pascal Case (`Outfit.php`, `CardAction.php`). See `.cursor/rules/pascal-case-names.mdc`.

## Base Anatomy

```php
namespace Bga\Games\doomtown\cards\dt2;

use Bga\Games\doomtown\cards\Outfit;

class _NNNNN extends Outfit
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = 'NNNNN';
        $this->Title = clienttranslate('...');
        $this->Gang = clienttranslate('...');       // Anarchists / Law Dogs / Outlaws / …
        $this->GangCode = '...';                     // anarchists / lawdogs / outlaws / …
        $this->GangLetter = 'x';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = NN;                         // matches filename
        $this->Quantity = 2;
        $this->Text = clienttranslate('...');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = '...';
        $this->Image = 'NNNNN.jpg';
        $this->Suit = null;
        $this->Rank = null;
        $this->Value = '';
        $this->Cost = null;
        $this->Production = 3;                      // Ghost Rock produced each Production
        $this->Wealth = 18;                         // starting Stash

        $this->resetCard();                         // syncs ModifiedProduction
    }
}
```

Field notes:

- **`Wealth`** → starting Stash in `buildDecks`. Required and non-zero.
- **`Production` / `ModifiedProduction`** → Production phase income from the outfit.
- **`GangCode`** must match starter-deck / dude faction checks (`dudeMatchesOutfitOrDrifter`).
- **Verify Title / Wealth / Production / Text against card art** (JPG under `misc/Assets/…`) before shipping — scaffolds invent wrong numbers.
- All player-facing strings: `clienttranslate(...)`. Log card names use `$card->getInjectCode()` — see `.cursor/rules/game-log-card-inject.mdc`.

### Outfit location lifecycle

- Created at `Home-{playerId}` in `buildDecks` via `createCardInLocation` (calls `updateActionOwnerIds` when `IHasActions`).
- Stays at home for the game (does not move like a Dude).
- Controllable for Actin' while `ControllerId` matches the player and Boot rules allow.

## Pick the Right Ability Shape

| Card phrase | Pattern |
|---|---|
| **Stats / flavor / Keywords only** (no ability body) | Constructor fields only. Reference: `_24001` through `_24011` stubs without Actions. |
| **"While …"** / **"Your dudes …"** passive with no player choice | Pattern A — `handleEvent` / `eventCheck` on the outfit class. |
| **"<b>Noon…</b>" / "<b>Noon, Boot:</b>" / "<b>Noon, Pay N:</b>"** on the outfit | Pattern B — `IHasActions` + `Action_NNNNN` + Actin' choose list + GameState steps as needed. |
| **"… at Nightfall …"** deferred check after a Noon Action | Pattern A on the outfit (listen `EventNightfallBegin`) **and** Pattern B for the Noon setup that stashes pending state. Reference: `_24012`. |
| **"permanent control point"** / durable CP that survives attachment rebuild | Pattern B — mutate **`Dude::$BonusControl`**, never printed `Control`. `ModifiedControl = Control + BonusControl + goods`. |
| **"gain N ghost rock per other player"** | Pattern B / A — `addGhostRockToStash` + `stash` notify. |
| **Boot as cost** (`Noon, Boot:`) | Pattern B — outfit must be unbooted to offer Actin'; resolve boots via `EventCardBooted` (or clear Booted + notify). |
| **Multi-step player choice after Actin'** | Pattern B — GameState under `States/<expansion>/`; hub transition key only in `states.inc.php`. |
| **Nightfall choice (GR vs CP)** | Pattern B Nightfall GameState (`State_nightfallBeginNNNNN`) entered via `EventTransition` from Pattern A. |

When in doubt: **rulebook first**, then mirror [references.md](references.md).

## Finish (short)

1. Each Text clause → exactly one pattern.
2. Constructor: Code/Number/Image match; Wealth/Production verified; `resetCard()`.
3. Noon Actions: `Action_NNNNN`, Actin' dispatch in `transitionToChosenNoonAction`, `__wakeup` if Actions must survive older serializations.
4. States + JS `.dt2` layers per [wiring.md](wiring.md).
5. Regression suite `tests/regression/<expansion>/_NNNNN_Test.php` + `php tests/run.php`.
6. Journal under `.cursor/journal/` (WHY of non-obvious choices).

**Deep checklist:** [checklist.md](checklist.md)
