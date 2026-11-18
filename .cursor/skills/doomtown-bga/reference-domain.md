# Doomtown domain (not pirates)

Doomtown is a **weird west** LCG-style game: gangs, ghost rock, deeds on streets, poker-based initiative and shootouts, supernatural threats. This file maps concepts so agents reuse BGA *structure* from 7s5s without importing pirate rules.

**Authoritative rules:** prefer [`misc/Assets/rulebook.txt`](../../../misc/Assets/rulebook.txt) first (searchable extract); canonical PDF is [`misc/Assets/DT2eRulebook.pdf`](../../../misc/Assets/DT2eRulebook.pdf). This mapping file is orientation only — when it conflicts with the rulebook, the rulebook wins. Theme: wild west + supernatural — never Age of Sail.

## Day structure

| Doomtown | Rough 7s5s analogy (structure only) | Notes |
|---|---|---|
| **Gamblin'** (Lowball poker → Winner) | First-player / initiative setup | Draw hand from deck ≠ play hand; ante ghost rock |
| **Upkeep** (production, pay dude upkeep) | Dawn/Planning economy beats | Discard unpaid dudes; collect from controlled deeds |
| **High Noon** (plays until mutual pass) | High Drama action window | Actin' / Movin' / Callin' Out / Shoppin' / Tradin' / Passin' |
| **Sundown** (victory check, draw, unboot) | Dusk / end-of-day | Control vs Influence win check |

Do not implement Dawn → Planning → High Drama → Plunder → Dusk as Doomtown phases.

## Core objects

| Doomtown term | Role | Avoid calling it… |
|---|---|---|
| **Outfit** | Home / gang identity; starting stash + production | Leader-as-7s5s, faction mat only |
| **Dude** | Character in play; influence, bullets, upkeep, boot | Character with Resolve/Combat/Finesse as 7s5s stats |
| **Deed** | Location on your street; production / control | Fixed city locations (Docks, Forum, Bazaar) |
| **Goods** | Attachments on dudes/deeds | Faction attachment / city attachment 1:1 |
| **Spell / Hex / etc.** | Supernatural cards (as printed) | Sorcerer ability clones from 7s5s |
| **Action card** | Noon / Shootout / React plays from hand | Risk / Scheme card types |
| **Ghost rock** | Currency (stash) | Wealth tokens named as 7s5s Wealth |
| **Boot / Unboot** | Exhaustion | Engaged-only model without boot rules |
| **Town square** | Shared middle location | Theah map districts |
| **Street** | Outfit home + deeds left/right | Approach deck / city towers |
| **Control / Influence** | Victory currencies | Renown as sole score |
| **Posse** | Dudes committed to a shootout | Dueling line only |
| **Draw hand** | Poker hand for Lowball or shootout | Combat card announce as 7s5s duel |

## Combat: shootouts ≠ 7s5s duels

7s5s duels: challenge → techniques/maneuvers → combat cards → threat / wounds / riposte-parry-thrust.

Doomtown shootouts: call out → form posses → rounds of Shootout plays → make draw hands → compare poker hand ranks → casualties / ace / flee → until one posse clears.

When studying 7s5s duel tables (`duel`, `duel_round`, …), take only the idea of **dedicated combat subgraph + DB tables + multi-round states**. Redesign fields around bullets, draw hands, hand ranks, casualties, and cheatin'.

## High Noon plays (implementation targets)

Scaffold states/actions around these legal plays (rules-dependent details in the compendium):

1. **Actin'** — Noon ability on controlled card or action from hand  
2. **Movin'** — move an unbooted dude (boot rules / adjacency)  
3. **Callin' Out** — start shootout (refuse by boot-home where legal)  
4. **Shoppin'** — bring dude / deed / goods into play (costs in ghost rock)  
5. **Tradin'** — rearrange goods among dudes at a controlled location  
6. **Passin'** — consecutive passes end High Noon  

## Suggested early BGA state graph (sketch)

Not normative — refine against rules and Studio docs:

```
gameSetup
  → setupOutfitsAndStartingGangs
  → dayLoop:
       gamblinLowball
       upkeepCollectAndPay
       highNoonPlay (activeplayer loop / pass tracking)
         ↳ shootout subgraph (call out → posse → rounds → resolve)
       sundownVictoryOrRefresh
  → endGame
```

Use `multipleactiveplayer` where both (or all) players act simultaneously (e.g. Lowball reveal, simultaneous posse join if rules require). Use `activeplayer` for Winner-first alternating High Noon and shootout play opportunities.

## Theme & copy checklist

Player-facing strings should sound like Deadlands / weird west, not Théah:

- Yes: outfit, dude, deed, ghost rock, boot, town square, shootout, Lowball, hex, huckster, blessed, abomination  
- No: city of five sails, renown (as 7s5s), plunder, locker-as-briny-deep, crew cap, panache, Vodacce/Montaigne/…  

Supernatural is first-class (hexes, miracles, monsters) — lean into it in UI flavor, not pirate magic.

## When mapping feels forced

If a 7s5s pattern only works because of pirate-city rules (location claim tokens, approach deck, scheme reveal timing, crew cap locker), **stop** and design the Doomtown rule from the compendium + Studio primitives instead of forcing a rename.
