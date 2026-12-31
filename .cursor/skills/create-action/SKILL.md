---
name: create-action
description: >-
  Implement or finish a Doomtown Action card (modules/php/cards/<expansion>/_NNNNN.php
  extending Action — Noon Job / hand play). Use when the user asks to implement, finish,
  scaffold, or wire up an Action card, or references a stub whose class extends Action
  (e.g. "finish _24216", "implement Mugging", "wire this Noon Job", "hand Action from
  Actin'"). Covers HandAction, Actin' merge (4.7+4.8), JobTrait posse form/oppose/resolve,
  mark/pre-job effects, success effects, shootout-as-job UX, Noon card-effect callouts
  (including Gunslinger tokens), hand Shootout Actions (panel picks, ShootoutBullets,
  Stud/Draw until shootout end, caster modal modes, join-from-outside ability joins),
  hand Resolution Actions (Shootout Resolution only, opponent follow-up choice),
  Cheatin' Resolutions that replace draw-hand cards (pay-or-ace follow-up), and
  regression tests under tests/regression/<expansion>/.
  Canonical exemplar: Mugging _24216.
---

# Creating an Action

**Action** here means the printed **card type** (`extends Action`, `TypeCode = 'action'`) — usually played from the **hand** during High Noon. Mugging `_24216` is a Noon Job, **not** a React — keep GameState bars as `Mugging: ${you}…`. React breadcrumbs (`{Title} > React:`) belong on printed Reacts only. Do not confuse Action with:

| Name | What it is |
|---|---|
| `cards\Action` | Card type (Mugging, …) |
| `cards\actions\CardAction` / `Action_NNNNN` | Ability composite on a card (`IHasActions`) |
| `cards\actions\HandAction` | CardAction subclass for abilities on Action cards **in hand** |

Most Action cards print **`<b>Noon Job:</b>`**. Jobs are Noon abilities (rulebook § Jobs) and enter play through the same **Actin'** hub as in-play Noon abilities (4.7 + 4.8) — not a separate “Play Action” button.

## How to use this skill (progressive disclosure)

1. Confirm the stub `extends Action` (not `Dude` / `Outfit` / `Deed` / `Goods` / `Spell`).
2. Read the printed **Text** against [`misc/Assets/rulebook.txt`](../../../misc/Assets/rulebook.txt) first (Jobs § + 4.7/4.8; Shootout Plays presence + duration for `<b>Shootout:</b>` cards; Resolution § + “dudes in the shootout” for `<b>Resolution:</b>` cards). Verify Title / Cost / Suit / Rank against the card JPG under `misc/Assets/…` (stub titles can be wrong). Use DT2e and `misc/Assets/doomtown_floor_rules_v1.5.pdf` for rulings, and ask the user when both are silent; the Reloaded compendium is not an authority.
3. Classify each Text clause with **Pick the Right Ability Shape** below.
4. **Read only the companion files that match** — do not load every pattern file.
5. Mirror **`_24216` Mugging** from [references.md](references.md) rather than inventing a second Job pipeline.
6. Before finishing, run [checklist.md](checklist.md).

### Companion files

| File | Read when |
|---|---|
| [pattern-job.md](pattern-job.md) | `<b>Noon Job…</b>` — mark, pre-job effects, JobTrait sequence, success text |
| [pattern-hand.md](pattern-hand.md) | Hand Actin' merge, `HandAction`, pay/trigger, Used, discard timing, Shootout / Resolution / Cheatin' Resolution patterns |
| [wiring.md](wiring.md) | States / globals / EventActionTriggered, JS Actin'+job UI, Job Shootout panel |
| [references.md](references.md) | card id → what it demonstrates |
| [checklist.md](checklist.md) | full finish / regression checklist |

> **Sibling skills:** [`create-dude`](../create-dude/SKILL.md) for Dude Noon / Jobs printed on dudes. [`create-outfit`](../create-outfit/SKILL.md) for in-play Actin' habits. [`create-deed`](../create-deed/SKILL.md) for Deed Controller Noon / mark-this-deed Jobs. [`create-spell`](../create-spell/SKILL.md) for Hex casts. [`doomtown-bga`](../doomtown-bga/SKILL.md) for BGA architecture. Do **not** treat 7s Risk / In-Hand Action pay seats as Doomtown recipes — DT collapses GR pay (see pattern-hand).

## Naming (card catalog exception)

Printed cards keep **`_NNNNN.php`** / `class _NNNNN` because `DeckTrait::getCardClassName` maps codes → `cards\{set}\_{code}`.

- Card: `modules/php/cards/dt2/_24216.php` → `class _24216 extends Action`
- Ability: `modules/php/cards/dt2/actions/Action_24216.php` → `extends HandAction`
- GameStates: `modules/php/States/dt2/State_highNoon24216.php` (+ Boot / Ace siblings) — Pascal `State_*`
- Test: `tests/regression/dt2/_24216_Test.php`

Framework stays Pascal Case (`HandAction`, `JobTrait`, `EventActionTriggered`). See `.cursor/rules/pascal-case-names.mdc`.

**Actions / JS / notifs / states use the card number** (`actSelect24216Mark`, `highNoon24216`, not `actSelectMuggingMark`). See `.cursor/rules/card-number-identifiers.mdc`.

## Base Anatomy

```php
namespace Bga\Games\doomtown\cards\dt2;

use Bga\Games\doomtown\cards\Action;
use Bga\Games\doomtown\cards\ActionTrait;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_NNNNN;

class _NNNNN extends Action implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = 'NNNNN';
        $this->Title = clienttranslate('...');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = NN;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Job:</b> ...');
        $this->Flavor = clienttranslate('...'); // or ''
        $this->Keywords = [];
        $this->Illustrator = '...';
        $this->Image = 'NNNNN.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 2;
        $this->Value = 'Clubs2';
        $this->Cost = 0;

        $this->Actions = [
            new Action_NNNNN(),
        ];

        $this->resetCard();
    }
}
```

Field notes:

- **Cost** — Ghost Rock paid from Stash when the hand Action triggers (atomic; no dedicated pay state).
- **No `__wakeup`** in Studio / pre-prod — constructor Actions only (same as Dude/Outfit).
- Log card names with `$card->getInjectCode()` — `.cursor/rules/game-log-card-inject.mdc`.

## Pick the Right Ability Shape

| Card phrase | Pattern |
|---|---|
| **`<b>Noon Job:</b>` / `<b>Noon Job, Boot:</b>`** | [pattern-job.md](pattern-job.md) + [pattern-hand.md](pattern-hand.md). Canonical: `_24216`. |
| **Mark an opposing dude / deed / location** | Card GameState after pay+trigger; stash `JOB_MARK_*`; then pre-job effects or `beginJobAfterMarkEffects`. |
| **Boot / ace attachments …** (before or after success) | Card-local multi-select GameState(s); then call JobTrait entry/exit helpers. |
| **If the job is successful…** | `resolveJobSuccess` (or JobTrait dispatch) after unopposed success or leader wins shootout. |
| **`<b>Noon:</b>` hand Action (not a Job)** | [pattern-hand.md](pattern-hand.md) — `RequiresLeaderSelected = false`, skips chooseLeader; multi-ability + `getTotalGhostRockCost` exemplar: `_24223`. |
| **`<b>Noon:</b>` … calls out … (hand Action)** | [pattern-hand.md](pattern-hand.md) card-effect callout section. Reuse `CALL_OUT_*` + `announceCallOutIssued`. Canonical cannot-refuse + Gunslinger spawn: `_24238`. If the printed text makes **one of your dudes** the caller, that dude is the leader — do not copy `_24238`'s no-leader flag. |
| **`<b>Cheatin' Resolution:</b>` hand Action** | [pattern-hand.md](pattern-hand.md) — `isResolutionAction()` + `isCheatinResolutionAction()`; works in both `GAMBLIN_CHEATIN_RESOLUTION` and `SHOOTOUT_RESOLUTION` via one shared target-select GameState. Canonical: `_24224`. Read what "If your hand is legal" changes on this card. Discard and replace draw-hand cards, opponent draw-hand picker, per-card "pay you … or ace": `_24240`. |
| **`<b>Resolution:</b>` hand Action (not Cheatin')** | [pattern-hand.md](pattern-hand.md) — `isResolutionAction()` only; listed by `getAvailableResolutionActionsForPlayer()`, **not** Gamblin'. Route via `transitionToChosenResolutionAction()` → `State_shootoutResolutionNNNNN` (`actBack()` before commit/discard). Canonical: `_24257`. If the printed text makes the **opponent** choose, open a second GameState after the caster confirms. |
| **`<b>Shootout:</b>` hand Action** | [pattern-hand.md](pattern-hand.md) — `isShootoutAction() => true`; scanned by `getAvailableShootoutActionsForPlayer()`, routed via `transitionToChosenShootoutAction()` into `State_shootoutNNNNN` (with `actBack()` before commit/discard), panel-only selection when the dude is already in a posse, shootout-end cleanup in `clearShootoutState()`. Canonical single target: `_24236`. Dual pick own posse + opposing posse: `_24228` (boots own dude / send home) or `_24231` (no boot; `+N` / `-N` bullets; Deputy → `markDudeStudUntilShootoutEnd`). Caster modal after the pick (`-2` or become a draw; optional GR for both): `_24221` (`markDudeDrawUntilShootoutEnd`). Join from outside the shootout: `_24220` (`joinDudeToPosseByAbility`; board seats until the dude is in the posse). |
| **`<b>React…</b>` on an Action card** | Printed React, not a Noon Job. `IHasReacts` + `React_NNNNN` on the shared `playerReaction` hub ([create-deed pattern-react](../create-deed/pattern-react.md)). Hand Reacts inherit `Play Hand > {Title} > React:` from `CardReact`. Do not invent a parallel hub. Job/Noon GameState bars stay `Title: ${you}…` (Mugging). |
| **Job printed on Dude / Deed / Outfit** | Still a Job — reuse `JobTrait` + `isJob()`; leader may be forced to that dude (rulebook). Hand path differs; see pattern-job “in-play Jobs”. |

When in doubt: **rulebook Jobs / 4.8 / 4.9 Callouts / Shootout / Resolution / Cheatin' Resolution sequence first**, then mirror `_24216` (Jobs), `_24223` (non-Job / multi-ability hand Noon Actions), `_24238` (hand Noon callout / Gunslinger token), `_24236` (single-target hand Shootout Actions), `_24228` (dual-pick Shootout that boots / sends home), `_24231` (dual-pick Shootout that buffs your dude, including Deputy → stud), `_24221` (hand Shootout modal: `-N` or become a draw; optional GR for both), `_24220` (hand Shootout join-from-outside: ability join + become a stud), `_24224` (hand Cheatin' Resolutions), `_24240` (Cheatin' Resolution that replaces draw-hand cards, with a per-card pay-or-ace follow-up), or `_24257` (hand Resolution that is not Cheatin', including an opponent follow-up ace).

## Finish (short)

1. Each Text clause → hand wiring + Job or target-select steps mapped; no parallel “Play Action” hub.
2. `HandAction` + `isJob()` / `getTotalGhostRockCost()` / availability on real leaders & targets.
3. Unique state ids. Noon hand Actions: `EventActionTriggered` → `EventTransition` into card GameState (wire transitions on `HIGH_NOON` + `HIGH_NOON_ACTIN_CHOOSE_ACTION`, plus `chooseLeader` if leader-gated). Shootout / Resolution hand Actions: hub chosen → card GameState (`transitionToChosenShootoutAction` / `transitionToChosenResolutionAction`).
4. Discard Action card **on pay+announce** (`discardPlayedHandAction`), not at resolve. Hand Cheatin' Resolutions discard in `beginResolution()`. Hand Shootout and hand Resolution keep the card in hand until confirm — discard on confirm, same as `_24236` / `_24257`.
5. Regression + journal WHYs; Job Shootout panel shows job when opposed.
6. Run [checklist.md](checklist.md).
