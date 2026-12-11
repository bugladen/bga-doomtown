# Dude ace: Boot Hill flight + ghost seat (Jessica 24090 Job)

User report: Jessica's Job aced the mark fine server-side, but live client showed no animation and the splayed location kept a ghost where the dude stood.

## Cause
`notif_cardAced` (Notifications.js) still had the legacy Dude branch from before the 13-ace-boot-hill-animation work: it removed `#dt-dude-{id}` (an id nothing creates) and the *first* `[data-card-id]` in the document, never called `removeCardNode` / `refreshLocationStackMetrics`, and the flight was gated on `!isDude`. So: no flight, and the splayed location stack never re-measured -> ghost.

## Fix (client only, no PHP change)
Dudes now take the same path as non-Dudes: `removeCardNode` (also lifts a Dude's goods wrapper), goods/location stack metric refresh, gamedatas + cardProperties cleanup, then `animateCardToBootHill`. Queue release: 150ms after a flight; Dudes with no flight keep the old 600ms beat.

WHY I dropped the 13-note's reason for excluding Dudes ("casualty aces happen mid-shootout, board seat hidden"): `notif_cardDiscardedFromPlay` already does the identical thing for casualty-discarded Dudes (flies from the board rect, falls back to no flight when width is 0), so ace is just consistent with discard. Haven't eyeballed a mid-shootout casualty ace in the browser — if the flight looks wrong there, gate on the shootout panel being open rather than reverting the removal fix.

Not browser-tested; `node --check` passes. No PHP touched, so no new regression suite (harness can't exercise the JS).
