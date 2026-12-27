---
name: create-deed
description: >-
  Implement or finish a Doomtown Deed card (modules/php/cards/<expansion>/_NNNNN.php
  extending Deed). Use when the user asks to implement, finish, scaffold, or wire up
  a Deed / location, or references a stub whose class extends Deed (e.g. "finish
  _24113", "implement B & B Attorneys", "wire Cattle Market", "wire Circle M Ranch",
  "wire this Controller Noon Boot deed", "wire Hustings", "wire Killer Bunnies",
  "wire Mount Moriah", "wire Nickel Night Inn", "wire Railroad Station",
  "wire The Gomorra Gazette", "wire this Controller React", "wire The Orphanage").
  Covers Controller Noon Actin' Actions (single- and multi-step / modal /
  confirm-only), Pattern A continuous CP / location value (canonical _24122) /
  continuous influence on other dudes (canonical _24110) / Nightfall discard
  allowance (canonical _24119) / location spell-cost reduction (canonical _24120),
  printed React on the shared playerReaction hub (canonical _24126),
  timed deed CP / production until after next Production (canonical _24111),
  Private / Public / Out of Town / Rowdy / Ranch keywords, bounty adjust,
  play-hand gates, draw-a-card, GameState classes, dt2 JS expansion layers,
  street-vs-seat Actin' discovery, and regression tests under
  tests/regression/<expansion>/.
---

# Creating a Deed

Deeds are buildable locations with **Cost**, **Control**, and **Production**, a poker face (**Suit** / **Rank** / **Value**), and usually **Private** or **Public**. They sit on `StreetLeft-{playerId}` / `StreetRight-{playerId}` / Out of Town — **not** on `Deed-{id}` seats (those are where dudes stand). Printed abilities use the same Action / event patterns as outfits and dudes.

## How to use this skill (progressive disclosure)

1. Confirm the stub `extends Deed` (not `Dude` / `Outfit` / `Goods` / `Action`).
2. Read the printed **Text** and **Keywords** against [`misc/Assets/rulebook.txt`](../../../misc/Assets/rulebook.txt) first (PDF if ambiguous). Verify Cost / Control / Production **and Text** against the card JPG **and** DTDB — OCR / vision often swaps Cost ↔ Production, Cost ↔ Control (`_24141` first glance said Cost 1 / Control 3; printed is Cost 3 / Control 1), **and** misreads the blue Control chip vs Production skull (`_24122`: Control 0 / Production 2). DT2e deed layout: top circle = Control, bottom-left = Cost, bottom-right skull = Production. Stub Text can also disagree with art (`_24110`: scaffold "booted" vs printed "unbooted").
3. Classify each Text clause with **Pick the Right Ability Shape** below.
4. **Read only the companion files that match** — do not load every pattern file.
5. Mirror a code exemplar from [references.md](references.md) rather than inventing.
6. Before finishing, run [checklist.md](checklist.md).

### Companion files

| File | Read when |
|---|---|
| [pattern-b.md](pattern-b.md) | `<b>Controller Noon…</b>` / `<b>Noon…</b>` Actin' Action + GameState steps (canonical `_24113`) / confirm-only all-deeds CP+production until next Production (canonical `_24111`) |
| [pattern-react.md](pattern-react.md) | `<b>Controller React…</b>` / printed React on the shared `playerReaction` hub (canonical `_24126`) |
| [pattern-a.md](pattern-a.md) | Passive / Forced / continuous CP+value (canonical `_24122`) / continuous influence on other dudes (canonical `_24110`) / Nightfall discard allowance (canonical `_24119`) / location spell-cost reduction (canonical `_24120`) / deferred Nightfall / timed CP+production fold + `EventCardProductionChanged` |
| [keywords.md](keywords.md) | Private, Public, Out of Town, Rowdy, Saloon, Casino, … |
| [wiring.md](wiring.md) | Street vs dude seats, Actin' discovery, states, JS `.dt2`, boot log/CSS, tests |
| [references.md](references.md) | card id → what it demonstrates |
| [checklist.md](checklist.md) | full finish / regression checklist |

