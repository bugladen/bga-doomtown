---
name: create-good
description: >-
  Implement or finish a Doomtown Goods card (modules/php/cards/<expansion>/_NNNNN.php
  extending Goods — Weapon, Horse, Attire, Sidekick, Gadget, Mystical, Improvement).
  Use when the user asks to implement, finish, scaffold, or wire up a Good / Goods
  card, or references a stub whose class extends Goods (e.g. "finish _24153",
  "implement Faithful Hound", "implement Shotgun", "implement Winchester",
  "wire this Shootout Boot goods").
  Covers combat stat bonuses (Stud/Bonus/Draw, Bullets/Influence/Control),
  conditional Stud / bullet shutoff (Bowie Knife), influence-reduction immunity
  via eventCheck (Fancy New Hat), attach-from-hand as a Shootout
  play, attach & trade rules, Shootout/Noon/React Actions on attached Goods, pulls
  & Jokers with pre-pull target logging, Shootout Boot ace by value vs bullet
  rating (Shotgun), Shootout Boot host +1 / Stud until shootout end (Winchester),
  shootout panel attachment / opposing-dude selection,
  discarding attached Goods + host stat refresh, draw-hand Cheatin' Resolutions
  that also work in Gamblin' (Quickdraw Handgun), and regression tests under
  tests/regression/<expansion>/.
---

# Creating a Good

Goods are player-deck attachments (`extends Goods`) with a **Cost**, a poker face (**Suit** / **Rank** / **Value**), optional printed combat/stat modifiers (**Bullets**, **Influence**, **Control**, **Shooter**), **Keywords** (`Weapon`, `Horse`, `Attire`, `Sidekick`, `Gadget N`, `Mystical`, `Improvement`, `Unique`, …), and optional passive/forced traits or **Noon / Shootout / React** abilities. Most Goods attach to a Dude under `Dude-{id}` (Improvements attach to deeds).

## How to use this skill (progressive disclosure)

1. Confirm the stub `extends Goods` (not `Dude` / `Deed` / `Spell` / `Outfit` / `Action`).
2. Read the printed **Text** and **Keywords** against [`misc/Assets/rulebook.txt`](../../../misc/Assets/rulebook.txt) first (PDF if ambiguous). Verify Cost / Suit / Rank / Bullets / Influence / Control / Shooter / Keywords against the card JPG under `misc/Assets/jpg/image_store/`.
3. Classify each Text clause with **Pick the Right Ability Shape** below.
4. **Read only the companion files that match** — do not load every pattern file.
5. Mirror a code exemplar from [references.md](references.md) rather than inventing.
6. Before finishing, run [checklist.md](checklist.md).

### Companion files

| File | Read when |
|---|---|
| [keywords.md](keywords.md) | `Weapon` / `Horse` / `Attire` / `Sidekick` / `Gadget N` / `Mystical` / `Improvement` / `Unique`; copy limits, Trade Goods, Inventing |
| [pattern-a.md](pattern-a.md) | Printed combat stats (`Stud`/`Bonus`/`Draw`, `Bullets`/`Influence`/`Control`), conditional Stud / bullet shutoff (`_24149`), `canBeTraded()`, passive/forced `handleEvent` traits, immunities / `eventCheck` vetoes (`_24179`) |
| [pattern-b.md](pattern-b.md) | `<b>Shootout…</b>` / `<b>Noon…</b>` / `<b>React…</b>` / `<b>Resolution…</b>` / `<b>Cheatin' Resolution…</b>` player-choice abilities on Goods, attach-from-hand as a Shootout play (`_24149`), pulls & Jokers, boot-vs-discard choices (canonical `_24153`), Shootout Boot ace by value vs bullet rating (`_24151`), Shootout Boot host +1 / Stud (`_24160`), draw-hand exchange / "considered legal" (`_24165`) |
| [wiring.md](wiring.md) | Shootout, Resolution, Gamblin' Cheatin', & Noon hubs, `Dude-{id}` scanner, `World::buildWorld` attachment load, influence-reduction `eventCheck`, hand-Goods Shootout scanner, `CHOSEN_ACTION` multi-copy lookup, shootout panel attach / dude selection, discard cleanup, FakeGame, tests |
| [references.md](references.md) | card id → what it demonstrates |
| [checklist.md](checklist.md) | full finish / regression checklist |

