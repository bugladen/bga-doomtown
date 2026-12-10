# cardAced: Boot Hill flight + proper client removal (Mugging 24216)

Bug: Mugging success aced 2 goods; server moved them to Boot Hill (refresh showed it) but live client did nothing visible.
PHP `aceCardFromPlay` already sent `cardAced` — the gap was the client. `notif_cardAced` called a nonexistent `removeDudeFromBoard`, fell back to removing only the first `[data-card-id]`, never refreshed goods-stack metrics, never updated the Boot Hill count, and wrote `bootHill` onto the *acting* player (Mugging: acting != owner).

Changes:
- `notif_cardAced` (Notifications.js) now mirrors `notif_cardDiscardedFromPlay` for non-Dudes: capture rect (shootout clone or board seat) -> removeCardNode + stack metric refresh + gamedatas cleanup -> `updateBootHillCountDisplay(owner)` -> `animateCardToBootHill`. Registered as dynamic (`null`) duration.
- `animateCardToDiscardPile` got `options.pile` ('boothill'); `animateCardToBootHill` is a thin wrapper. WHY reuse: identical flight, only target icon differs.
- PHP `aceCardFromPlay` sends `owner_id` (pile owner). Casualty-ace path (EventHub) already sends owner as `player_id`, so client uses `owner_id ?? player_id`.
- WHY Dudes are excluded from the flight and keep legacy removal + 600ms beat: casualty aces happen mid-shootout with the panel overlay; flying from the hidden board seat would look wrong, and I couldn't eyeball it. Easy to extend later.
- Test: `_24216_Test` "Success aces booted attachments into the owner Boot Hill...".
- Client-only parts unverified in Studio. Unchanged: still no `reactUsed`-style concerns here.
