---
name: create-dude
description: >-
  Implement or finish a Doomtown Dude card (modules/php/cards/<expansion>/_NNNNN.php
  extending Dude). Use when the user asks to implement, finish, scaffold, or wire up
  a Dude, or references a stub whose class extends Dude (e.g. "finish _24095",
  "implement Mahogany Jackson", "wire Whenever joins a posse", "Dave React after Hex").
  Covers forced/passive handleEvent traits, posse-join events, post-cast Reacts
  (IHasReacts + React_NNNNN, EventHexCastResolved) and any-phase Reacts on the
  shared playerReaction hub, Stud/Draw round effects, loaded
  keywords (Kung Fu, Gadget, skills), Noon Actin' (self / deed / Conditions),
  temporary Rowdy-style stamps, temporary location-bounded control (TurnControl),
  per-dude bullets-for-deed-control (not Rowdy) + board reminder, confirm-only
  Shootout Stud, Repeat & once-per-shootout abilities, shootout-duration bullet
  bonuses (ShootoutBullets), casualty-ace remaining reduction (Take Your Lumps
  hook, not EventDudeAced), deck mill helpers, Dude-printed Noon Jobs (in-play
  Job entry, auto-mark, ace on success), "costs N less" cost modifiers + hand
  cost overlay, Wanted/bounty events, board-reading continuous bullet bonuses
  (highest skill rating in play), granted keywords (EventDudeKeywordChanged),
  attachment-keyed While bonuses (Mystical goods +influence, Melee Weapon → Stud),
  Shootout pick of an opposing wanted dude + shootout-duration −N bullets (_24076),
  optional cheatin'-reveal traits that discard from the play hand (_24066),
  shootout-reveal hand-rank raises whose own-hand legality only upgrades the
  amount (_24067),
  posse-join pay-or-discard choices that must hop after skipTransitions (_24093),
  and regression tests under tests/regression/<expansion>/.
---

# Creating a Dude

Dudes are recruitable / starting-gang characters with **Bullets**, **Influence**, **Upkeep**, **Shooter** (Stud/Draw), and a poker face (**Suit** / **Rank** / **Value**). Printed abilities use World events and (later) Actions — not 7s Character / Leader recipes.

## How to use this skill (progressive disclosure)