> **Sibling skills:** [`create-spell`](../create-spell/SKILL.md) for `Dude-{id}` attachment casting/skill tests. [`create-dude`](../create-dude/SKILL.md) for host-dude stats, Reacts (`React_NNNNN`), and posse rules. [`create-deed`](../create-deed/SKILL.md) for Noon Actin' modal steps, Gadget-via-card-effect inventing (`_24117`), and the shared `playerReaction` React hub ([pattern-react](../create-deed/pattern-react.md)). [`create-action`](../create-action/SKILL.md) for hand Action cards. [`doomtown-bga`](../doomtown-bga/SKILL.md) for BGA architecture. Do **not** treat 7s `FactionAttachment` rules (WealthCost / Parry / Thrust / Offhand) as Doomtown rules — only progressive-disclosure layout and BGA wiring habits.

## Naming (card catalog exception)

Printed cards keep **`_NNNNN.php`** / `class _NNNNN` and `Action_NNNNN.php` because `DeckTrait::getCardClassName` maps codes → `cards\{set}\_{code}`.

- Card: `modules/php/cards/dt2/_24153.php` → `class _24153`
- Action: `modules/php/cards/dt2/actions/Action_24153.php`
- **React (when the Good prints a React):** `modules/php/cards/dt2/reacts/React_NNNNN.php` via `IHasReacts` + `ReactTrait` — never put React resolve on the Goods class or as `Action_NNNNN`. Any-phase: shared `playerReaction` hub ([create-deed pattern-react](../create-deed/pattern-react.md)).
- GameState: `modules/php/States/dt2/State_shootout24153.php` (Pascal `State_*` prefix; `40NNNNN`)
- Sub-steps: `State_shootout24153Joker.php` (`50NNNNN`), `State_shootout24153Choice.php` (`60NNNNN`)
- Test: `tests/regression/dt2/_24153_Test.php`

New **framework** classes stay Pascal Case (`Goods.php`, `CardAction.php`, `CardReact.php`). See `.cursor/rules/pascal-case-names.mdc`.

**Actions / Reacts / JS / notifs use the card number, never the title** (`actConfirm24153`, `act24153Boot`, `showShootout24153` — not `FaithfulHound`). See `.cursor/rules/card-number-identifiers.mdc`.

## Base Anatomy

```php
namespace Bga\Games\doomtown\cards\dt2;

use Bga\Games\doomtown\cards\Goods;

class _NNNNN extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = 'NNNNN';
        $this->Title = clienttranslate('...');
        $this->Gang = clienttranslate('Neutral');   // most goods are Neutral
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = NN;
        $this->Quantity = 2;
        $this->Text = clienttranslate('...');
        $this->Flavor = clienttranslate('...');
        $this->Keywords = [
            clienttranslate('Sidekick'),            // Weapon / Horse / Attire / Gadget N / Mystical / Improvement / Unique
        ];
        $this->Illustrator = '...';
        $this->Image = 'NNNNN.jpg';
        $this->Suit = clienttranslate('Hearts');    // Spades / Hearts / Diams / Clubs
        $this->Rank = 4;                            // 1–13
        $this->Value = 'Hearts4';
        $this->Cost = 2;
        $this->Bullets = null;                      // null when none; 0 for Stud +0 (e.g. Pearl-Handled Revolver)
        $this->Influence = null;                    // null when none; int bonus otherwise
        $this->Control = null;                      // null when none; int bonus otherwise
        $this->Shooter = '';                        // '' | 'Stud' | 'Bonus' | 'Draw'

        $this->resetCard();
    }
}
```

Field notes:

- **`Bullets` / `Influence` / `Control` / `Shooter`** — `Goods::getPropertyArray` re-reads printed stats via `printedCombatStats()`. `LocationTrait::refreshDudeAttachmentBonuses` folds **effective** attach stats (`getEffectiveBullets` / default printed `Bullets`) onto the host Dude (`ModifiedBullets`, `ModifiedInfluence`, `ModifiedControl`, floored at 0) and persists `ModifiedShooter` (queuing `EventCardBulletTypeChanged` on `Draw` ↔ `Stud` transitions, `shootoutOnly` false). `LocationTrait::getDudeAttachmentBulletType()` computes printed `Shooter` + attached Goods whose **effective** shooter is `Stud`/`Draw` (ignoring `Bonus`/empty). Board seats and Dude hover read `Dude::getPropertyArray()['shooter']` = `ShootoutTrait::getDudeCurrentBulletType()` (posse all-Draw, Stud-until-end, else attachment type). Do **not** persist a shootout Stud/Draw override into `ModifiedShooter`.
- **`Rank` / `ModifiedValue`** — poker face value (A=1…K=13). Gameplay value checks on **Goods** (e.g. Faithful Hound comparing pull vs target goods value) read `$goods->ModifiedValue > 0 ? (int) $goods->ModifiedValue : (int) ($goods->Rank ?? 0)`. Gameplay value checks on **Dudes** for an opposing card effect read `$dude->getValueForCardEffect($game, $effectControllerId)` so Tusk `_24154` applies.
- **`ModifiedBullets`** — a Dude's current bullet rating ("number of bullets", DT2e grit). After attach, this already includes the Good's own `+N`. Shotgun `_24151` compares target value to host `ModifiedBullets`, not printed `Bullets`.
- **`Location` in play** — attached to a Dude under `Dude-{dudeId}` (same stack as non-Totem Spells). Improvements attach to deeds. `World::buildWorld()` loads those `Dude-{id}` stacks so `eventCheck` / NightfallRefresh see attached Goods on a fresh BGA request.
- **`resetCard()`** after printed fields (and after `$this->Actions = [...]` when implementing `IHasActions`).
- **Verify Title / Cost / Suit / Rank / Stats / Keywords / Text against card JPG** before shipping.
- All player-facing strings: `clienttranslate(...)`. Log card names use `$card->getInjectCode()` — see `.cursor/rules/game-log-card-inject.mdc`.

### Attach & trade lifecycle (framework — already shipped)

- **High Noon 4.2 Buy Goods**: pays GR and attaches non-Gadget, non-Improvement Goods to an unbooted controlled Dude at a controlled location (`Unique` checks). DT2e also limits one `Weapon`, one `Horse`, and one `Attire` per Dude — **4.2 does not currently enforce those three limits**. A card-effect attach (Bowie Knife `_24149` Shootout play) must check `LocationTrait::dudeHasAttachedKeyword()` itself.
- **High Noon 4.3 Trade Goods**: moves tradable Goods between controlled Dudes (`Goods::canBeTraded()` defaults to `true`; override to `false` for "cannot be traded" cards).
- **Inventing Gadgets (DT2e p. 29)**: `Gadget N` Goods cannot be bought via 4.2 — they route through `actInventGadget` (or card effects like Long Strides Ranch `_24117`) using `startSkillPull` (`Mad Scientist`). Once in play, Gadgets behave like normal Goods.
- **Sidekick casualties**: `ShootoutTrait` already allows discarding a `Sidekick` Goods attached to a posse Dude to cover 1 casualty (`discardSidekickAsCasualty`).

## Pick the Right Ability Shape

