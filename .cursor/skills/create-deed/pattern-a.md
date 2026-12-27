> Part of **create-deed**. Open from [SKILL.md](SKILL.md) when Text is passive / Forced / Nightfall discard / location spell cost / deferred Nightfall, or when a Pattern B ability folds timed deed CP / production into the refresh chokes — keep WHYs intact.

## Pattern A — Passive / Forced / deferred on a Deed

Pattern A is for continuous or event-driven text with **no Actin' button**. Canonical shipped deeds: **Cattle Market `_24122`** (CP + location value), **Hustings `_24110`** (continuous influence on other dudes), **Killer Bunnies Casino `_24119`** (Nightfall discard allowance), and **Mount Moriah Cemetery `_24120`** (location spell-cost reduction).

Reuse habits in [`create-outfit/pattern-a.md`](../create-outfit/pattern-a.md) and [`create-dude/pattern-a.md`](../create-dude/pattern-a.md): prefer typed World events / framework refresh chokes over ad-hoc listeners; clear pending on leave-play. Miranda `_24082` (continuous While on durable fields) is the closest Dude analogue for CP/value folds.

### Typical deed Pattern A shapes

| Phrase | Approach |
|---|---|
| **"If another [Keyword] is in play, this deed gets +N control"** | Override `Deed::getAbilityControlBonus(Game)` + `notifyAbilityControlBonusChanged`. Framework: `refreshDeedAbilityControl` / `refreshAllDeedAbilityControl` at **deed enter** (`placeBuiltDeed`, Core place) and **deed discard-from-play** (EventHub). Rebuild is `max(0, printed Control + ability bonus + getTimedControlModifier())`. Persist ability CP via `AppliedAbilityControlBonus` — do **not** fold timed ± into that tracker (Cattle Market would log a Ranch edge). Fires `EventCardControlChanged`. Client: `deedControlPointsChanged` + `updateDeedInPlayStats`. Canonical: `_24122`. Timed fold canonical: `_24111`. |
| **"While you control [N+ cards], this deed gets +N production"** | Override `Deed::getAbilityProductionBonus(Game)`. Framework: `LocationTrait::refreshDeedAbilityProduction` at `placeBuiltDeed` (deed enters play), `applyDeedControlCheck` (deed flips controller), `attachGoodsToDude` (goods enters play), and `EventHub::handleCardDiscardedFromPlay` when `$wasGoods` (goods leaves play). Rebuild is `printed Production + ability bonus + getTimedProductionModifier()`. Persist ability production via `AppliedAbilityProductionBonus` — do **not** fold timed ± into that tracker (Long Strides would log a Horse edge). `commitCardProductionChange` queues `EventCardProductionChanged` on every `ModifiedProduction` delta. Client: `notif_deedProductionChanged` reuses `updateDeedInPlayStats`; hub reserved. Canonical: `_24117`. Timed fold canonical: `_24111`. |
| **"When a shootout starts, …" + continuous deed cost modifier** | Override `handleEvent(Event)` for `EventShootoutStarted` (fired in both `ShootoutTrait::stShootoutBegin` and `JobTrait::beginJobShootout`; guard `$this->isInPlay() && !$this->Booted`; queue via `$event->world->queueEvent(...)`). Override `Deed::getOtherPlayerDeedCostIncrease(Game, int)` — `Deed::getEffectiveCost` sums across all in-play deeds (stacks across players in 3+ player games) and `Deed::getCostIncreaseSources` feeds the `playDeed` log (`+${cost_increase} from ${cost_source_inject_code}`). Live hand overlay syncs via `notifyAllPlayersHandCostsChanged()` on build, discard, boot/unboot (`EventHub` persists `Booted` to DB before recomputing), and control flip; all hand-draw sites use `getHandPropertyArray`. Canonical: `_24124`. |
| **"Dudes at this deed get +N value"** | Override `Deed::getValueBonusForDudesHere()`. Fold into `Dude::ModifiedValue` via `refreshDudeLocationValue` on `moveCard` (`AppliedLocationValueBonus` + `AppliedLocationValueSourceId` → `commitCardValueChange` → `EventCardValueChanged` → hub `cardValueChanged`). Kung Fu is already in `ModifiedValue` from `Dude::resetCard` — do not re-add it. Canonical: `_24122`. |
| **"All dudes not controlled by this deed's controller have -N influence while unbooted at home"** | Override `Deed::getInfluenceBonusForDude(Game, Dude)`. Sum via `getDeedInfluenceBonusForDude` and fold into `ModifiedInfluence` in `refreshDudeAttachmentBonuses` (`AppliedDeedInfluenceBonus`). **"at home"** = any `Home-*` (`isHomeLocation`). Controller = deed `ControllerId`. Canonical: `_24110`. |
| **"The controller of this deed may discard one additional card each Nightfall"** | Override `Card::getNightfallDiscardAllowanceBonus(Game, int)` (+N when in play and `ControllerId` matches). `NightfallTrait::getNightfallDiscardAllowance` starts at 1 and sums in-play deeds, dudes, and home outfits. Nightfall UI already discards 0..allowance. Announce from `handleEvent(EventNightfallBegin)`. Canonical: `_24119`. |
| **"Spells played at this location have their cost reduced by N (minimum zero)"** | Override `Deed::getSpellCostReductionAtThisLocation(Game)` (+N while in play). `LocationTrait::getSpellCostReductionAtLocation` applies only at `Deed-{id}` seats. `Spell::getEffectiveCostAtLocation` floors at 0. `Spell::getEffectiveCost` is the cheapest currently attachable seat (overlay + `canLearnSpell`). Learn pay / select-dude use the chosen dude's location. Canonical: `_24120`. |
| **"While …" / "Your dudes at nearby locations …"** continuous | Bonus hooks or recompute on location/control edges — not per-tick spam. Nearby = this seat + adjacent (Out of Town: nowhere). |
| **"… until after Nightfall / next Production"** started by a Noon Action | Pattern B stamps the affected cards. Nightfall-default Noon bonuses still sweep on `EventNightfallRefresh`. `"Until after the next Production phase"` sweeps on EventHub `EventProductionPhaseEnd` so expiry never depends on the source still being in play (Ike `_24079` Rowdy; Orphanage `_24111` CP / production). Do **not** clear that duration at Nightfall. Timed deed CP / production must fold into `refreshDeedAbilityControl` / `refreshDeedAbilityProduction` — see [pattern-b.md](pattern-b.md). |
| **React printed on the deed** | `IHasReacts` + `React_NNNNN` + shared `playerReaction` hub — not `handleEvent` methods crammed on the Deed for optional you-may, and not Dave `_24086`'s shootout-only GameState. Canonical: `_24126`. See [pattern-react.md](pattern-react.md). |

