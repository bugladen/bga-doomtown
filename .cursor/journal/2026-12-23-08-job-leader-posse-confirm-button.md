# jobFormLeaderPosse & jobFormMarkPosse: Red "Confirm Posse Choices (N)" button

## What changed
- `modules/js/Setup.js` (`refreshJobFormPosseButtons`): for both `jobFormLeaderPosse` and `jobFormMarkPosse`, the Done button (`actDoneFormingJobPosse-btn`) now uses `color: 'alert'` (red) and label `_('Confirm Posse Choices (${count})')` showing the number of dudes currently in the forming side's posse (`args.leader_posse.length` / `args.mark_posse.length`).

## WHY
- User requested distinguishing the commit button in both job posse-formation states in red with explicit `"Confirm Posse Choices (N)"` text so players see how many dudes are in their posse and don't accidentally finalize early.
