# Move destination: keep selected Dude highlighted

## Ask
On `highNoonMoveSelectDestination`, highlight the selected Dude.

## WHY
Step 1 paints the mover yellow (`dt-move-selected`). Entering destination cleared all move UI, so the Dude went dark while cyan destination seats lit up — easy to lose track of who is moving. Same need as Buy Goods keeping the staged hand goods yellow on the attach step.

## Approach
- `dt-move-context` on the locked-in Dude (same yellow chosen aura as `dt-move-selected`, via shared CSS rule).
- Destination click only clears `[data-move-location].dt-move-selected`, not the Dude class.
- Did **not** use white `--dt-select-context` (Call Out / job posse). Those mark *other parties* in a public scene; here the player already chose “this Dude” and yellow is the selected vocabulary. White would read as a different cue mid-flow.
- No `pointer-events: none` — goods splay on the mover must still work (splay-ignores-selection rule).

## Where
`Setup.js` `showHighNoonMoveSelectDestination` / `applyMoveDudeContextHighlight` / `clearMoveDudeUi` / destination click handler; `doomtown.css` `.dt-move-context`.
