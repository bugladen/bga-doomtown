---
name: doomtown-bga
description: >-
  Adapt Doomtown (wild-west supernatural card game) for Board Game Arena by
  studying BGA patterns in the sibling 7s5s project and official BGA Studio
  docs. Use when implementing doomtown, bga-doomtown, BGA states/actions/
  notifications, shootouts, ghost rock, outfits, deeds, dudes, or when
  porting architecture ideas from 7s5s / City of Five Sails into this repo.
---

# Doomtown on BGA

This project (`dt` / `bga-doomtown`) is a Board Game Arena adaptation of **Doomtown**: a weird-west / wild-west supernatural card game. It is **not** a pirate game and must not inherit 7th Sea lore, factions, locations, or rules text.

Use the sibling repo `../7s5s` (7th Sea: City of Five Sails) as a **BGA architecture exemplar** only — state machines, events, card classes, JS hooks, SFTP deploy — not as a theme or rules source.

## Required references (read before inventing)

1. **Doomtown rules** — prefer the text extract first, then the PDF  
   - **Read first:** [`misc/Assets/rulebook.txt`](../../../misc/Assets/rulebook.txt) (searchable plain-text extract of DT2e)  
   - **Canonical source:** [`misc/Assets/DT2eRulebook.pdf`](../../../misc/Assets/DT2eRulebook.pdf) / `DT2erulebook.pdf`  
   Authoritative for **all** game rules and explanations (setup, phases, shootouts, card interactions, victory). Do not invent mechanics from memory, web summaries, or Reloaded/classic variants when the rulebook covers the topic. When domain docs and the rulebook disagree, **the rulebook wins**. If the `.txt` extract is missing/ambiguous, fall back to the PDF.
