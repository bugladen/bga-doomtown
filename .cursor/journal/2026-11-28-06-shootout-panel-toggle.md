# Shootout panel show/hide toggle

## Ask

Shootout panel covers Town Square so dudes there can't be clicked to join a posse. Need a toggle icon to show/hide the panel.

## WHY this shape

- Overlay is already `pointer-events: none` with the panel `auto` — hiding the panel body is enough to free the board; no need to tear down the overlay.
- Collapse is CSS-class only (`dt-shootout-panel-collapsed`), not a rebuild. WHY: shooter/casualty/flee pick handlers live on posse nodes inside the body; destroying/rebuilding on toggle would drop those listeners until the next state enter.
- Preference `_shootoutPanelCollapsed` survives `showShootoutPanel` rebuilds (posse updates / notifs) so the panel does not pop back open mid-join. Reset to open on `hideShootoutPanel` so the next shootout starts visible.
- Collapsed chip parks top-right (`overlay-collapsed` → `justify-content: flex-end`). WHY: Town Square is top-center; a centered slim bar would still sit on it.

## UI

- Header: centered "Shootout" + absolute ▴/▾ button (`Hide` / `Show shootout panel` via `_()`).
- Collapsed: title + ▾ chip only; body `display: none`.

## Not doing

- Auto-collapse on form-posse enter — user asked for an explicit toggle; auto-hide could surprise when reviewing posse composition.

## Follow-up: reopen on dude join (2026-11-28)

User: if the panel is toggled closed and a player adds a dude to a posse, open it.

WHY: Collapse exists so you can click Town Square dudes; once a join lands, the interesting feedback is the posse strip itself — leaving it collapsed hides the result of the action you just took (and opponents' joins).

Implementation: `notif_posseJoined` and `notif_posseFormed` clear `_shootoutPanelCollapsed` before `applyPosseNotif` → `showShootoutPanel` rebuilds expanded. Formed covers Done Forming Posse. Still keep collapse across other rebuilds (state enter, casualty, etc.) so mid-form board picking isn't interrupted by unrelated refreshes.