### Cattle Market recipe (`_24122`)

Printed: *If another Ranch is in play, this deed gets +1 control points. Dudes at this deed get +3 value.* Private • Ranch. Cost 3 / Control **0** / Production **2**.

| Clause | Hook |
|---|---|
| +1 CP if another Ranch | `getAbilityControlBonus` → `countOtherInPlayDeedsWithKeyword($this, 'Ranch') > 0 ? 1 : 0` |
| CP edge notify | `notifyAbilityControlBonusChanged` → `deedControlPointsChanged` |
| +3 value at seat | `getValueBonusForDudesHere` → `3` |
| Value fold | Framework `refreshDudeLocationValue` (do not hand-roll on the deed) |

**"Another Ranch"** excludes this instance. Two Cattle Markets each see the other → both get +1. Regression that case.

### Hustings recipe (`_24110`)

Printed: *All dudes not controlled by this deed's controller have -1 influence while unbooted at home.* Public • Government. Cost 4 / Control 1 / Production 2.

| Clause | Hook |
|---|---|
| −1 influence while unbooted at home, not this deed's controller | `getInfluenceBonusForDude` → `0` or `-1` |
| Fold + attach/Turn rebuild | `refreshDudeAttachmentBonuses` adds `getDeedInfluenceBonusForDude` **after** goods, then `max(0, …)` |
| Edge tracker / log | `AppliedDeedInfluenceBonus` + `notifyDudeDeedInfluenceBonusChanged` (`gets −N influence from` / `no longer gets`) |
| UI | Hub `handleCardInfluenceChanged` → `dudeInfluenceChanged` (empty log; callers keep `message`) |

**"at home"** is any `Home-*`, not only the Dude's own home. Test an unbooted opposing Dude at the Hustings controller's home.

**Deed booted:** the trait still applies. Printed "while unbooted" keys off the Dude.

