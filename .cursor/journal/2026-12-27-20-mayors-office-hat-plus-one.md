# Mayor's Office vs Fancy New Hat on the live table

Last catalog pass listed Mayor's Office as a consumer of the hat veto. User first reported Mayor's Office altering a dude with 24179. That play was **+1**, which the hat allows. User then tried **−1** and the hat still let it happen.

## First play (legal)

Table 1029000: BugLaden0 bought Fancy New Hat onto Pancho Castillo. BugLaden1 used Mayor's Office for +1. Badge 4 = printed 2 + hat 1 + temporary 1. DT2e / FAQ: hat only blocks reductions.

## Second play (bug)

04:10 PM: BugLaden1 boots Mayor's Office, "Pancho Castillo gets **-1** influence until Nightfall". Badge dropped 4 → 2, BugLaden0 panel Influence 5 → 3. Opposing −1 should have thrown.

The 4 → 2 drop is two points: previous TurnInfluence +1 plus the illegal −1 leaves TurnInfluence 0, but the badge/panel moved as if two influence left. After a legal veto this table state is already dirty; Nightfall or a reload is the clean retest.

## WHY local tests missed the table

Local `_24179_Test` passed, including a fresh `World` rebuild. The live table was **not running that PHP**.

SFTP download from Studio before the fix:

- `_24179.php` was still the stub: printed +1 influence, **no** `eventCheck`
- `Action_24105.php` had no `eventCheckAbilityInfluenceReduction`
- `LocationTrait.php` had no reducing-event helper
- `World.php` did not load `Dude-{id}` stacks
- `EventCardInfluenceReducing.php` was **missing** on the server

Agent writes / previous session implementation never reached Studio. `uploadOnSave` does not fire for those writes. Hat +1 on the board was the stub's printed Influence, which made the immunity look shipped when it was not.

I uploaded the seven PHP files the veto needs and re-downloaded them: Studio `_24179` now has `eventCheck`, the reducing event class exists, Mayor's Office checks before boot.

## Test gap I closed

`testOpposingMayorsOfficeMinusRejected` kept the hat in World RAM from attach. Added `fresh World still rejects opposing Mayor's Office -1`, which rebuilds World the way a BGA click does. Full suite 1205 passed.

## Retest

Mayor's Office on this table is already booted from the illegal −1. After Nightfall, opposing −1 on Pancho with the hat should error, leave the deed unbooted, and leave influence unchanged. Own −1 and opposing +1 still apply.

## Do not "fix" by changing hat rules

The live failure was stale Studio files, not a rules miss. Do not broaden the hat to block +1.
