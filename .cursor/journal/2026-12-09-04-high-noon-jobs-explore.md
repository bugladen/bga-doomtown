# High Noon hand plays + Jobs exploration

Parent asked for a map of Noon plays from hand, Job framework status, Action card wiring, call-out/posse reuse, free state IDs.

## Orientation
Prior today: Ike `_24079`, deed production. Older journals cover Buy Goods / Build Deed / Learn Spell / Call Out / Mahogany posse-join with job `context` note.

## Findings (WHY they matter for Jobs)

### No Job framework yet
- Card stubs only: printed `Noon Job` text on Action/Dude/Deed cards (`_24216`, `_24090`, `_24073`, …). No `JobTrait`, no `JOB_*` globals/states, no play path from hand.
- `EventDudeJoinedPosse` already has `context: 'job'` + skill docs say fire sites must use it — deliberate hook for when Jobs land. Do not invent a second join event.

### Two different "Action" concepts
1. **Card type `Action`** (`modules/php/cards/Action.php`, `TypeCode = 'action'`) — hand cards like Mugging. Instantiated via `DeckTrait::getCardClassName` → `_NNNNN`. In starters via `StarterDecks.php` codes. **Cannot be played from hand yet** — High Noon buttons have no Play Action.
2. **Actin' / `CardAction`** — printed Noon abilities on *in-play* cards (`Action_24009` etc.). Hub: `HIGH_NOON_ACTIN_CHOOSE_ACTION` (225) → `transitionToChosenNoonAction`.

### Hand plays that exist
Goods/Deed/Spell/Dude: enter from `HIGH_NOON` → select → pay stash → attach/place → `advanceHighNoonAfterPlay`. They leave the hand into play (not discard). Action Jobs will typically discard the Action card after paying — new path.

### Reuse vs new
**Reuse:** call-out leader/mark staging, shootout begin/posse/`fireDudeJoinedPosse`, `advanceHighNoonAfterPlay`, Actin' list pattern for in-play Jobs, mark-select UI patterns.
**New:** Job announce+costs, mark types (dude/location/TS), job posse sequence (rulebook differs from shootout), unopposed success, success resolution, hand Action play+discard, states/globals/UI.

### Free state IDs near HN/shootout
228–229, 231–239, 241–249, 263–269. Avoid 220 (`SUNDOWN_BEGIN`). Card GameStates keep `4+code` / `5+code` pattern.