| Card phrase | Pattern |
|---|---|
| **Stats / Keywords / "This dude is a stud" only** | Constructor fields (`Bullets`, `Influence`, `Control`, `Shooter = clienttranslate('Stud')`) + [keywords.md](keywords.md) / [pattern-a.md](pattern-a.md). Canonical: `_24156`. |
| **"This dude is a stud" + blue/Bonus bullet, or Stud/bullets that can shut off** | Keep printed `Shooter = Bonus` when the art is a blue +N. Override `getEffectiveBullets` / `getEffectiveShooter` / `hasConditionalAttachmentStats` — [pattern-a.md](pattern-a.md). Canonical: `_24149`. Rapier `_24174` is the same shutoff without Stud. |
| **"This dude gets +N value"** | Override `Goods::getHostValueBonus(): int` — folded by `refreshDudeAttachmentBonuses()` via `Dude::AppliedAttachmentValueBonus` + `EventCardValueChanged` ([pattern-a.md](pattern-a.md)). Canonical: `_24145`. Rapier `_24174` is `+1` plus the `_24149` bullet shutoff. |
| **"This dude gets +N value for the purpose of opposing card effects"** | Override `Goods::getHostValueBonusForOpposingEffects(): int` — queried by `Dude::getValueForCardEffect($game, $effectControllerId)` and `Dude::getGrit($game, $effectControllerId)` without altering `ModifiedValue` ([pattern-a.md](pattern-a.md)). Canonical: `_24154`. |
| **"After this card enters play, …"** (e.g. draw a card) | `handleEvent(Event $event)` for `EventCardEnteredPlay` (`attachGoodsToDude` / `raiseCardEnteredPlayEvent` after `attachGoods` notify); private `drawCard` log + public `message` + `notifyPlayerDeckCount` ([pattern-a.md](pattern-a.md)). Canonical: `_24154`. |
| **"This card cannot be traded"** | Override `canBeTraded(): bool { return false; }` — [pattern-a.md](pattern-a.md). |
| **Passive / Forced / "While attached…"** | [pattern-a.md](pattern-a.md) — `handleEvent` or framework hook. |
| **"This dude's influence cannot be reduced by other players' abilities"** (immunity / veto) | [pattern-a.md](pattern-a.md) — `eventCheck` on a typed *Reducing* event; do **not** undo `EventCardInfluenceChanged` after the fact. Canonical: `_24179`. |
| **`<b>Shootout, Boot:</b>` / `<b>Shootout:</b>`** | [pattern-b.md](pattern-b.md) — `IHasActions` + `Action_NNNNN` (`isShootoutAction() === true`), `SHOOTOUT_PLAYS` transition, `advanceShootoutPlaysAfterPlay`. Pull / opposing Goods: canonical `_24153`. No-pull opposing Dude: canonical `_24151`. Confirm-only host +1 / Stud: canonical `_24160`. |
| **"Boot this dude to give them +N bullets and make them a stud"** | [pattern-b.md](pattern-b.md) — second boot cost on the host (booted host illegal); `addShootoutBulletsToDude` + `markDudeStudUntilShootoutEnd`; duration = end of shootout. Canonical: `_24160`. |
| **"You may attach this card … as a Shootout play"** | [pattern-b.md](pattern-b.md) — play the Goods **from hand**, not an in-play ability. Narrow `getHandGoodsWithActionsForPlayer` scanner; do **not** widen `getHandCardsWithActionsForPlayer` (Action cards only). Do **not** mark Used. Canonical: `_24149`. |
| **`<b>Resolution…</b>`** | [pattern-b.md](pattern-b.md) + [wiring.md](wiring.md) — `isResolutionAction() === true`; shootout Resolution hub only. Canonical: `_24162`. |
| **`<b>Cheatin' Resolution…</b>` that requires a shootout / posse / shooter** | Same Resolution hub and one-per-cheatin'-opponent limit. Canonical: `_24162`. |
| **`<b>Cheatin' Resolution…</b>` whose text works on any draw hand** (Lowball included) | [pattern-b.md](pattern-b.md) + [wiring.md](wiring.md) — also offer it on the Gamblin' Cheatin' Resolution hub. Host need not be in a posse. Canonical: `_24165`. |
| **"exchange draw hands"** / **"Your new hand is considered legal"** | [pattern-b.md](pattern-b.md) — `exchangeDrawHands()`; leave player-keyed hand-rank deltas alone; discard returns cards to their **owner**. Canonical: `_24165`. |
| **"This dude joins your posse *(moving if necessary)*"** | [pattern-b.md](pattern-b.md) — available from **anywhere in play** (DT2e p. 24) when host not in posse; use `ShootoutTrait::joinDudeToPosseByAbility()`. Canonical: `_24145`. |
| **`<b>Noon, Boot:</b>` / `<b>Noon:</b>`** | [pattern-b.md](pattern-b.md) + [wiring.md](wiring.md) — `IHasActions` + `Action_NNNNN` on Actin' hub (`transitionToChosenNoonAction`, `HIGH_NOON_NNNNN`). Canonical: `_24155`. |
| **"Move this dude *(without booting)*"** (via card effect) | [pattern-b.md](pattern-b.md) — DT2e p. 21 Example 1: works **even if host Dude is already booted**, never boots an unbooted host, preserves booted state, calls `refreshDeedControlAfterMove`. Canonical: `_24155`. |
| **`<b>React…</b>`** | `IHasReacts` + `reacts/React_NNNNN.php` — never methods on the Goods class or as `Action_NNNNN`. Any-phase: shared `playerReaction` hub + `CardReact` breadcrumb ([create-deed pattern-react](../create-deed/pattern-react.md)). |
| **"Pull. If the pull is lower/higher than…"** | [pattern-b.md](pattern-b.md) — **log description + target value immediately before `startPull()`** (`.cursor/rules/pull-pre-log.mdc`), Joker `50NNNNN` state (`finishPull` aces Jokers). Canonical: `_24153`. |
| **"Target a goods in the opposing posse"** | [pattern-b.md](pattern-b.md) + [wiring.md](wiring.md) — filter `getOpposingPosseDudeIds` → `getCardsAttachedToDude` → `instanceof Goods` (exclude Spells); panel-only JS selection on `#dt-shootout-attach-{id}` with auto-splay. Canonical: `_24153`. |
| **"Ace an opposing dude"** / **"value lower than this dude's bullet rating"** | [pattern-b.md](pattern-b.md) — opposing posse dudes; `getValueForCardEffect` strictly lower than host `ModifiedBullets`; Tusk counts; `aceOpposingDudeByAbility`; last opposing dude ends the shootout. Canonical: `_24151`. |
| **"You may discard [this] to discard [target] instead"** | [pattern-b.md](pattern-b.md) — `60NNNNN` choice state entered only when pull/condition succeeded; `EventCardDiscardedFromPlay` + `refreshDudeAttachmentBonuses` on former hosts + `notifyPosseSync()`. Canonical: `_24153`. |

