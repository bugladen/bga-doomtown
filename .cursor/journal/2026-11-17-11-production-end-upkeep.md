# Production end → Upkeep begin + pay

## WHY

After outfit production collection, the day needs a Production-end reaction window, then Upkeep begin/events, then actual Dude upkeep payment — same begin/drain / end/drain pattern as Gamblin' → Production. DT2e Upkeep deducts each in-play Dude's `ModifiedUpkeep` from Available Ghost Rock with a visible flight from the player panel onto the Dude.

## What landed

- Flow: `PRODUCTION_PHASE` → `PRODUCTION_PHASE_END` → `PRODUCTION_PHASE_END_EVENTS` → `UPKEEP_PHASE_BEGIN` → `UPKEEP_PHASE_BEGIN_EVENTS` → `UPKEEP_PHASE`
- `EventProductionPhaseEnd` / `EventUpkeepPhaseBegin` + factory + reaction suites
- `stUpkeepPhaseBegin` sets `PHASE_UPKEEP` and notifies `phaseChange`
- `stUpkeepPhase` pays `ModifiedUpkeep` Dealer-order; log per Dude + remaining Available GR
- Client `notif_upkeep` + `animateGhostRockToDude`

## Not yet

- Choice to skip unpaid Dudes / discard unpaid
- Upkeep phase end → High Noon
- Deed production in Production pass