2. **Official BGA Studio docs** — [https://doc.studio.boardgamearena.com/](https://doc.studio.boardgamearena.com/)  
   Authoritative for framework APIs, `states.inc.php`, `Game.php` / `Table`, notifications, material, options, stats, Studio workflow, and client JS. When 7s5s and the docs disagree, **docs win**.
3. **Sibling exemplar** — `../7s5s` (especially `.cursor/rules/how-the-code-fits-together.mdc`, `CLAUDE.md`, `states.inc.php`, `modules/php/Game.php`, `theah/EventHub.php`).
4. **Companion files in this skill** (progressive disclosure):
   - [reference-bga-from-7s5s.md](reference-bga-from-7s5s.md) — what to copy structurally from 7s5s
   - [reference-domain.md](reference-domain.md) — Doomtown domain vs 7s5s mapping / anti-patterns
5. **Card-type skills** (when implementing printed cards):
   - [`create-outfit`](../create-outfit/SKILL.md) — Outfit / starting gang (`extends Outfit`), Actin' Noon Actions, Nightfall deferred effects
   - [`create-dude`](../create-dude/SKILL.md) — Dude (`extends Dude`), posse-join / forced traits, loaded keywords
   - [`create-action`](../create-action/SKILL.md) — Action card (`extends Action`), hand Noon Jobs / Actin' merge, JobTrait
   - [`create-spell`](../create-spell/SKILL.md) — Spell (`extends Spell`), Hex/Miracle/Spirit casts, skill tests / pulls
   - [`create-deed`](../create-deed/SKILL.md) — Deed (`extends Deed`); printed any-phase React on `playerReaction` ([pattern-react](../create-deed/pattern-react.md))
   - [`create-good`](../create-good/SKILL.md) — Goods (`extends Goods`), attach, Shootout/Noon/React abilities

Open the rulebook for any rules question; fetch or open Studio docs pages for the framework feature you are touching (states, actions, notifications, Deck component, multiplayer active players, etc.) rather than guessing from memory.

## Core intent

| Do | Don't |
|---|---|
| Model Doomtown rules (Gamblin', Upkeep, High Noon, Sundown, shootouts, Lowball) | Port 7s5s Dawn/Planning/High Drama/Plunder/Dusk as-is |
| Name things in weird-west terms (outfit, dude, deed, ghost rock, boot, control, influence) | Keep pirate names (Theah, renown-as-7s5s, city docks/forum, crew cap, panache) |
| Reuse BGA *patterns* (state hub + card-specific states, event queue, serialized cards) | Copy card IDs, namespaces, or ability text from 7s5s |
| Prefer Studio docs for framework APIs | Assume undocumented 7s5s helpers are required |

## Workflow

When implementing anything in this project:

1. **Confirm domain** — What Doomtown rule/object is this? (outfit, dude, deed, goods, spell, action, shootout round, Lowball, town square / street, etc.) Check [`misc/Assets/rulebook.txt`](../../../misc/Assets/rulebook.txt) first (PDF if needed). If unclear, ask; do not invent 7s5s-shaped mechanics.
2. **Check Studio docs** — Open the relevant section on [doc.studio.boardgamearena.com](https://doc.studio.boardgamearena.com/) for the framework piece involved (state definition, `act*` methods, notifications, DB schema, game options).
3. **Study the exemplar pattern in 7s5s** — Find the analogous *structure* (e.g. how `states.inc.php` + `States.php` + `StatesTrait` + JS `onEnteringState` wire together). Read [reference-bga-from-7s5s.md](reference-bga-from-7s5s.md).
4. **Translate, don't transplant** — Redesign names, data model, and state graph for Doomtown. Use [reference-domain.md](reference-domain.md) for concept mapping; use the DT2e rulebook for actual rules text.
5. **Implement in `dt`** — PHP backend + JS frontend under this repo's BGA layout. Namespace should be Doomtown-specific (not `SeventhSeaCityOfFiveSails`).
6. **Keep theme discipline** — UI copy, log strings, location constants, and art direction stay weird west / supernatural, never pirates.

## BGA architecture checklist (from docs + 7s5s)

Treat these as the backbone every feature must fit:

- **State machine** — `states.inc.php` keyed by named constants; types `game` / `activeplayer` / `multipleactiveplayer` (+ manager for setup). Empty transition `""` only when it is the sole transition.
- **Game class** — extends BGA `Table`; holds phase constants, location constants, options/stats keys.
- **Actions** — `possibleactions` → PHP `act*` methods; client calls via BGA ajax helpers.
- **Args** — state `args` PHP methods feed private/public client data.
- **Notifications** — server `notify*` → client handlers for animation/UI sync.
- **Cards / material** — prefer Deck + serialized card objects when state is rich (7s5s pattern), but schema must match Doomtown entities.
- **Event hub** — Doomtown already has `EventHub` + `EventFactory` + `playerReaction`. Any-phase printed Reacts queue `createReactionTransitionEvent` and reuse that hub ([create-deed pattern-react](../create-deed/pattern-react.md)). Do not invent a parallel listener path.

## Project conventions

- **Pascal Case for class names and file names** — e.g. `Dude.php` / `class Dude`, `ShootoutRound.php`, `CardReact.php`. Studio-required root files (`gameinfos.inc.php`, `states.inc.php`, …) keep their fixed BGA names. **Exception:** printed card catalog files stay `_NNNNN.php` / `Action_NNNNN.php` / `React_NNNNN.php` because `DeckTrait` routes by code — see [`create-outfit`](../create-outfit/SKILL.md) / [`create-dude`](../create-dude/SKILL.md) and `.cursor/rules/pascal-case-names.mdc`. **Printed Reacts** live in their own `React_*` classes (`IHasReacts`), mirroring 7s `Reaction_*` — never as methods on the card class or as hub `Action_*`.
- Backend: PHP (PSR-12 style, strict types when matching Studio/7s5s practice).
- Frontend: `modules/js/Game.js` thin hub (`export class Game`) composing `Setup` / `OnEnteringState` / `OnLeavingState` / `OnUpdateActionButtons` / `PlayerActions` (7s5s mixin split, ES classes); build UI in `setup` via `this.bga.gameArea` — do not use `.tpl` / `view.php` / `.action.php` (deprecated for new projects). Status-bar titles use `this.bga.statusBar.setTitle` — do **not** call 7s `updatePageTitle()` (missing on the new Game class; buttons can still appear while the prompt stays blank). `playerReaction` `descriptionmyturn` in `states.inc.php` is empty; paint args from enter **and** `onUpdateActionButtons` (ACTIVE_PLAYER runs buttons first).
- Deploy: SFTP to BGA Studio (no local npm build required unless this repo later adds one).
- Prerequisites: complete BGA Studio tutorials (Reversi / Hearts) before deep framework work — same advice as 7s5s README.
- Journal: **required** — follow `.cursor/rules/journal.mdc` (same discipline as 7s5s `CLAUDE.md` § REQUIRED: Journal). Path `.cursor/journal/YYYY-MM-DD-NN-topic.md`; capture WHY; work isn't finished until it's journaled.

## Anti-patterns

- Cloning `modules/php/theah/` wholesale and renaming files to “Weird West” while keeping city-claim / renown / duel-threat semantics.
- Using 7s5s card skills (`create-character`, `create-risk`, …) as Doomtown card recipes — those encode 7s5s ability shapes. Use this repo’s [`create-outfit`](../create-outfit/SKILL.md) / [`create-dude`](../create-dude/SKILL.md) / [`create-deed`](../create-deed/SKILL.md) / [`create-action`](../create-action/SKILL.md) / [`create-spell`](../create-spell/SKILL.md) instead; borrow only progressive-disclosure *layout* from 7s.
- Skipping Studio docs because “7s5s already does it.”
- Mixing pirate flavor into Doomtown player-facing strings.
- Naming new *framework* classes/files in snake_case, kebab-case, or inventing Pascal names for printed cards that must stay `_NNNNN.php` for DeckTrait routing.

## Quick start for a new feature

```
Feature: [Doomtown rule or UI piece]
DT2e rulebook: misc/Assets/rulebook.txt (then PDF if needed) — [section consulted]
Studio docs pages consulted: [URLs under doc.studio.boardgamearena.com]
7s5s pattern studied: [files / concept — structure only]
Doomtown domain objects: [outfit / dude / deed / …]
States / actions / notifs planned: […]
Theme check: weird west only — yes/no
```
