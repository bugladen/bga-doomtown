# Client JS module split (7s5s pattern)

## WHY

`Game.js` had grown past 1700 lines with setup, state hooks, hand UI, animations, and `act*` submitters mixed together. 7s5s already splits these concerns into dojo mixins (`Setup.js`, `OnEnteringState.js`, `OnLeavingState.js`, `OnUpdateActionButtons.js`, `PlayerActions.js`). Doomtown already used ES class inheritance for `Utilities` → `Notifications` → `Game`; extend that chain instead of inventing a new composition style.

## What landed

Inheritance chain:

`Utilities` → `Notifications` → `Setup` → `OnEnteringState` → `OnLeavingState` → `OnUpdateActionButtons` → `PlayerActions` → `Game`

| File | Role |
|---|---|
| `Utilities.js` | Shared helpers + day/phase/stash/ante chrome + Ghost Rock flight animations (so Notifications can call them on `this`) |
| `Setup.js` | `setup*` + hand stocks + deck picker + upkeep discard panel |
| `OnEnteringState.js` / `OnLeavingState.js` / `OnUpdateActionButtons.js` | State UI hooks |
| `PlayerActions.js` | `onPickDeck` / confirm / core-deed-side `act*` submitters |
| `Game.js` | Thin hub: debug helpers + constructor |

## Not behavior change

Method bodies moved as-is; no game-rule or UI behavior intended to change.
