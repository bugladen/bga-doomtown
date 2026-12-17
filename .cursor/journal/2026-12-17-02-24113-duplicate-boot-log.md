# `_24113` duplicate "X boots Y" log

## Symptom
B & B Attorneys Noon resolve put two identical boots lines in the game log.

## Cause
`Action_24113::resolveBountyMode` sent a manual `notifyAllPlayers('message', … boots ${deed_inject_code})`, then queued `EventCardBooted`. `EventHub::handleCardBooted` always notifies `cardBooted` with the same `${player_name} boots ${card_inject_code}` text → duplicate.

## Fix
Drop the manual message. Boot log comes only from EventHub (Law Dogs `_24009` pattern: effect-specific message separately, boot via event only).

## WHY keep EventHub path
Need `EventCardBooted` for Booted mutation + client `notif_cardBooted` rotate; skipping the event to "fix" the log would break animation/state. De-dupe the notify, not the event.

## Regression
`_24113_Test` add-resolve case asserts exactly one `cardBooted` and no leftover `message` boots notify with `deed_inject_code`.

## Note
Some other Boot Actin' cards (`_24078`, `_24081`, …) still send a *flavor* message ("boots X in Town Square") *plus* EventHub's generic boots line — two different sentences. Only `_24113` duplicated the same generic line. Don't "fix" those unless product wants a single log style.