1. Confirm the stub `extends Dude` (not `Outfit` / `Deed` / `Goods` / `Spell`).
2. Read the printed **Text** and **Keywords** against [`misc/Assets/rulebook.txt`](../../../misc/Assets/rulebook.txt) first (PDF if ambiguous). Verify stats against the card JPG under `misc/Assets/…` — **do not trust the stub or a first full-card glance**. Zoom/crop the left stat column and bottom corners; cross-check [dtdb.co](https://dtdb.co) (`Dude • Draw N` = Shooter + bullet rating). Flavor OCR often swaps a letter (`here` / `her`). See Base Anatomy § DT2 dude layout.
3. Classify each Text clause with **Pick the Right Ability Shape** below.
4. **Read only the companion files that match** — do not load every pattern file.
5. Mirror a code exemplar from [references.md](references.md) rather than inventing.
6. Before finishing, run [checklist.md](checklist.md).

### Companion files

| File | Read when |
|---|---|
| [pattern-a.md](pattern-a.md) | Passive / Forced / `handleEvent` **or** Dude hooks folded into framework math (posse join, While…, When…, casualty-ace bonus, **React after Hex cast**, **optional cheatin'-reveal trait** `_24066`, **shootout-reveal hand-rank raise** `_24077` / `_24067`, **posse-join pay-or-discard** `_24093`) |
| [pattern-b.md](pattern-b.md) | `<b>Noon…</b>` / `<b>Shootout…</b>` / `<b>Resolution…</b>` player-choice Actions (hub plays); **`Repeat` / once-per-shootout** (`_24071`); **shootout-duration bullets** (`ShootoutBullets`); **Shootout pick of an opposing wanted dude** (`_24076`); timed Conditions; **temporary control** (`TurnControl`); confirm-only Shootout Stud (`_24094`) |
| [pattern-c.md](pattern-c.md) | **Noon Job printed on the Dude** (in-play Job, auto-mark/tie, ace mark), **"costs N less"** cost modifiers + hand overlay, **Wanted / bounty** events (Jessica `_24090`) |
| [keywords.md](keywords.md) | Loaded keywords (Kung Fu, Gadget, Harrowed, skills, …) |
| [wiring.md](wiring.md) | Join / Hex-cast events, mill helper, Stud/Draw panel notifs, JS, tests |
| [references.md](references.md) | card id → what it demonstrates |
| [checklist.md](checklist.md) | full finish / regression checklist |

> **Rulebook-first reminders:** from `_24090` — § Jobs (leader/mark/posse steps; posse goes home **only on success**), § Bounty & Wanted (who claims bounty), keyword text. From `_24081` — Nightfall §6 ends until-EOT effects (including Noon abilities); deed **owner** ≠ **controller** ("a deed you do not own" = `OwnerId`). From `_24076` — § Shootout Plays: a dude must be **present in the shootout** to use its Shootout ability **and** to be targeted; Shootout effects last **until the end of the shootout**. From `_24066` — Traits are plain text (no bold timing); Gamblin' cheatin' traits fire unless the text requires a shootout / posse / shooter; **"you may"** traits are optional; traits are **not** once-per-turn abilities. From `_24067` — the cheatin' trigger is the **opponent's** draw hand (`EventCheatinHand.playerId`); the controller's hand is only for "yours is legal" / "instead" amount. From `_24093` — traits cannot be ignored; **"or"** is a real choice when both sides are legal; a shootout ends **as soon as** a posse is empty (do not continue to Choose Your Shooters). Classify "opposing" via `.cursor/rules/opposing-keyword.mdc` (outside a shootout = any opponent-controlled dude; **in a shootout** = opposing posse).

> **Sibling skills:** [`create-outfit`](../create-outfit/SKILL.md) for Outfit Actin' / Nightfall / Conditions (reuse Action + GameState habits when a Dude gets a Noon Action). [`create-deed`](../create-deed/SKILL.md) for Deeds / Controller Noon locations. [`create-action`](../create-action/SKILL.md) for hand **Action cards** / Noon Jobs (`extends Action`, Mugging `_24216`). [`create-spell`](../create-spell/SKILL.md) for Hex / Miracle / Spirit casts (skill tests, Shootout Action hub). [`doomtown-bga`](../doomtown-bga/SKILL.md) for BGA architecture. Do **not** treat 7s `create-character` ability tables as Doomtown rules — only progressive-disclosure *layout* and BGA wiring habits.

## Naming (card catalog exception)

Printed cards keep **`_NNNNN.php`** / `class _NNNNN` because `DeckTrait::getCardClassName` maps codes → `cards\{set}\_{code}`.

- Card: `modules/php/cards/dt2/_24095.php` → `class _24095`
- Action (when needed): `modules/php/cards/dt2/actions/Action_NNNNN.php`
- **React (when needed): `modules/php/cards/dt2/reacts/React_NNNNN.php`** — never put printed React resolve/`handleEvent` on the Dude class (7s `Reaction_*` exemplar; Doomtown text = React). Shootout Hex after-cast still uses Dave `_24086`. Any-phase React uses the shared `playerReaction` hub ([`create-deed` pattern-react](../create-deed/pattern-react.md), canonical `_24126`).
- GameState (when needed): `modules/php/States/dt2/State_*.php` (Pascal `State_*` prefix)
- Test: `tests/regression/dt2/_24095_Test.php`

New **framework** classes stay Pascal Case (`Dude.php`, `EventDudeJoinedPosse.php`, `CardReact.php`). See `.cursor/rules/pascal-case-names.mdc`.

**Actions / Reacts / JS / notifs use the card number, never the title** (`actConfirm24086`, not `actConfirmDaveGormanReact`). Later expansions reprint names. See `.cursor/rules/card-number-identifiers.mdc`.

## Base Anatomy

```php
namespace Bga\Games\doomtown\cards\dt2;

use Bga\Games\doomtown\cards\Dude;

class _NNNNN extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = 'NNNNN';
        $this->Title = clienttranslate('...');
        $this->Gang = clienttranslate('...');       // Law Dogs / Neutral / …
        $this->GangCode = '...';                     // lawdogs / neutral / …
        $this->GangLetter = 'x';                     // or '-' for Neutral
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = NN;                         // matches filename
        $this->Quantity = 2;
        $this->Text = clienttranslate('...');
        $this->Flavor = clienttranslate('...');
        $this->Keywords = [
            // clienttranslate('Kung Fu 1'),
        ];
        $this->Illustrator = '...';
        $this->Image = 'NNNNN.jpg';
        $this->Suit = clienttranslate('Spades');    // Spades / Hearts / Diams / Clubs
        $this->Rank = 5;                            // 1–13 (A=1, J=11, Q=12, K=13)
        $this->Value = 'Spades5';                    // Suit + Rank token
        $this->Cost = 4;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');   // Stud | Draw
        // $this->Control = 0;                      // rare on dudes; usually 0

        $this->resetCard();                         // syncs Modified*
    }
}
```

Field notes:

- **`resetCard()`** syncs `ModifiedBullets` / `ModifiedInfluence` / `ModifiedControl` / `ModifiedUpkeep` and clears `Bounty`.
- **`Control` / `BonusControl`** — printed Control is rare; permanent CP from effects uses **`BonusControl`** (same as Outfit Pattern B). See create-outfit.
- **`Bounty`** — Wanted while > 0; mutate + `dudeBountyChanged` (create-outfit `_24009`).
- **`getInPlayValue()`** / **`ModifiedValue`** — current value (Kung Fu folded at `resetCard`; location bonuses via refresh). Use for pulls / Techniques / grit — not the poker-face Rank in a draw hand.
- **Verify Title / stats / Text / Keywords / Flavor against card art** before shipping. Stubs are often wrong (Hattie `_24076` stub: Spades 12 / Draw / bullets mixed). A full JPG read can also miss a `1` as `0` — crop the left column.

### DT2 dude layout (JPG)

Left column, top to bottom: **poker rank + suit**, **bullet rating** (brass bullet = Draw, silver = Stud), **influence** (red chip), then the **control star**. Bottom-left circle = **Cost**. Bottom-right circle = **Upkeep**. Poker **value** in this codebase is the rank (`Queen` = 12, token `Clubs12`), not a separate printed number.
- All player-facing strings: `clienttranslate(...)`. Log card names use `$card->getInjectCode()` — see `.cursor/rules/game-log-card-inject.mdc`.

### Dude location lifecycle

- Starting gang: chosen in setup → `Home-{playerId}`.
- Recruited: High Noon 4.1 → home unbooted (Gadgets need invent — see [keywords.md](keywords.md)).
- Moves: Noon move / call-out / posse join / jobs → Town Square, street deeds, `Deed-{id}`, home.
- Leave play: discard pile or Boot Hill (ace); clear pending Conditions / stashed ids on discard/ace events.

## Pick the Right Ability Shape

| Card phrase | Pattern |
|---|---|
| **Stats / Keywords / flavor only** (empty or flavor Text) | Constructor fields + [keywords.md](keywords.md). |
| **"Whenever / When … joins a posse"** | Pattern A — `EventDudeJoinedPosse` + `handleEvent`. Reference: `_24095`. If the join effect needs a **player choice**, enqueue and hop after the drain — see the pay-or-discard row. |
| **"If your opponent in …'s shootout reveals a cheatin' hand …"** (forced, shootout-scoped) | Pattern A — `EventCheatinHand` + `handleEvent` (`stShootoutReveal` queues it *after* `clearShootoutHandRankMods()`). Trigger gates: `$event->playerId !== controller` + `isDudeInPlayerPosse` + `getShootoutOpponentId`. Read the **controller's** hand only when the text mentions "yours is legal" / "instead". Canonical Bass: `_24077` (legal own hand required, always +1). Amount-upgrade variant Tommy: `_24067` (+1 even if own hand is cheatin'; **+2 instead** if own hand is legal — not +1 then +2). See [pattern-a.md](pattern-a.md). |
| **"Whenever an opponent reveals a cheatin' hand and yours is legal, you may …"** (optional trait, no shootout/posse wording) | Pattern A — same `EventCheatinHand`, **no** posse gate. Fires on Lowball **and** shootout. Enqueue; do not auto-resolve. Snapshot Lowball legality before hands discard. Confirm/decline GameState; **do not** mark Used. Discard is from the **play hand**. Canonical: `_24066` — see [pattern-a.md](pattern-a.md) § Philip. |
| **"When … joins a mark's posse / opposing a job"** | Pattern A — same event; gate on `side === 'mark'` (opposing job posse + call-out mark's posse; leader never). Jobs already fire `context: 'job'`. "Becomes a stud … until end of shootout" → `SHOOTOUT_STUD_UNTIL_END` + hover Condition + board icon + `actLeaveJobPosse` undo. Canonical: `_24103` — see [pattern-a.md](pattern-a.md) § Jacqueline. |
| **"While … in a shootout / in a posse"** continuous | Pattern A — listen for join/leave/end shootout events; prefer edge transitions over recompute spam. |
| **"While … has a control point / bounty ≥ N → +N influence/bullets"** | Pattern A — override `Dude::getAbilityInfluenceBonus(Game $game)` / `getAbilityBulletBonus(Game $game)`; fold into `refreshDudeAttachmentBonuses`. Canonical: `_24082`. Do **not** use a 7s flag ±N alone — refresh would wipe it. |
| **"While … has a Mystical goods → +N influence"** | Pattern A — same influence hook, but scan `getGoodsAttachedToDude` (spells on `Dude-{id}` are **not** goods). Canonical: `_24070`. See [pattern-a.md](pattern-a.md) § Erik. |
| **"While … has a Melee Weapon, he is a stud"** (continuous, not shootout-only) | Pattern A — override `Dude::getAbilityShooterOverride(Game $game)`; fold into `getDudeAttachmentBulletType` **after** goods Stud/Draw. Board seats **do** show Stud (same as Pearl-Handled Revolver). **Not** `SHOOTOUT_STUD_UNTIL_END`. Canonical: `_24070`. |
| **"gets a bullet bonus equal to the highest … skill rating in play"** | Pattern A — `getAbilityBulletBonus(Game $game)` reads the board (`getHighestSkillRatingInPlay`). Refresh other in-play dudes on the `moveCard` in-play edge. Mid-play keyword grants: `grantKeywordToDude` → `EventDudeKeywordChanged`, and the Dude's `handleEvent` refolds. Canonical: `_24045`. See [pattern-a.md](pattern-a.md) § Bobo. |
| **"uses his bullet rating to determine control … instead of influence"** (this Dude only) | Pattern A — override `Dude::contributesBulletsToDeedControl`; fold into `getControlContestTotalsAtDeed`. Board reminder = props + client location gate + `dudeBulletsForControlChanged` via `moveCard` — **not** a Condition / not deed Rowdy. Canonical: `_24094`. |
| **"When you ace … to cover casualties … reduce remaining by N"** | Pattern A **hook** (not `handleEvent`) — override `Dude::getCasualtyAceRemainingReduction`; Take Your Lumps ace path only (not ability-aces / Job aces). Fold `aceBonus` into coverage / allowed modes: **base** ace must fit entirely, bonus may **partial-fill**. Canonical: `_24042`. Do **not** use `EventDudeAced` — legality needs the bonus before the click. |
| **"gain N ghost rock" / "discard top N of your deck"** forced | Pattern A — card-local effect (7s Corncob); use `addGhostRockToStash` / `discardTopCardsFromPlayerDeck`. Do **not** put mill in EventHub. |
| **"pay N or discard him"** forced choice | Pattern A — enqueue a pending offer in `handleEvent`; callers hop after `runEvents(true)`. **Not** a Nightfall `EventTransition` (join drains skipTransitions and would swallow it). 0 GR auto-discards. Canonical: `_24093` — see [pattern-a.md](pattern-a.md) § Ramiro. |
| **"<b>React:</b> After … casts a Shootout Hex"** (optional you-may) | Pattern A — `IHasReacts` + `React_NNNNN` on shared `EventHexCastResolved` + confirm/decline GameState. **Not** a hub Action / not methods on the Dude. Canonical: `_24086` + `React_24086`. See [pattern-a.md](pattern-a.md). |
| **"<b>React:</b> …"** that can fire outside that Hex window | Shared `playerReaction` hub — not Dave's shootout GameState. See [`create-deed` pattern-react](../create-deed/pattern-react.md). Canonical any-phase: `_24126`. |
| **"<b>Noon…</b>" / "<b>Shootout…</b>" / "<b>Resolution…</b>"** player choice | Pattern B — Action + GameState (see [pattern-b.md](pattern-b.md)). Canonical Dude Noon self: `_24078`; Noon **deed pick** + timed Condition: `_24079`; temporary CP at foreign deed: `_24081`; **Noon (no Boot) discard-card + move another dude (without booting)**: `_24015`; **Noon card-effect call-out / multi-mode pick + move on adjacent accept**: `_24077`; Shootout Stud: `_24094`; **Shootout Repeat (once per shootout) + bullet bonus**: `_24071`; **Shootout pick opposing wanted dude → −N bullets**: `_24076`; Resolution: `_24085`. |
| **"<b>… Repeat:</b> …" / "once per shootout"** | Pattern B — override `CardAction::isRepeat()` (+ `isOncePerShootout()` when capped per shootout) and resolve with `markResolvedAbilityUsed($game)` instead of raw `setUsed(true)`. Spend lives in `Game::SHOOTOUT_REPEAT_SPENT` (cleared in `clearShootoutState`), not turn `Used` alone. Canonical: `_24071` — see [pattern-b.md](pattern-b.md) § Repeat. |
| **"gets +N / equal to his influence bullets" (Shootout)** | Pattern B — `LocationTrait::addShootoutBulletsToDude($dude, $amount, $sourceId)` (`Dude::$ShootoutBullets`, auto-cleared by `clearAllShootoutBullets` at shootout end). Refresh drains `EventCardBulletsChanged`; EventHub sends `dudeBulletsChanged`. Caller keeps the play log as a `message` notify — do **not** also emit `dudeBulletsChanged` (double pulse, tests expect count 1). Snapshot `max(0, $owner->ModifiedInfluence)` at resolve. Canonical: `_24071` — see [pattern-b.md](pattern-b.md) § Shootout bullets. |
| **"Give one opposing wanted dude −N bullets" (Shootout)** | Pattern B — pick from **opposing posse** + `Bounty > 0` + `canOpposingShootoutAbilityAffectDude`; then `addShootoutBulletsToDude($target, -N)`. Refresh clamps `ModifiedBullets` at 0. Panel pick only (`applyShootout24181Highlights`). Canonical: `_24076` — see [pattern-b.md](pattern-b.md) § Hattie. **Not** confirm-only. A wanted opposing dude **not in the shootout** is illegal. Nabbe `_24071` only **counts** wanted opposing dudes (no protection check); Hattie **affects** one. |
| **"Give a deed / card … until after the next Production"** (temporary stamp) | Pattern B place `Card::$Conditions` (or keyword-named Condition); clear on `EventProductionPhaseEnd` via **EventHub sweep** — not the Dude's `handleEvent` (source may leave play). See [pattern-b.md](pattern-b.md) § Timed Conditions + [keywords.md](keywords.md) **Rowdy**. |
| **"become a draw / stud … this round"** (shootout) | Pattern A effect via round global + `getEffectiveBulletType`; panel badges via `notifyShootoutPanelBulletTypes` ([wiring.md](wiring.md)). **"… until the end of the shootout"** → per-dude list `SHOOTOUT_STUD_UNTIL_END` (do not clear on chamber) — join-granted `_24103` (Condition + board icon before panel) vs Shootout-play Confirm `_24094` (panel only; gate prerequisites at use). Pulse **only** changed panel badges. |
| **"<b>Noon Job, Boot:</b> Mark …"** printed on the Dude | Pattern C — in-play Job on `CardAction` (`isJob` / `bootsLeaderToStart` / `beginJob` / `resolveJobSuccess`), Dude is the leader, auto-mark when forced, ace via `aceDudeFromPlayByEffect`. Canonical: `_24090` — see [pattern-c.md](pattern-c.md). Hand Jobs → `create-action`. |
| **"Costs N less …" / cost depends on board state** | Pattern C — override `Card::getEffectiveCost`; printed `Cost` untouched; recruit check + pay + notify all use it; hand overlay via `getHandPropertyArray` (`effectiveCost` only when different). `_24090`. |
| **"Wanted" / bounty counts or triggers** | Pattern C § Wanted — `setBountyOnDude` / `addBountyToDude` only; `EventDudeBountyChanged` + Became / NoLonger Wanted. Never `$dude->Bounty = n`. |
| **"If successful, ace the mark" / any Job-success effect** | Pattern C — `resolveJobSuccess`; use `aceDudeFromPlayByEffect` + `awardBountyToPlayer` (not the shootout casualty path); `EventJobSucceeded` fires first. |
| **"Kung Fu N"** (and other loaded keywords) | [keywords.md](keywords.md) — often no Text body; still implement keyword rules (e.g. value). |
| **"Huckster N"** / **"Blessed N"** alone (no cast Text on the Dude) | [keywords.md](keywords.md) — skill rating for Hex / Miracle attach + casts on **Spell** cards. **Blessed 0 still attaches Miracles** (`getKeywordRating !== null`). Dude Text may still be Pattern A. |
| **"give him N control point(s) until he leaves … / until end of the turn"** (temporary CP) | Pattern B confirm-only Action + `Dude::TurnControl` (+ `TurnControlLocation` when bounded). **Not** `BonusControl` (permanent). Expiry is framework: `DeckTrait::moveCard` (leaves location) + `EventNightfallRefresh` sweep. Canonical: `_24081`. "A deed you do not own" = `OwnerId`, not controller. |
| **"Rowdy"** on a deed (printed or given by a Dude) | [keywords.md](keywords.md) — control contested with **bullets**; board icon + Condition/`hasKeyword`. Not a shootout combat modifier. |

When in doubt: **rulebook first**, then mirror [references.md](references.md). Text without "opposing" means any legal target — do not invent faction restrictions.

## Finish (short)

1. Each Text clause → exactly one pattern; Keywords handled per [keywords.md](keywords.md).
2. Constructor: Code/Number/Image match; stats / flavor verified against **card JPG** (crop if unsure; dtdb as cross-check); `resetCard()`.
3. Forced traits: `parent::handleEvent` first; identity gate on `$event->dudeId === $this->Id` (or scope text). Join-time pay-or-discard: enqueue, then hop after the drain ([pattern-a.md](pattern-a.md) § Ramiro). **Printed Reacts:** put `handleEvent` / resolve on `React_NNNNN` (`IHasReacts` + `ReactTrait`); card `handleEvent` forwards via `Card`.
4. New triggers: prefer a **shared World event** + fire sites over hardcoding inside `actJoinPosse` / Hex `finishCast` / one card.
5. Regression `tests/regression/<expansion>/_NNNNN_Test.php` + `php tests/run.php`.
6. Journal under `.cursor/journal/` (WHY of non-obvious choices).

**Deep checklist:** [checklist.md](checklist.md)