**Rebuild, do not flag:** a later +1 influence goods attach calls `refreshDudeAttachmentBonuses`, which starts from printed Influence, adds goods, then re-adds Hustings. A one-shot `$dude->ModifiedInfluence -= 1` would be wiped or double-counted.

**Do not fold into `Dude::getAbilityInfluenceBonus`.** That total drives Miranda's While log. Hustings applying at home would make Miranda print "gets +1 influence".

Two Hustings from **distinct owners** stack (−1 each). Unique per owner — test stacking in a 3-player game.

### Killer Bunnies recipe (`_24119`)

Printed: *The controller of this deed may discard one additional card each Nightfall.* Public • Saloon • Casino. Cost 3 / Control 1 / Production 2.

| Clause | Hook |
|---|---|
| Controller may discard one extra card | `getNightfallDiscardAllowanceBonus` → `1` when `isInPlay()` and `ControllerId === $playerId` |
| Base Nightfall discard | `getNightfallDiscardAllowance` starts at **1** (DT2e §6) and sums bonuses |
| Existing "may" UI | Nightfall already offers discard 0..allowance (`argNightfallDiscard` / `actNightfallDiscard`; client `args.allowance`) |
| Table reminder | `handleEvent(EventNightfallBegin)` logs `${player_name} may discard up to ${allowance} cards this Nightfall (${card_inject_code})` |

**This is a trait, not a Noon ability.** The printed paragraph has no bold timing. Do not add `IHasActions`, Boot, Used, or a GameState.

**Controller, not owner.** A control flip moves the extra discard. Gate on `ControllerId`.

**Trait while in play.** Booted still grants the extra discard. A copy in hand grants 0.

**Query at Nightfall, do not cache.** Control can flip during the day. Recompute from the board each Nightfall. Enter/leave/flip chokes are unnecessary for the allowance itself.

**Hook lives on `Card`, not `Deed`.** DT2 prints this Nightfall-discard shape on outfits (108 Gracious Gifts) and dudes (Alexander Sequoia). `getNightfallDiscardAllowance` already scans `getAllInPlayDeeds()`, `getAllInPlayDudes()`, and home outfits — override the Card hook and the scan picks the deed up.

**"May" stays optional.** Do not auto-discard. Raising the allowance from 1 to 2 is the printed effect.

**Log the real allowance.** One casino prints 2. Two casinos under the same controller (own + stolen) print 3. Do not hardcode `2`. Name the **controller**. Use `getInjectCode()`. `EventNightfallBegin` drains in `NIGHTFALL_BEGIN_EVENTS`, after `IT IS Nightfall` and before any discard window — that is still the beginning of Nightfall.

**Log from the card, not `stNightfallBegin`.** NightfallTrait stays generic so later Outfit / Dude Nightfall-discard cards can announce themselves.

**Casino / Saloon** are constructor Keywords. The extra discard is printed Text, not a Casino loaded-keyword rule.

Two Killer Bunnies from **distinct owners** controlled by one player stack (allowance 3). Unique per owner — test stacking in a 3-player game; never two Unique copies under one owner.

### Mount Moriah recipe (`_24120`)

Printed: *Spells played at this location have their cost reduced by 1 (minimum zero).* Private • Holy Ground. Cost 2 / Control 1 / Production 1.

| Clause | Hook |
|---|---|
| Spells played here cost −1, min 0 | `getSpellCostReductionAtThisLocation` → `1` while `isInPlay()` |
| Seat, not street pile | `getSpellCostReductionAtLocation('Deed-{id}')`; homes / Town Square return 0 |
| Learn / overlay cost | `Spell::getEffectiveCostAtLocation` pays; `Spell::getEffectiveCost` is cheapest attachable seat |
| Affordability | `canLearnSpell` + `getAffordableSpellAttachableDudesForPlayer`; select-dude lists only payable casters |

**This is a trait, not a Noon ability.** Do not add `IHasActions`, Boot, Used, or a GameState.

**"Played"** is DT2e 4.4 Learn a Spell: pay Ghost Rock, attach to an unbooted caster at a location you control. The dude's seat is the play location. Casting a Hex / Miracle / Spirit is a skill test — this card does not change difficulty.

**This location** is `Deed-{id}`, where dudes stand. The deed card itself sits on a street pile.

**Trait while in play.** Booted still discounts. Printed text never says unbooted (contrast Sherman `_24124`). A copy in hand grants 0.

**Text never says controller.** Rulebook 4.4 already requires the learning player to control the location. After a control flip, the new controller can learn there at −1.

