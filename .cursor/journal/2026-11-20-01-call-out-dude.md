# Call Out a Dude (DT2e 4.9)

## Why

High Noon needed Call Out to start fights: unbooted leader at the same location as an opposing mark (not at the mark's home). Accept → shootout; refuse → mark boots and runs home. Booted marks cannot refuse.

## What

- States: select leader → select mark → respond (or auto-accept if booted) → shootout begin → form leader posse → form mark posse → shootout plays (pass-only interim) → end → resume High Noon
- Shootout overlay panel on the board shows leader/mark posses
- Private location bounty when joining a shootout you don't own
- Adjacent join boots + moves; same-location join free (even if booted)
- Regression: `tests/regression/framework/CallOutDude_Test.php`

## Interim

Shootout plays are pass-only; sequential passes end the shootout (draw hands / casualties / flee come next).
