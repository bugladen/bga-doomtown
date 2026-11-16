# TOSS_COIN — opening Dealer

## WHY

DT2e setup step 2: toss a coin (or equivalent) to pick who is Dealer heading into the first turn. That Dealer only matters through the first Gamblin' phase; afterward Lowball chooses Dealer each day. Without this, clockwise-from-Dealer order for later setup (starting gang / Grifters) and the opening Gamblin' window has no anchor.

Physical rulebook puts the toss *before* reveal outfits. BGA already materializes outfits in `BUILD_TABLE` after deck pick, so the toss lands after `SETUP_TABLE_EVENTS` and still sets Dealer for everything that follows.

## What landed

- State `TOSS_COIN` (`tossCoin`) after setup events
- `stTossCoin` — `bga_rand` among seated players → `globals[DEALER]` → `changeActivePlayer` → `notif_dealer`
- `getAllDatas.dealer` for refresh / reconnect
- Transition still placeholders to `END_GAME` until choose starting dudes

## Not yet

- Choose starting dudes (up to 5, ≤ stash)
- Opening 5-card play hand + Grifter reacts (Dealer-first)
- Gamblin' day loop (Lowball replaces coin-toss Dealer)
