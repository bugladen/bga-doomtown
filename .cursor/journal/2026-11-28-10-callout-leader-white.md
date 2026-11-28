# Call Out: white context highlights

## Ask

1. `highNoonCallOutSelectMark` — calling-out dude white while picking mark
2. `highNoonCallOutRespond` — both caller and mark white

## Why / cause

Mark-select already stashed `_callOutLeaderId` but never painted it. Respond only showed Accept/Refuse buttons — no board cue for who faced whom.

## Fix

- Token `--dt-select-context: #ffffff`
- Class `.dt-callout-context` (renamed from brief `.dt-callout-leader` — both parties share it)
- `_callOutContextIds` Set: mark-select = `[leader]`; respond = `[leader, mark]`
- `applyCallOutDudeHighlights` paints context white; selectables stay cyan/orange
- `clearHighNoonCallOutRespond` now goes through `clearCallOutUi` so white clears on leave

WHY white: cyan = available, orange = chosen, white = locked-in context. Not clickable.

## Everyone sees white

Removed the active-player early-return before context paint. Mark-select / respond now set `_callOutContextIds` and apply white for all clients; cyan picks + Accept/Refuse/Cancel stay gated on `isCurrentPlayerActive()`.

WHY public: call-out is a table event — opponents/spectators need to see who faces whom, not only the chooser.

## Unfinished

Studio deploy to verify.
