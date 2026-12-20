# Move Dude duplicate Cancel/Confirm buttons

## Problem
In `highNoonMoveSelectDude` ("You must choose a Dude to move"), the status bar showed doubled buttons: `Cancel Confirm Cancel Confirm`.

## Cause & Fix
Both `OnEnteringState.js` and `OnUpdateActionButtons.js` call `showHighNoonMoveSelectDude()`, which calls `refreshHighNoonMoveSelectDudeButtons()`. Previously it cleared buttons with `document.getElementById(id)?.remove()`, which only removes a single matching node when duplicate ids are present in the DOM.

Switched both `refreshHighNoonMoveSelectDudeButtons()` and `refreshHighNoonMoveSelectDestinationButtons()` in `modules/js/Setup.js` to use `this.bga.statusBar.removeActionButtons()`, matching the existing Trade Goods fix (`refreshHighNoonTradeSelectLocationButtons`).
