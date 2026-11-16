# CHOOSE_STARTING_DUDES

## WHY

DT2e setup step 4: after outfits and the Dealer coin toss, each player secretly searches **their chosen deck** for a starting gang (up to five dudes, optional one Core deed, ≤ Available Ghost Rock). Without this state the table still ended after TOSS_COIN.

## What landed

- States: `CHOOSE_STARTING_DUDES` → `AFTER_STARTING_DUDES` → optional `CHOOSE_CORE_DEED_SIDE`
- Candidates come only from `Deck-{playerId}` (the deck picked earlier): all Dudes + Core Deeds → private `Hand-{playerId}`
- Server validation via `UserException` (max 5 dudes, one Core, one Grifter, no illegal Gadgets, cost ≤ Available GR, faction/drifter)
- Selected dudes splay on the Outfit; Core deed gets a left/right placement state
- Client: bga-cards `HandStock` multi-select with Ghost Rock tally in the title bar

## Not yet

- Grifter React after play hands are drawn
- POST-A-TRON invent skill check when included
- Core/Grifter keywords missing from many WWE card PHP files (filter still correct when keywords exist)

## HandStock orphan fix

bga-cards logged "card element exists but is not attached to any Stock" with `--bga-cards_card-width: undefinedpx`. Causes: missing required `cardWidth`/`cardHeight` on the Manager; un-awaited `removeCards`/`addCards` races from `onEnteringState` + `onUpdateActionButtons` + notif all rebuilding the hand; adding cards while the wrapper was still `display:none`. Fix: set dimensions, serialize mutations, only mount when visible, skip rebuild on action-button updates.

## HandStock overlap + mobile/desktop

ESM `HandStock.cardOverlap` is a **percent of card width** (number, default 25) — pixel strings like `'68px'` are ignored. Desktop uses HandStock at ~80% overlap; mobile uses LineStock with `--card-overlap` negative margins (7s5s). Resize swaps stock types via the sibling-container pattern.

## HandStock `classList` null on addCard

`setupHandCardFront` was rewriting the front face `id` for Tippy. bga-cards 1.x resolves sides as `` `${cardElement.id}-front` `` / `` `-back` ``; after the rename those lookups return null and `unselectCard` (called from `addCard` when moving between stocks) throws on `null.classList`. Fix: leave the library id alone and tippy that id.