**Do not read `$spell->Cost` on the Learn path.** `canLearnSpell`, `actLearnSpell`, `actSelectLearnSpell`, `actAttachLearnSpell`, and High Noon `learnableSpellIds` all go through effective / location cost. A 2-cost Spirit with 1 Ghost Rock is legal when a Shaman stands at Moriah.

**Cheapest-seat overlay.** Hand art cannot know which dude the player will pick. `getEffectiveCost` returns the best current legal price (discounted if any attachable caster is at Moriah). Attach still charges `getEffectiveCostAtLocation` for the chosen dude; the `attachSpell` log shows that paid amount.

**Select-dude must filter stash.** `getSpellAttachableDudesForPlayer` stays skill / boot / control only — `Spell::getEffectiveCost` walks that list, so filtering stash there would recurse. `getAffordableSpellAttachableDudesForPlayer` is the select-dude / Learn-button list.

**Query, do not cache −1 on the spell.** Dude location, boot, and deed control change during the day.

**Holy Ground** is a constructor Keyword. The discount is printed Text, not a Holy Ground loaded-keyword rule.

**Totem plant** is a separate Noon play and is not implemented yet. Keep `getEffectiveCostAtLocation` on `Spell` so plant can reuse it; do not invent plant for this deed.

**Card-effect "attach a spell"** (General Store stub) is not a Learn a Spell play unless that card says the spell is played at a location.

Two cemeteries from **distinct owners** discount only their own seats. A dude stands at one location, so copies do not stack on one learn. Unique per owner.

### Location spell cost — choke points

```
deed enters play     → placeBuiltDeed / Core place → notifyAllPlayersHandCostsChanged
deed leaves play     → EventHub after EventCardDiscardedFromPlay → notifyAllPlayersHandCostsChanged
deed control flip    → applyDeedControlCheck → notifyAllPlayersHandCostsChanged
Dude move (in play)  → moveCard → notifyAllPlayersHandCostsChanged
Dude boot / unboot   → persistDudeBooted → notifyAllPlayersHandCostsChanged
```

WHY dude move + `persistDudeBooted`: cheapest overlay keys off unbooted attachable casters at the discounted seat. Sherman's deed-tax overlay never needed those Dude edges.

### Continuous deed influence — choke points

```
deed enters play     → placeBuiltDeed / Core place → refreshAllInPlayDudeAttachmentBonuses
deed leaves play     → EventHub after EventCardDiscardedFromPlay → refreshAllInPlayDudeAttachmentBonuses
deed control flip    → applyDeedControlCheck → refreshAllInPlayDudeAttachmentBonuses
Dude move (in play)  → moveCard → refreshDudeAttachmentBonuses
Dude boot / unboot   → persistDudeBooted (EventHub + call/join/refuse/send-home writes that skip EventCardBooted)
goods attach/detach  → existing refreshDudeAttachmentBonuses
```

WHY `persistDudeBooted`: Noon move, callout refuse, posse join, and send-home write `Booted` themselves. Hooking only `EventCardBooted` leaves Sundown influence wrong.

WHY drain `EventCardInfluenceChanged` inside refresh: boot / move / build callers do not always `runEvents`. Nested `World::runEvents` must return while a drain is already running, or it steals the next queued event (Yan Li Nightfall Used).

WHY zero `TurnInfluence` without pre-mutating `ModifiedInfluence` in `clearTurnInfluenceOnDude`: same as TurnBullets — Nightfall expiry must still emit `EventCardInfluenceChanged`.

### Continuous deed CP — choke points

```
deed enters play  → placeBuiltDeed / Core place → refreshAllDeedAbilityControl($id, skipNotify: $id)
deed leaves play  → EventHub after EventCardDiscardedFromPlay → refreshAllDeedAbilityControl
timed ± apply / expiry → refreshDeedAbilityControl (folds getTimedControlModifier)
```

- Rebuild: `max(0, printed Control + getAbilityControlBonus + getTimedControlModifier())`.
- `playDeed` must ship `control_gained` from **`ModifiedControl`** (not printed `Control`) so ability CP shows in the build log.
- Skip ability-CP notify on the **freshly built** deed (`skipNotifyDeedId`) — `playDeed` already narrates; other Cattle Markets still get `deedControlPointsChanged`.
- Timed fold stays out of `AppliedAbilityControlBonus`. WHY: Cattle Market logs only when the ability bonus edge changes; Orphanage −1 must not look like a Ranch enter.