> **Rulebook-first:** **Controller** = the player who controls the deed (`ControllerId`), not necessarily the owner. **Nearby** = this location or an adjacent one (Out of Town is adjacent to nothing). Do not invent "nearby" when Text omits it. Classify "opposing" via `.cursor/rules/opposing-keyword.mdc`.

> **Sibling skills:** [`create-outfit`](../create-outfit/SKILL.md) for Actin' / multi-step / Nightfall habits (reuse Action + GameState patterns). [`create-dude`](../create-dude/SKILL.md) when a Dude ability stamps a deed (Ike Rowdy `_24079`). Dave `_24086` is a Dude React on a shootout-only GameState — do not clone that window for a deed React that can fire from any phase. [`create-action`](../create-action/SKILL.md) for hand Jobs that mark deeds. [`create-spell`](../create-spell/SKILL.md) for casts. [`doomtown-bga`](../doomtown-bga/SKILL.md) for BGA architecture. Do **not** treat 7s location / scheme recipes as Doomtown rules.

## Naming (card catalog exception)

Printed cards keep **`_NNNNN.php`** / `class _NNNNN` and `Action_NNNNN.php` because `DeckTrait::getCardClassName` maps codes → `cards\{set}\_{code}`.

- Card: `modules/php/cards/dt2/_24113.php` → `class _24113`
- Action: `modules/php/cards/dt2/actions/Action_24113.php`
- **React (when printed):** `modules/php/cards/dt2/reacts/React_NNNNN.php` via `IHasReacts` + `ReactTrait` — never put React resolve on the Deed class or as `Action_NNNNN`.
- GameState: `modules/php/States/dt2/State_highNoon24113.php` (Pascal `State_*` prefix)
- Multi-step: `State_highNoon24113.php` + `State_highNoon24113Mode.php` (step 2 keeps the same card code)
- Test: `tests/regression/dt2/_24113_Test.php` (Pattern B) / `_24122_Test.php` (Pattern A CP+value) / `_24110_Test.php` (Pattern A influence) / `_24119_Test.php` (Pattern A Nightfall discard) / `_24120_Test.php` (Pattern A location spell cost) / `_24121_Test.php` (Pattern B nearby low-value boot) / `_24141_Test.php` (Pattern B via-effect move without booting) / `_24126_Test.php` (printed React / playerReaction hub) / `_24111_Test.php` (Pattern B all-deeds CP/production until next Production)

New **framework** classes stay Pascal Case (`Deed.php`, `CardAction.php`). See `.cursor/rules/pascal-case-names.mdc`.

**Actions / Reacts / JS / notifs use the card number, never the title** (`actAddBounty24113`, not `actAddBountyBBAttorneys`). See `.cursor/rules/card-number-identifiers.mdc`.

## Base Anatomy

```php
namespace Bga\Games\doomtown\cards\dt2;

use Bga\Games\doomtown\cards\Deed;

class _NNNNN extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = 'NNNNN';
        $this->Title = clienttranslate('...');
        $this->Gang = clienttranslate('Neutral');   // usually Neutral for deeds
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = NN;                         // matches filename
        $this->Quantity = 2;
        $this->Text = clienttranslate('...');
        $this->Flavor = clienttranslate('...');
        $this->Keywords = [
            clienttranslate('Private'),             // or Public; see keywords.md
            // clienttranslate('Out of Town'),
            // clienttranslate('Rowdy'),
        ];
        $this->Illustrator = '...';
        $this->Image = 'NNNNN.jpg';
        $this->Suit = clienttranslate('Diams');     // Spades / Hearts / Diams / Clubs
        $this->Rank = 4;                            // 1–13
        $this->Value = 'Diams4';
        $this->Cost = 2;
        $this->Control = 1;
        $this->Production = 1;

        $this->resetCard();                         // syncs ModifiedControl / ModifiedProduction / ModifiedValue
    }
}
```

Field notes:

