# Deck picker: select first, Confirm locks in

User: deck picker should not auto-lock on first click. Replace the per-gang status-bar buttons with one Confirm that is grayed out until a picker button is pressed. Show the selected deck visually. Confirm sends the deck id and advances.

## Decision

Keep `actPickDeck` as the server lock-in. The client currently calls it from both the picker cards and the status-bar gang buttons. Move that call to Confirm only.

Selection lives on `_deckPickerSelectedId`. WHY keep it on the instance: `onUpdateActionButtons` rebuilds the picker whenever another player acts (multi-active). Rebuilding from `innerHTML = ''` would drop a visual-only class if the id were only on the DOM.

Confirm stays visible and uses the existing `.disabled` class pattern (`refreshShootoutChooseShooterButtons`). User asked grayed until a deck is pressed, so hide-until-selected (move Confirm) is the wrong lever here.

Selected look: yellow chosen outline (`--dt-select-chosen`), same vocabulary as board `.dt-*-selected`. Clicking another deck changes selection; same-deck click stays selected (no toggle-off — Confirm would gray again and feel like a miss-click).

## Not changing

- PHP `actPickDeck` / zombie auto-pick. Server still commits on `actPickDeck` with `deck_id`.
- Duplicate starters still allowed.

## Shipped

- `Setup.js`: picker click selects (`onSelectDeck`); selected class + aria-pressed; Confirm enable/disable.
- `OnUpdateActionButtons.js`: one Confirm, grayed until a deck is chosen. Per-gang status buttons gone.
- `PlayerActions.js`: `onConfirmDeckPick` sends `actPickDeck` with `_deckPickerSelectedId`.
- `doomtown.css`: yellow chosen outline on `.deck-button-selected`.

## Browser

No live BGA table here. Fixture on 8770 used real `doomtown.css`: Confirm started disabled, first deck click highlighted Outlaws and left `locked: none`, switching to Law Dogs moved the yellow outline, Confirm wrote `locked: SDLawDogs`. Deleted the fixture after.

Could not click through a Studio table. Production path is the same select-then-Confirm sequence; BGA `disabled` on the Confirm button is the same class other pick states already use.

## Session end

Client-only change. PHP `actPickDeck` still commits and transitions `deckPicked` once Confirm fires. Feeling: this is the right split — first click was too easy to lock the wrong starter.
