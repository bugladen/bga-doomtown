# jobFormLeaderPosse & jobFormMarkPosse: Red "Confirm Posse Choices" button

## What changed
- `modules/js/Setup.js` (`refreshJobFormPosseButtons`): for both `jobFormLeaderPosse` and `jobFormMarkPosse`, the Done button (`actDoneFormingJobPosse-btn`) now uses `color: 'alert'` (red) and label `_('Confirm Posse Choices')`.

## WHY
- User requested distinguishing the commit button in both job posse-formation states in red with explicit `"Confirm Posse Choices"` text so players don't accidentally finalize their posse early.