- **`Cost`** → Ghost Rock to build (High Noon Build Deed).
- **`Control` / `ModifiedControl`** → victory points while you control the deed; control contest uses influence (or bullets if Rowdy) of dudes at `Deed-{id}`. Continuous ability CP (Cattle Market) folds via `getAbilityControlBonus` — printed `Control` stays 0.
- **`Production` / `ModifiedProduction`** → Ghost Rock the controller gains in Production.
- **`Rank` / `ModifiedValue`** → poker face value (A=1…K=13). `$Value` is the composite string (`Diams7`), not the live stat. Location value bonuses fold into **Dude** `ModifiedValue` at the seat — see [pattern-a.md](pattern-a.md).
- **`OwnerId` vs `ControllerId`** — builder owns; control can flip. **Controller Noon** gates on `ControllerId` (`CardAction` already does). Text that says "own" / "you do not own" uses `OwnerId` (see Lawrence `_24081` on create-dude).
- **Verify Cost / Control / Production / Keywords / Text against card art + DTDB** — scaffolds and vision OCR invent wrong numbers (Cost↔Production swap; Cost↔Control swap on `_24141`; Control chip ↔ Production skull). Layout: top circle Control, bottom-left Cost, bottom-right Production skull. Stub Text can also be wrong (`_24110` scaffold said "booted"; JPG + DTDB say "unbooted").
- All player-facing strings: `clienttranslate(...)`. Log card names use `$card->getInjectCode()` — see `.cursor/rules/game-log-card-inject.mdc`.

### Deed location lifecycle

| Piece | Location string | Role |
|---|---|---|
| Deed **card** | `StreetLeft-{pid}` / `StreetRight-{pid}` / Out of Town | Where the location sits on the board |
| Dude **seat** at that deed | `Deed-{deedInstanceId}` | Where dudes stand to contest control |
| Outfit home | `Home-{pid}` | Always Private; not a deed |

- Built from hand → street / Out of Town via Build Deed.
- `getAllPlayLocations()` = Town Square + homes + `Deed-{id}` seats — **dude occupancy**, not street piles.
- `getAllInPlayDeeds()` walks StreetLeft/Right/OutOfTown for `Deed` instances.
- Actin' discovery **must** include in-play deeds — see [wiring.md](wiring.md) (already fixed for `_24113`; do not regress).

## Pick the Right Ability Shape