When in doubt: **rulebook first**, then mirror [references.md](references.md).

## Finish (short)

1. Each Text clause → exactly one pattern.
2. Constructor: Code/Number/Image/Cost/Rank/Stats/Keywords verified against **card JPG**; `resetCard()`.
3. Actions: in-play Shootout/Noon abilities call `parent::isAvailableToPlayer($playerId, $game)` (in-play gate), check the Good unbooted when Boot is a printed cost, host Dude + posse/location + legal targets; unique state IDs (`40`/`50`/`60`+code). A printed Boot on the Good does **not** require an unbooted host (`_24151`, `_24153`). If the text also says **"Boot this dude"**, the host **must** be unbooted (`_24160`). A printed **attach-from-hand Shootout play** skips that parent gate, requires the Goods in `Hand-{id}`, and stays unavailable once attached.
4. Pulls: log description + target value **immediately before** `startPull()` / `startSkillPull()` (`.cursor/rules/pull-pre-log.mdc`); handle Joker state; `finishPull`.
5. Mark Used via `setUsed($game, true)` + `runEvents(true)` on success and fail (unless the Goods itself left play). Playing a Goods from hand as a Shootout play is not a once-per-turn in-play ability — do not mark Used.
6. Discarding attached Goods: `EventCardDiscardedFromPlay` + `refreshDudeAttachmentBonuses` on former host Dude(s) + `notifyPosseSync()` in shootouts.
7. Regression `tests/regression/<expansion>/_NNNNN_Test.php` + `php tests/run.php` (incl. `States_Integrity_Test`).
8. Journal under `.cursor/journal/` (WHYs of non-obvious choices).

**Deep checklist:** [checklist.md](checklist.md)
