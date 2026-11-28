# Skip `__wakeup` while pre-production

## Decision

User: do **not** implement `__wakeup` for new cards. Game is still in development / Studio testing — no live BGA tables carrying old serializations.

## WHY

`__wakeup` only exists to revive `Actions === []` on cards that were already serialized in an in-flight table before Actions were added to the class. In Studio, restarting the table (or starting a new game) reconstructs from `__construct`. Adding wakeup + wakeup tests on every Action card is noise until production deploys matter.

## What changed

- create-outfit / create-dude skills: wakeup marked **skip by default**; pattern exemplar comments + checklist / wiring / references updated.
- Existing `__wakeup` on _24009 / _24012 / _24078 / _24085 / _24181 left in place (harmless); do not copy for new work; may strip later if desired.

## Removed from classes (same session)

User asked to strip existing wakeups. Removed `__wakeup` from:

- `_24009`, `_24012`, `_24078`, `_24085`, `_24181`

and their wakeup regression cases. Affected suites green (70 cases).

## For next agent

New Action cards: constructor `Actions` only. No wakeup method, no wakeup regression case — unless User asks for live-table migration support.
