---
name: create-outfit
description: >-
  Implement or finish a Doomtown Outfit card (modules/php/cards/<expansion>/_NNNNN.php
  extending Outfit). Use when the user asks to implement, finish, scaffold, or wire up
  an Outfit / starting gang, or references a stub whose class extends Outfit (e.g.
  "finish _24012", "implement The Sloane Gang", "wire this Noon Boot outfit ability").
  Covers Actin' Noon Actions (single- and multi-step), Nightfall deferred effects,
  Conditions hover stamps, bounty/Wanted visuals, GameState classes, dt2 JS expansion
  layers, and regression tests under tests/regression/<expansion>/.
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

> **Sibling skills:** [`create-dude`](../create-dude/SKILL.md) for Dudes (`extends Dude`). [`create-deed`](../create-deed/SKILL.md) for Deeds / Controller Noon locations (`extends Deed`). [`create-action`](../create-action/SKILL.md) for hand Action cards / Noon Jobs (`extends Action`). [`create-spell`](../create-spell/SKILL.md) for Hex / Miracle / Spirit (`extends Spell`). [`doomtown-bga`](../doomtown-bga/SKILL.md) for BGA architecture. Do not treat 7s `create-character` / `create-scheme` as Doomtown recipes.

## Naming (card catalog exception)

Printed cards keep **`_NNNNN.php`** / `class _NNNNN` and `Action_NNNNN.php` because `DeckTrait::getCardClassName` maps codes → `cards\{set}\_{code}`.

- Card: `modules/php/cards/dt2/_24012.php` → `class _24012`
- Action: `modules/php/cards/dt2/actions/Action_24012.php`
- **React (when printed):** `modules/php/cards/dt2/reacts/React_NNNNN.php` via `IHasReacts` + `ReactTrait` — never put React resolve/`handleEvent` on the Outfit class or as `Action_NNNNN` (7s `Reaction_*`; Doomtown = React). Any-phase hub: [`create-deed` pattern-react](../create-deed/pattern-react.md) (`_24126`). Shootout Hex after-cast: Dave `React_24086`.
- GameState: `modules/php/States/dt2/State_highNoon24012.php` (Pascal `State_*` prefix)
- Multi-step GameState: `State_highNoon24009.php` + `State_highNoon24009Boot.php` (step 2 keeps the same card code)
- Test: `tests/regression/dt2/_24012_Test.php` / `_24009_Test.php`

New **framework** classes stay Pascal Case (`Outfit.php`, `CardAction.php`, `CardReact.php`). See `.cursor/rules/pascal-case-names.mdc`.

**Actions / Reacts / JS / notifs use the card number, never the title** (`actConfirm24009Boot`, `actGainGhostRock24012` — not LawDogs / SloaneGang). See `.cursor/rules/card-number-identifiers.mdc`.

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
| **Stats / flavor / Keywords only** (no ability body) | Constructor fields only. Reference: `_24001` through `_24011` stubs without Actions (except outfits already wired). |
| **"While …"** / **"Your dudes …"** passive with no player choice | Pattern A — `handleEvent` / `eventCheck` on the outfit class. |
| **"<b>Noon…</b>" / "<b>Noon, Boot:</b>" / "<b>Noon, Pay N:</b>"** on the outfit | Pattern B — `IHasActions` + `Action_NNNNN` + Actin' choose list + GameState steps as needed. |
| **"<b>React:</b> …"** (optional response to an event) | `IHasReacts` + `React_NNNNN` (own class, 7s `Reaction_*`) — **not** `Action_NNNNN` and not methods on the Outfit. Any-phase: shared `playerReaction` hub ([create-deed pattern-react](../create-deed/pattern-react.md)). Shootout Hex after-cast: create-dude / `React_24086`. |
| **"… at Nightfall …"** deferred check after a Noon Action | Pattern A on the outfit (listen `EventNightfallBegin`) **and** Pattern B for the Noon setup that stashes pending state. Reference: `_24012`. |
| **"permanent control point"** / durable CP that survives attachment rebuild | Pattern B — mutate **`Dude::$BonusControl`**, never printed `Control`. `ModifiedControl = Control + BonusControl + goods`. |
| **"gain N ghost rock per other player"** | Pattern B / A — `addGhostRockToStash` + `stash` notify. |
| **"add / raise / give N bounty"** / Wanted | Pattern B / A — mutate **`Dude::$Bounty`**, notify `dudeBountyChanged` with full `dude` props. Rulebook: bounty > 0 ⇒ Wanted. Visual: wanted strip + GR value (see [wiring.md](wiring.md)). Reference: `_24009`. |
| **Boot as cost** (`Noon, Boot:`) | Pattern B — outfit must be unbooted to offer Actin'; resolve boots via `EventCardBooted` (or clear Booted + notify). |
| **Multi-step player choice after Actin'** (target then cost / subset) | Pattern B — **two** GameStates; stash mid-flow on the outfit (`TargetDudeId` / similar); step-2 Back re-enters step 1 without `Game::actBack`. Reference: `_24009`. |
| **"total influence greater than …"** / subset of your dudes | Pattern B — eligibility uses **`ModifiedInfluence`**; filter useless booters server-side (e.g. 0 influence); Confirm visible-but-disabled until sum clears the threshold. |
| **Hover stamp for pending Noon→later check** | Pattern A/B — `Card::$Conditions` + Started/Ended notifs (7s Soline/Tomoe). Clear Condition **before** wiping the pending id. Reference: `_24012` + [pattern-a.md](pattern-a.md). |
| **Nightfall choice (GR vs CP)** | Pattern B Nightfall GameState (`State_nightfallBeginNNNNN`) entered via `EventTransition` from Pattern A. |

When in doubt: **rulebook first**, then mirror [references.md](references.md). Text without "opposing" means any legal in-play target — do not invent faction restrictions.

## Finish (short)

1. Each Text clause → exactly one pattern.
2. Constructor: Code/Number/Image match; Wealth/Production verified against **card JPG**; `resetCard()`.
3. Noon Actions: `Action_NNNNN`, Actin' dispatch in `transitionToChosenNoonAction`. Skip `__wakeup` while pre-production / testing (no live tables); add only for live-table Action revival after deploy.
4. States + JS `.dt2` layers per [wiring.md](wiring.md) — enter owns highlights; button updates only refresh buttons.
5. Regression suite `tests/regression/<expansion>/_NNNNN_Test.php` + `php tests/run.php`.
6. Journal under `.cursor/journal/` (WHY of non-obvious choices).

**Deep checklist:** [checklist.md](checklist.md)