| Card phrase | Pattern |
|---|---|
| **Stats / Keywords / flavor only** | Constructor fields + [keywords.md](keywords.md). |
| **`<b>Controller Noon, Boot:</b>` / `<b>Controller Noon:</b>`** | Pattern B — `IHasActions` + `Action_NNNNN` + Actin'. Canonical: `_24113` (modal), `_24114` (confirm-only). |
| **Confirm-only / no target** | Pattern B single-step confirm (`4`+code, Confirm/Back, no dude highlight). Gate the printed **If** in `isAvailableToPlayer` **and** re-check on resolve so Actin' is not a dead-end boot. Canonical UX: `_24114`. |
| **"If you are not the Dealer, gain 1 ghost rock"** | Confirm-only + `Game::DEALER` gate; `addGhostRockToStash` + `stash` notify with `card_id` for GR flight. Canonical: `_24114`. |
| **"If you have N or fewer cards in your hand, draw a card"** | Confirm-only. **"Your hand"** is the **play hand** (`Hand-{pid}`), not `GamblingHand` / draw hand. Gate hand size **and** that a draw is possible (deck or discard nonempty — empty deck reshuffles discard). Draw via `playerDrawCard` + private `drawCard` / public `message` / `notifyPlayerDeckCount` (Tusk `_24154` notify shape). Canonical: `_24125`. |
| **"All deeds with N or more control points get -X control and +Y production until after the next Production phase"** | Pattern B confirm-only (no picker). **"All deeds"** = every in-play deed, any controller, current `ModifiedControl` ≥ N (not printed `Control`). Snapshot ids before any −X. Stamp a hover `Condition` on each affected deed; persist stacks because Conditions are a unique set. Fold timed ± into `refreshDeedAbilityControl` / `refreshDeedAbilityProduction` — do **not** one-shot `Modified*`. Raise `EventCardControlChanged` and `EventCardProductionChanged`. Printed duration overrides the Noon Nightfall default: sweep on `EventProductionPhaseEnd`, not Nightfall. Log **each** affected deed on apply and on expiry. Canonical: `_24111`. |
| **`<b>Controller Noon Job, Boot:</b>`** | Pattern B Job shape — `isJob()` / `beginJob` / mark this deed; mirror create-action / Dude Jobs. |
| **`<b>Controller Shootout…</b>`** | Pattern B Shootout Action (`isShootoutAction`, `SHOOTOUT_PLAYS` transition, `transitionToChosenShootoutAction`, `advanceShootoutPlaysAfterPlay`; canonical `_24118` with nearby-deed gate + `spawnGunslingerTokenInPosse`). |
| **`<b>Controller React…</b>` / `<b>React…</b>`** | Printed React — `IHasReacts` + `React_NNNNN` + shared `playerReaction` hub. Not Actin', not `Action_NNNNN`, not Dave `_24086`'s shootout-only GameState. Trigger payload on `EventTransition::$contextId`. Canonical: `_24126`. See [pattern-react.md](pattern-react.md). |
| **"After an opposing dude's bounty increases, gain ghost rock equal to their influence"** | Printed React. Queue on `EventDudeBountyChanged` increase (not the Wanted edge). Opposing = `ControllerId`, any location. Payout = live `ModifiedInfluence` from `TRANSITION_CONTEXT_ID`. Canonical: `_24126`. |
| **"Give … or remove …" / modal choose-one after a target** | Pattern B — **two** GameStates; stash `TargetDudeId` on the deed; mode buttons on step 2. Boot on **mode resolve**, not target pick. Canonical: `_24113`. |
| **"a wanted dude"** (no nearby / opposing) | Any in-play dude with `Bounty > 0`, any controller. Use `addBountyToDude` / `setBountyOnDude` + `dudeBountyChanged`. |
| **"a dude"** (no nearby / opposing / your) | Any in-play dude (`getAllInPlayDudes()`), any controller, any location. Canonical: `_24112`. |
| **"Give a dude +N influence"** / **"Give +N or -N influence to a nearby dude"** (Noon, no duration printed) | Pattern B — Noon abilities last **until end of turn (Nightfall)**. Single-step picker (`_24112`) or two-step modal (`4`+code / `5`+code, `_24105` with `areLocationsAdjacent` nearby filter incl. Town Square). Use `addTurnInfluenceToDude` (`TurnInfluence`, supports positive and negative deltas). EventHub sends `dudeInfluenceChanged` on `EventCardInfluenceChanged`; the Action logs a `message`. |
| **"Boot your dude without a control point at this location" + bounty / permanent CP** (Noon, single target) | Pattern B single-step picker — eligible = your unbooted dude at `Deed-{id}` with `ModifiedControl <= 0`; boot deed + dude via `EventCardBooted`; `addBountyToDude` + `addBonusControlToDude` (permanent, not TurnControl). Canonical: `_24123`. |
| **"Boot a dude with a value of N or less at a nearby location"** (Noon, single target) | Pattern B single-step picker — nearby = this seat **or** adjacent locations (Town Square and homes **are** nearby; do **not** reuse the Shootout `"nearby deed"` `Deed-` prefix). Any controller. Eligible = unbooted **and** `$dude->getValueForCardEffect($game, $deed->ControllerId) <= N` (Cattle Market +value and Tusk opposing +5 count). Boot deed + dude via `EventCardBooted` (two `cardBooted`). Canonical: `_24121`. |
| **"Move your dude from this location to another location (without booting)"** (Noon) | Pattern B — via card effect, **not** Noon §4.6. One GameState: pick your dude at `Deed-{id}` **and** a destination. **"your dude"** = acting player's `ControllerId`. **"from this location"** = this seat only (do not invent nearby). **"another location"** = every other `getAllPlayLocations()` seat; adjacency does not matter. Include **already-booted** dudes (DT2e p. 21 Example 1). Unbooted dudes stay unbooted; `willBoot` is always false. Do **not** copy the Boot-as-effect unbooted gate (`_24121` / `_24123`) or §4.6 boot-as-move-cost. Boot the deed only (one `cardBooted`). After `moveCard`, notify `moveDude` and `refreshDeedControlAfterMove`. Canonical: `_24141`. Related move UX: Asakichi `_24015`, Mustang `_24155`. |
| **"Give a dude at this location +N or -N bullets"** (Noon modal) | Pattern B two-step modal (`4`+code / `5`+code) — filter to `Deed-{this->OwnerId}` (any controller), use `addTurnBulletsToDude` (`TurnBullets` + `EventCardBulletsChanged`) + hover `Condition` stamp + `dudeBulletsChanged` (`refreshTooltipForCard`). Canonical: `_24116`. |
| **"a nearby dude"** / **"at a nearby location"** | This deed's seat + adjacent locations (TS adjacent to in-town deeds/homes). Out of Town → adjacent to nothing. **"at a nearby location"** is the same Dude-seat filter, not the Shootout `"nearby deed"` check. Do **not** invent nearby when Text omits it. |
| **"If another [Keyword] is in play, this deed gets +N control"** | Pattern A — `getAbilityControlBonus` + enter/leave refresh. Canonical: `_24122`. |
| **"While you control [N+ cards], this deed gets +N production"** | Pattern A — `getAbilityProductionBonus` + `refreshDeedAbilityProduction` (chokes: build, control flip, goods attach/discard). Refresh folds timed production (`getTimedProductionModifier`) and queues `EventCardProductionChanged` on every `ModifiedProduction` delta; callers still send `deedProductionChanged` for the badge. Canonical: `_24117`. |
| **"When a shootout starts, boot this deed" / continuous deed cost modifier** | Pattern A — `handleEvent(EventShootoutStarted)` (`$event->world->queueEvent(EventCardBooted)`) + `Deed::getOtherPlayerDeedCostIncrease` (summed in `Deed::getEffectiveCost`, logged via `Deed::getCostIncreaseSources`, live hand overlay via `notifyAllPlayersHandCostsChanged`). Canonical: `_24124`. |
| **"Attach a [Goods] from your hand to your dude" (incl. Gadget inventing)** | Pattern B multi-step (`4`/`5`/`6`/`7`+code) — `_private` hand args (`getCardPropertiesInPlayerHand`), any controller dude ("your dude"), `getEligibleMadScientistsForPlayer($pid, false)` for Gadgets (DT2e p. 29), `startSkillPull` / `completeSkillPull`, shared Joker buttons. Canonical: `_24117`. |
| **"Dudes at this deed get +N value"** | Pattern A — `getValueBonusForDudesHere` + `ModifiedValue` on move. Canonical: `_24122`. |
| **"All dudes not controlled by this deed's controller have -N influence while unbooted at home"** | Pattern A — `getInfluenceBonusForDude` folded in `refreshDudeAttachmentBonuses` (`AppliedDeedInfluenceBonus`). **"at home"** = any `Home-*` (`isHomeLocation`), including an opponent's home. Deed booted still applies (trait while in play). Canonical: `_24110`. |
| **"The controller of this deed may discard one additional card each Nightfall"** | Pattern A — `Card::getNightfallDiscardAllowanceBonus` summed in `NightfallTrait::getNightfallDiscardAllowance` (base 1). Existing Nightfall UI already discards 0..allowance, so raising the allowance **is** the "may". Controller = `ControllerId`. Trait while in play (booted still applies). Announce at Nightfall begin from the card's `handleEvent(EventNightfallBegin)` with inject code and the **real** allowance. Canonical: `_24119`. |
| **"Spells played at this location have their cost reduced by N (minimum zero)"** | Pattern A — `Deed::getSpellCostReductionAtThisLocation` folded by `Spell::getEffectiveCostAtLocation` (floor 0). **"Played"** = DT2e 4.4 Learn a Spell at the dude's seat (`Deed-{id}`), not a cast skill test. `Spell::getEffectiveCost` is the cheapest attachable seat (hand overlay + `canLearnSpell`). Pay / select-dude use the chosen dude's location. Trait while in play (booted still applies). Canonical: `_24120`. |
| **"While …" / continuous on controller's dudes** | Pattern A — `handleEvent` / bonus hooks; prefer edges over per-tick spam. |
| **Private / Public / Out of Town / Rowdy / Ranch / …** | [keywords.md](keywords.md) — usually constructor Keywords only; framework already reads `hasKeyword`. Trait tags matter when Text says "another Ranch". |
| **Temporary Rowdy stamped by a Dude** | Not a deed ability — Ike `_24079` stamps Condition; see create-dude Pattern B. |

