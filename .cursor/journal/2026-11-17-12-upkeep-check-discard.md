# Upkeep check + discard unpaid Dudes

## WHY

DT2e Upkeep (rulebook p.18): pay upkeep on cards you wish to keep; **discard** any with unpaid upkeep (not Boot Hill). Zero-upkeep cards cannot be discarded this way. Before paying, players who cannot cover total ModifiedUpkeep must choose which Dudes to discard.

## What landed

- Flow: `UPKEEP_PHASE_BEGIN_EVENTS` → `UPKEEP_CHECK` → (`UPKEEP_DISCARD_DUDES` → events/reactions → check again)* → `UPKEEP_PHASE`
- `stUpkeepCheck` Dealer-order affordability; resume via `UPKEEP_CHECK_PLAYER`
- Middle-screen discard panel (grey overlay): selectable Dudes, running Available GR vs remaining upkeep, Confirm
- `EventCardDiscardedFromPlay` + EventHub → owner **discard pile** + `cardDiscardedFromPlay` notif
- Reaction suite on `UPKEEP_DISCARD_DUDES_EVENTS`

## Not yet

- Bank debt repay before Dude upkeep
- Attachments leaving play with discarded Dudes
- Upkeep phase end → High Noon
