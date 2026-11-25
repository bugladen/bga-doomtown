# Card hover: Abilities + used strikethrough

## WHY

Players need to see which printed Actions are still available without opening Actin'. 7s5s already solved this: property array ships `actions[].{shortName,available}`, text tippy lists them under a separator, used ones get `<s>`, and `actionUsed` notifs flip `available` + rebuild tippy.

## Approach

- **JS** — `appendAbilityRows` hooked from `attachImageTextTooltip` so every card-type tippy gets Abilities when `controllerId` + `actions[]` exist (skip hand). Label `_('Abilities')` per user wording; data still comes from ActionTrait.
- **PHP** — `EventActionUsed` + EventHub `actionUsed` (empty log, UI-only). `CardAbilityTrait::setUsed` queues it (CardAction only). `Action_24012::resolveNoonBoot` uses `setUsed` then `runEvents(true)` so the notif drains before Noon advances.
- **Client** — `notif_actionUsed` / `actionAdded` / `actionRemoved` mirror 7s5s.

## Alternatives considered

- Notify directly from `setUsed` without an event: simpler, but breaks the EventHub pattern Nightfall refresh already rides (setUsed during `EventNightfallRefresh` → queued ActionUsed drained in same loop).
- Gold-bar image overlay like 7s image-hover pref: Doomtown has no image-only hover pref yet; text table is enough.

## Gotcha

`resolveNoonBoot` used to assign `$action->Used = true` after boots without notifying. Hover would stay "available" until full reload. Always go through `setUsed` + drain.

## Tests

Card_Base_Test (actions in props), EventFactory_Test (ActionUsed), _24012_Test (used + refresh notifs).