When in doubt: **rulebook first**, then mirror [references.md](references.md).

## Finish (short)

1. Each Text clause → exactly one pattern.
2. Constructor: Code/Number/Image match; Cost/Control/Production/Keywords/**Text** verified against **card JPG + DTDB**; `resetCard()`.
3. **Pattern B** Controller Noon: `IHasActions` + `Action_NNNNN`; Actin' dispatch in `transitionToChosenNoonAction`; hub keys on High Noon **and** Actin choose. Skip `__wakeup` while pre-production.
4. **Pattern A** continuous CP / value / influence / Nightfall discard / location spell cost: override the matching hook only — do not invent parallel listeners or a Nightfall Action; reuse enter/leave + `moveCard` + boot chokes, Nightfall's live allowance query, or Learn a Spell location cost ([pattern-a.md](pattern-a.md)).
5. **Printed React:** `IHasReacts` + `React_NNNNN`; queue `createReactionTransitionEvent` with `contextId`; reuse the existing `playerReaction` hub — no Actin' keys, no card GameState ([pattern-react.md](pattern-react.md)).
6. `Deed::getPropertyArray` already exposes Actions when `IHasActions` and Reacts when `IHasReacts` — do not bypass hover Used. Hover `available` is `!Used`, not eligibility.
7. States + JS: Pattern B uses `.dt2` layers per [wiring.md](wiring.md). Printed React uses core `playerReaction` (`resolvePlayerReactionArgs` + `bga.statusBar.setTitle`).
8. Boot cost → `EventCardBooted` only (no duplicate generic "boots" message notify).
9. Regression `tests/regression/<expansion>/_NNNNN_Test.php` + `php tests/run.php` (+ `States_Integrity_Test` when new state ids). Pattern A: two-of-same keyword, build `ModifiedControl`, value enter/leave + cause log; Hustings-style: home/boot/controller/leave/flip + 3-player stack; Killer Bunnies-style: controller allowance, booted still applies, hand silent, flip, leave, 3-player stack, discard 0..allowance, Nightfall-begin log; Mount Moriah-style: seat vs home/TS, min zero, booted deed, hand silent, learn pay at seat vs home, stash below printed, select-dude affordability, overlay on move/boot, control flip, 3-player seats independent; Nickel Night Inn-style: nearby incl. TS / own Home vs opponent Home, value cap via `getValueForCardEffect` (Tusk opposing + Cattle Market seat), skip already-booted, two `cardBooted`; Railroad Station-style: your dude here including booted, opponent dude here / your dude elsewhere rejected, destinations any other play location with `willBoot` false, unbooted stays unbooted, already-booted stays booted, one `cardBooted`, control flip; Gazette-style: opposing vs own increase, decrease silent, booted/hand silent, Use vs Pass, Nightfall Used, DB-reload prompt/payout (`contextId`), Noon hub jump + resume, 3-player both copies queue; Orphanage-style: 2+ vs 1 CP, opponent deeds, Condition + stacks, `EventCardControlChanged` + `EventCardProductionChanged`, Ranch/Horse refresh does not wipe timed ±, Production payout still sees +2, Production-end restore, Nightfall keeps the effect, per-deed apply + expiry logs.
10. Journal under `.cursor/journal/` (WHYs — especially nearby-or-not, nearby location vs nearby deed, value-for-card-effect, Boot-as-effect unbooted gate, via-effect move vs §4.6 / booted dude legal, "from this location" vs nearby, multi-step Back, street Actin' discovery, Ranch "another", ModifiedValue source log, Hustings "at home" / persistDudeBooted, Killer Bunnies query-not-cache / Card hook, Mount Moriah cheapest-seat overlay / location pay, React `contextId` vs composite stash, `alwaysMergePrivate` args, `setTitle` vs `updatePageTitle`, Orphanage snapshot / stacks vs unique Condition / timed fold vs one-shot Modified* / Production-end not Nightfall / per-deed apply+expiry log).

**Deep checklist:** [checklist.md](checklist.md)
