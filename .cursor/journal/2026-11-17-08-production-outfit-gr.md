# Production: outfit Ghost Rock collection

## WHY

`PRODUCTION_PHASE` was a stub after the begin/events window. DT2e Production starts with the Dealer and adds outfit (and later deed) production to the stash; the table needs a visible GR flight from the outfit into Available Ghost Rock plus a log line per player.

## What landed

- `stProductionPhase` walks Dealer → clockwise, credits `ModifiedProduction` to stash + available, notifies `production`
- Client `notif_production` + `animateGhostRockFromOutfit` (shared flight helper with ante)
- FakeGame `getPlayerAfter` for Dealer-order tests
- Regression: amounts, order, ModifiedProduction override

## Not yet

- Deed / other-card production in the same pass
- Upkeep phase after Production