### Continuous / timed deed production — choke points

```
deed enters play     → placeBuiltDeed / Core place → refreshDeedAbilityProduction
deed control flip    → applyDeedControlCheck → refreshDeedAbilityProduction
goods attach / leave → attachGoodsToDude / EventHub discarded Goods → refreshDeedAbilityProduction
timed ± apply / expiry → refreshDeedAbilityProduction (folds getTimedProductionModifier)
                         → commitCardProductionChange → EventCardProductionChanged
```

- Rebuild: `printed Production + getAbilityProductionBonus + getTimedProductionModifier()`.
- `EventCardProductionChanged` fires on **every** `ModifiedProduction` delta, including Long Strides ability edges. Hub reserved; callers still send `deedProductionChanged` for the badge pulse.
- Timed fold stays out of `AppliedAbilityProductionBonus`. A one-shot `$deed->ModifiedProduction += 2` is wiped on the next Horse attach.

### Location value — choke points

```
Dude moveCard (in-play) → refreshDudeLocationValue
  → applyLocationValueBonus(+N, deedId) or clear
  → commitCardValueChange → EventCardValueChanged → runEvents(true)
  → EventHub cardValueChanged (log + Tippy)
```

| Piece | Role |
|---|---|
| `Dude::ModifiedValue` | Durable current value (Rank + KF at reset; location folded on move) |
| `AppliedLocationValueBonus` | Last location ±N so swap does not double-add / wipe KF |
| `AppliedLocationValueSourceId` | Deed that granted the bonus — **survives seat change** so leave-log still names Cattle Market |
| Hub log (gain) | `${dude} gets +${delta} value at ${source_inject_code}` |
| Hub log (loss) | `${dude} no longer gets +${delta} value from ${source_inject_code}` |
| Tippy | `appendValueRows` — Printed Value (Rank) + Current Value (`modifiedValue`) |

WHY drain inside `commitCardValueChange`: `moveCard` does not always hit a later `runEvents`; hover + log must update before the next paint.

WHY no parallel Dude `BonusValue` field: same Modified* pattern as bullets/influence; inventing a second durable field fights refresh.

### Cattle Market WHYs (do not "simplify" away)

1. **Central refresh, not only Cattle Market `handleEvent`** — any Ranch build/discard must wake every Cattle Market; one choke at enter/leave scales.
2. **Skip notify on the freshly built deed** — `playDeed` already reports `control_gained` from `ModifiedControl`; ability notify would duplicate.
3. **Value via ModifiedValue + AppliedLocationValueBonus** — durable; `moveCard` refreshes so grit does not depend on a hover pass.
4. **`deedControlPointsChanged` ≠ `deedControlChanged`** — amount CP vs controller flip; different client handlers.
5. **`AppliedLocationValueSourceId` for log why** — leave clears the bonus after the Dude already left `Deed-{id}`; without the stashed source id the hub cannot name Cattle Market.
6. **Art Control vs Production** — blue poker chip in art is often **Control 0**; skull/+N is **Production**. Vision OCR and Cost↔Production swaps are common — prefer DTDB + JPG together. See `_24122` (Control 0 / Production 2).
7. **Timed CP fold is not ability CP** — Orphanage `_24111` −1 lives in `getTimedControlModifier()`. Folding it into `AppliedAbilityControlBonus` would make Cattle Market announce a Ranch change that did not happen. A later Ranch enter must still keep the −1.

### Hustings WHYs (do not "simplify" away)

1. **Deed hook, not Dude While** — the source is a street deed affecting many Dudes. `getAbilityInfluenceBonus` is the Dude's own printed While.
2. **`AppliedDeedInfluenceBonus` separate from `AppliedAbilityInfluenceBonus`** — Miranda's edge log must stay silent when Hustings applies or lifts.
3. **Any `Home-*`** — printed text says "at home", not "at their home".
4. **`persistDudeBooted` + `moveCard`** — Hustings keys off Booted and Location; EventHub alone misses refuse / join / Noon-move boots.
5. **Traits while the deed is in play** — booting Hustings does not turn the −1 off.
6. **Floor after stacking** — 0-influence Dude + Hustings stays 0; attach +1 goods then rebuilds `0 + 1 − 1 = 0`.

### Killer Bunnies WHYs (do not "simplify" away)

