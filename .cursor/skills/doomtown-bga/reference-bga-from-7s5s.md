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
| State behavior | `StatesTrait.php`, `modules/php/States/<exp>/State_*.php` | Hub `stRunEvents` + per-card GameState classes | `StatesTrait` for `st*`; per-ability Noon/Shootout states as needed |
| State args | `ArgumentsTrait.php` | All `arg*` / `args*` live in the trait | Same — client payloads for each interactive state |
| Game table | `modules/php/Game.php` | Phase/location constants, Deck usage, `moveCard` discipline | Ghost rock, boot, streets, town square |
| Player actions | `FrameworkActionsTrait.php` | All `act*` handlers live in the trait, `use`d by `Game` | Same split — keep `Game.php` for setup/datas |
| Zombie turns | `ZombieTrait.php` | `doZombieTurn` per state; thin `zombieTurn` on `Game` | Same — never `getCurrentPlayerId()` on the cron path |
| World model | `modules/php/theah/Theah.php` + `DB.php` | In-memory card world + DB sync | Town / street / posse model (new names) |
| Events | `EventFactory.php`, `theah/events/`, `EventHub.php` | Typed `EventFactory::create…` + queued drain + reaction windows | `modules/php/EventFactory.php` + `world/events/` + `EventHub` — grow factories as Doomtown events land |
| Cards | `modules/php/cards/` + type base classes | One class per card; actions/reactions as composites | Dude / Deed / Goods / Spell / Action bases |
| Client entry | `seventhseacityoffivesails.js` (legacy AMD mixins) | Setup, state dispatch, notifs | `modules/js/Game.js` thin hub (`export class Game`) — docs forbid `.tpl` / `view.php` for new projects |
| Client mixins | dojo `Setup` / `OnEnteringState*` / `OnLeavingState*` / `OnUpdateActionButtons*` / `PlayerActions` | One concern per file, mixed into gamegui | ES inheritance: `Utilities` → `Notifications` → `Setup` → `OnEnteringState` → `OnLeavingState` → `OnUpdateActionButtons` → `PlayerActions` → `Game` |
| Client state UI | `modules/js/OnEnteringState*.js`, `OnUpdateActionButtons*.js` | Per-state selection UI + buttons | Same filenames under `modules/js/`; grow switches (or later expansion files) for High Noon / shootouts |
| Notifs / templates | `Notifications.js`, `Templates.js`, `Utilities.js` | Animate moves, log tooltips | Build HTML in `setup` via `this.bga.gameArea`; boot/unboot, posse, poker hand reveal |
| Schema | `dbmodel.sql` | `card` + serialized blob; extra tables for combat | Lowball / shootout / draw-hand tables as needed |
| Tests | `tests/run.php`, `tests/regression/` | Local PHP harness without PHPUnit | `tests/` (FakeGame + `framework/` + `dt2/` suites); run `php tests/run.php` |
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
4. `this.bga.actions.performAction('act…', …)` → PHP `act*` (auto-wired; no `.action.php`).
5. PHP mutates + `notifyAllPlayers` / `notifyPlayer`.
6. JS `notif_*` handlers (via `this.bga.notifications.setupPromiseNotifications`) update DOM.

Match Studio’s expected method names and action patterns from the docs.

**Do not copy 7s client title helpers blindly.** 7s `playerReaction` sets `gamedatas.gamestate.descriptionmyturn` and calls `updatePageTitle()`. Doomtown’s new BGA Game class paints with `this.bga.statusBar.setTitle`. `alwaysMergePrivate()` also flattens `_private.active.args` — unwrap with `resolvePlayerReactionArgs`, not only `args._private`.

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
