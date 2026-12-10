# jobFormLeaderPosse: "Next" -> "Confirm", last on the row

User: rename the step 1–3 "Next" button to "Confirm" and make it the last button.

- `refreshJobFormPosseButtons` (Setup.js): label `_('Confirm')` for leader steps 1–3; the done button is now added *after* Join Posse / Remove from Posse. BGA appends buttons in call order, so ordering = call order.
- UPDATE: user reversed the rename — label is "Done" (not "Confirm"). Removed the step-based Next/Done ternary entirely; label is just `Done` (leader) / `Done opposing` (mark). Still added last on the row.
- UPDATE 2: "Done opposing" -> "Done" too (jobFormMarkPosse). `doneLabel` is now always `_('Done')`.
- WHY reorder applies to all labels ("Done", "Done opposing" too): keeps the row consistent; the user only named Next but a button that moves between states would be jarring. Easy to scope down if they object.
- JS only, no harness -> needs Studio eyeballing. No PHP touched, so no regression test added.
