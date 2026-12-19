# Yan Li's Tailoring (`_24112`) — Controller Noon Boot +1 influence (`TurnInfluence`)

## Context
Printed text on `24112.jpg`: **Controller Noon, Boot:** Give a dude +1 influence.
Keyword: **Private** (already handled by `isPrivateLocation`).
Stats verified against JPG: **Cost 3 / Control 1 / Production 2** (blue/white poker chip on left = 1 Control, bottom-right Ghost Rock = +2 Production, bottom-left coin = 3 Cost). *(Corrected 2026-12-19: the original 2026-12-17 note misread the JPG as Control 2 / Production 1 and changed `Production` to `1` while leaving `Control` at `1`, causing `_24112_Test` to fail.)*

## Decisions (WHY)

### 1. Duration = End of turn (`TurnInfluence`), not permanent
User confirmed the cardinal rule (matching DT2e §4.7):
- **Noon abilities** last until end of turn (Nightfall) unless text specifies otherwise.
- **Shootout abilities** last until end of shootout.
- **Reacts and Resolutions** specify their duration.

Added `Dude::$TurnInfluence` mirroring `Dude::$TurnControl`, folded into `LocationTrait::refreshDudeAttachmentBonuses()` (`$dude->Influence + $dude->TurnInfluence` before goods and continuous ability bonuses).
- **WHY fold into refresh:** Attachment attach/detach and CP changes rebuild `ModifiedInfluence` from printed `Influence`. Keeping `TurnInfluence` in the rebuild ensures mid-turn refreshes never drop the +1 influence, and automatically queues `EventCardInfluenceChanged` on both grant and Nightfall clear without a parallel event path.
- **WHY deed control re-check:** `addTurnInfluenceToDude` and `clearTurnInfluenceOnDude` call `applyDeedControlCheck($deedId)` when the Dude is at a `Deed-{id}` seat so a +1 influence swing immediately flips contested deed control (and reverts at Nightfall).
- **WHY sweep in `EventHub` on `EventNightfallRefresh`:** Same rationale as `endTurnControlForPlayer` — expiry does not depend on Yan Li's Tailoring still being in play at Nightfall.

### 2. Broad targeting ("a dude")
Card text says "Give a dude +1 influence" with no "nearby", "your", or "opposing" restriction. Eligible targets = `getAllInPlayDudes()` (any controller, any play location).

### 3. `dudeInfluenceChanged` notification
Mirrors `notif_dudeControlChanged` on the client: updates `updateDudeInPlayStats(args.dude)` and `updateControlInfluence(playerId, control, influence)`.
- **WHY `player_id` = target dude's controller (not actor):** If Alice boosts Bob's dude, Bob's player panel influence total changes, not Alice's.

### 4. Single-step Actin' flow
Unlike `_24113` (modal give/remove), `_24112` has one effect, so one GameState (`HIGH_NOON_24112 = 4024112`, `State_highNoon24112`) reusing the `actinDude` picker chrome + Confirm/Back. Boot cost goes through `EventCardBooted` only (no duplicate manual boots log).

## Shipped
- `Dude::$TurnInfluence` + `clearTurnInfluence()` + `turnInfluence` property
- `LocationTrait`: `addTurnInfluenceToDude`, `clearTurnInfluenceOnDude`, `notifyDudeTurnInfluenceEnded`, `endTurnInfluenceForPlayer`, folded into `refreshDudeAttachmentBonuses`
- `EventHub`: Nightfall sweep calls `endTurnInfluenceForPlayer`
- `Notifications.js`: `dudeInfluenceChanged`
- `_24112`, `Action_24112`, `State_highNoon24112`, `States.php`, `states.inc.php`, `FrameworkActionsTrait.php`, `.dt2.js` state layers
- `tests/regression/dt2/_24112_Test.php`
- Updated `.cursor/skills/create-deed/` (`SKILL.md`, `pattern-b.md`, `wiring.md`, `references.md`, `checklist.md`) with Cardinal Duration Rule, `TurnInfluence` / `dudeInfluenceChanged` (target controller `player_id`) / deed control re-check, single-step `_24112` exemplar, and World listener spy note for drained events.