1. **Raise the allowance, do not add Actin'** — Nightfall already implements "may discard" as 0..allowance. A Noon Action would fire at the wrong time.
2. **Query, not a Nightfall-begin stamp** — a cached allowance on the player goes stale after a control flip. `getNightfallDiscardAllowance` reads the board.
3. **Card hook, not Deed-only** — 108 / Alexander print the same bonus. A Deed-only method would make those cards silent later.
4. **ControllerId** — printed text says controller. `OwnerId` would keep the extra discard after a flip.
5. **Booted still applies** — traits produce an effect while the card is in play. Printed text never says unbooted.
6. **Announce on `EventNightfallBegin` from the deed** — the table sees the raised allowance before that player's discard window. NightfallTrait should not name Killer Bunnies.

### Mount Moriah WHYs (do not "simplify" away)

1. **Location cost, not player-global cost** — Sherman taxes every deed a player builds. Moriah discounts only a Learn a Spell whose caster stands at `Deed-{id}`.
2. **Cheapest seat for overlay / `canLearnSpell`** — printed cost can be unaffordable while a discounted seat is legal. Attach still pays the chosen location.
3. **Affordable select-dude, unfiltered attachable list** — overlay walks attachable dudes; stash filtering belongs on the payable subset.
4. **Trait while in play** — booting Moriah does not turn the −1 off. Printed text never says unbooted.
5. **Holy Ground stays a tag** — the discount is the printed sentence, not the keyword.
6. **Dude move / boot overlay chokes** — a caster leaving or booting at the seat restores printed hand cost.

### Do not

- Put Controller Noon player choice in Pattern A — that is Pattern B Actin'.
- Invent a parallel listener that mutates + notifies while skipping `World::runEvents` (cards cannot react).
- Assume Private/Public need Pattern A code — Keywords + `isPrivateLocation` already handle shootout bounty.
- Hand-roll `$dude->ModifiedValue += 3` on enter without `refreshDudeLocationValue` / `EventCardValueChanged` (hover + log + grit stay wrong).
- Hand-roll `$dude->ModifiedInfluence -= 1` for Hustings (the next goods attach rebuilds ModifiedInfluence and drops or doubles the flag).
- Treat a booted Hustings as off — the printed "unbooted" is the Dude.
- Invent Pattern B Actin' / Boot / Used for "may discard one additional card each Nightfall" — that is Killer Bunnies Pattern A.
- Cache Nightfall discard allowance on the player at Nightfall begin.
- Put `getNightfallDiscardAllowanceBonus` only on `Deed` — outfits and dudes print the same bonus.
- Hardcode "up to 2" in the Nightfall-begin log — log `getNightfallDiscardAllowance` so stacked copies stay honest.
- Invent Pattern B Actin' / Boot / Used for "spells played at this location have their cost reduced" — that is Mount Moriah Pattern A.
- Read `$spell->Cost` on Learn a Spell after a location discount exists — use `getEffectiveCost` / `getEffectiveCostAtLocation`.
- Apply a location spell discount at home or Town Square, or to a cast skill-test difficulty.
- Cache a −1 on the spell in hand — cheapest cost keys off casters, boot, and control.
- Filter stash inside `getSpellAttachableDudesForPlayer` — `Spell::getEffectiveCost` walks that list.
- Treat Holy Ground as the cost rule — the discount is printed Text.
- Narrow "at home" to `Home-{dude ControllerId}` unless the card says "their home".
- Re-parse Kung Fu inside location value math — KF lives in `ModifiedValue` from `Dude::resetCard`.
- Empty-log `cardValueChanged` — players need the cause (`at` / `from` source inject).
- Hand-roll `$deed->ModifiedControl -= 1` / `$deed->ModifiedProduction += 2` for a timed Noon effect — Ranch / Horse refresh rebuilds those fields and drops the stamp.
- Fold timed deed CP / production into `AppliedAbilityControlBonus` / `AppliedAbilityProductionBonus` — Cattle Market / Long Strides edge logs would lie.
- Skip `EventCardProductionChanged` because `deedProductionChanged` already pulses the badge — cards cannot react to a notify.
- Clear "until after the next Production phase" at Nightfall, or sweep only from the source deed's `handleEvent` (the source may have left play).
- Announce a timed all-deeds effect with one generic "all deeds" line — log **each** affected deed on apply and on expiry.
