# BGA patterns to study in `../7s5s`

Official framework behavior always comes from [BGA Studio docs](https://doc.studio.boardgamearena.com/). Use 7s5s to see how a large card game applies those docs in practice.

Sibling path (from this repo): `../7s5s`.

## Read first

| File | Why |
|---|---|
| `../7s5s/.cursor/rules/how-the-code-fits-together.mdc` | Short state-machine primer |
| `../7s5s/CLAUDE.md` | Layout overview, traits, testing, deploy |
| `../7s5s/README.md` | Studio sandbox + SFTP workflow |
| [doc.studio.boardgamearena.com](https://doc.studio.boardgamearena.com/) | Canonical APIs (prefer over memory) |

## Framework surface map

| Concern | 7s5s location | Steal this idea | Redesign for Doomtown |
|---|---|---|---|
| Meta | `gameinfos.inc.php`, `gameoptions.json`, `stats.json` | Publisher/BGG/player counts, options, stats keys | Doomtown name, outfits, victory stats |
| States table | `states.inc.php` + `modules/php/States.php` | Named constants; hub states + card-specific states | Gamblin' / Upkeep / High Noon / Sundown (+ shootout subgraph) |
| State behavior | `StatesTrait.php`, `modules/php/States/<exp>/State_*.php` | Hub `stRunEvents` + per-card GameState classes | Per-ability Noon/Shootout states as needed |
| Game table | `modules/php/Game.php` | Phase/location constants, Deck usage, `moveCard` discipline | Ghost rock, boot, streets, town square |
| World model | `modules/php/theah/Theah.php` + `DB.php` | In-memory card world + DB sync | Town / street / posse model (new names) |
| Events | `EventFactory.php`, `theah/events/`, `EventHub.php` | Queued events + reaction windows | Only if Doomtown interrupts need the same |
| Cards | `modules/php/cards/` + type base classes | One class per card; actions/reactions as composites | Dude / Deed / Goods / Spell / Action bases |
| Client entry | `seventhseacityoffivesails.js` | Setup, state dispatch, notifs | `doomtown*.js` (or Studio-generated name) |
| Client state UI | `modules/js/OnEnteringState*.js`, `OnUpdateActionButtons*.js` | Per-state selection UI + buttons | High Noon plays, call outs, shootout rounds |
| Notifs / templates | `Notifications.js`, `Templates.js`, `Utilities.js` | Animate moves, log tooltips | Boot/unboot, posse, poker hand reveal |
| Schema | `dbmodel.sql` | `card` + serialized blob; extra tables for combat | Lowball / shootout / draw-hand tables as needed |
| Tests | `tests/run.php`, `tests/regression/` | Local PHP harness without PHPUnit | Add when core loop exists |
| Deploy hygiene | `.githooks/`, SFTP ignore list in README | Pre-commit guards; ignore `.cursor`/tests on upload | Doomtown-specific hooks later |

## State machine pattern (structure only)

7s5s centers on `states.inc.php`:

1. **game** — auto `action` on enter
2. **activeplayer** — one player; `possibleactions` + `args`
3. **multipleactiveplayer** — all must act; then shared `action`

Useful structural habits:

- Framework “hub” states stay as array entries in `states.inc.php`.
- Card/ability interactive steps can be GameState classes under `modules/php/States/…` (Studio discovery).
- Event-resolution hubs often fan out to named transitions (`reaction`, `pay`, card ids, `endOfEvents`).
- Empty transition key `""` only when it is the **only** transition; otherwise always named `nextState('done')` etc.

Do **not** copy 7s5s phase IDs or city-location constants into Doomtown.

## Event hub pattern (optional but proven)

When many cards listen to the same moment (card moved, ability used, phase began):

1. Create typed event objects.
2. Queue via a factory.
3. Drain in a `game` state (`stRunEvents`-style).
4. Offer reaction/pay substates when a listener needs a player choice.
5. Resume the hub until empty, then advance the phase.

Use this for Doomtown if Noon abilities, shootout interrupts, or “when X happens” text need the same orchestration. Otherwise keep simpler direct transitions for early scaffolding.

## Client wiring pattern

For each interactive state:

1. PHP `args*` returns what the active player may click.
2. JS `onEnteringState` / expansion-specific overlay enables selection.
3. JS `onUpdateActionButtons` adds confirm/cancel/pass.
4. `PlayerActions` (or equivalent) ajax → PHP `act*`.
5. PHP mutates + `notifyAllPlayers` / `notifyPlayer`.
6. JS notification handlers update DOM.

Match Studio’s expected method names and ajax patterns from the docs.

## Naming difference (important)

7s5s often uses numeric / underscore card files (`_01021.php`, `Action_01026.php`). **Doomtown does not.** This project uses **Pascal Case** for class names and matching file names (`Dude.php`, `ActionCallOut.php`). Study 7s5s for wiring patterns; when creating files here, follow `.cursor/rules/pascal-case-names.mdc`.

## What not to lift verbatim

- Namespaces `Bga\Games\SeventhSeaCityOfFiveSails\…`
- `Theah`, city locations, renown/crew/panache/duel-threat schema
- Expansion folders `_7s5s` / `tac` / `faf` / `bas` / `cad`
- Card-creation skills under `../7s5s/.claude/skills/create-*` (7s5s ability shapes)
- Pirate UI chrome and faction flags
- 7s5s `_NNNNN.php` / leading-underscore numeric file naming

## Suggested Studio doc topics to open alongside 7s5s

Browse from the docs home and open pages for:

- Game meta-information (`gameinfos`)
- Game states / state machine
- Players actions and zombie mode
- Notifications
- Deck component / cards material
- Game options & preferences
- Game statistics
- JavaScript framework / Dojo usage
- Studio management (reload game infos, upload, tables)

Always start from: [https://doc.studio.boardgamearena.com/](https://doc.studio.boardgamearena.com/)
