# Goods `_24165` — Quickdraw Handgun

User: `/create-good 24165`. Last session was the dude-move goods animation. Unrelated.

Stub matches the JPG: Hearts 8, Cost 2, +1 Bonus, Weapon.
Text: Cheatin' Resolution, Boot: If you have a legal draw hand, exchange draw hands with the cheatin' player. Your new hand is considered legal.

## Rulings I'm applying

- Own hand must be legal to use it. DT2e: if no part of an ability changes the game state, it cannot be used. The old Reloaded "use it while cheatin' to protect yourself" reading is also moot because you cannot Cheatin' Resolve yourself.
- Shootout: host must be in your posse, same as LeMat `_24162`. Older DT2 wording says Resolution abilities on dudes and goods must be in your posse.
- Hand-rank modifiers stay with the player. Pinebox compendium 1.9.2 Quickdraw ruling. The deltas are already keyed by player id, so I just leave them alone.
- Cards in an exchanged draw hand go back to their owner's discard. Bottom Dealin' `_24214` states that explicitly, and Joker::aceAfterUse already uses OwnerId.
- Gamblin' is legal. The text does not require a shootout, and DT2e Cheatin' While Gamblin' allows in-play Cheatin' Resolutions.

## Gamblin' problem

Lowball used to crown the Dealer and discard both hands before the Cheatin' Resolution window. That made an exchange impossible. The Philip note said not to delay discard, but that was only to avoid churn when no card needed live hands.

Decision: whenever any Lowball hand is cheatin', hold the hands and settle the winner in `stGamblinPhaseEnd`. All exits from the Gamblin' Cheatin' window already land there, so no new framework state is needed. Legal-only Lowball stays on the old immediate path.

Why not only defer when Quickdraw is available? `StatesTraitGame` has no FrameworkActionsTrait, and a reveal trait (Philip) could draw a future hand-modifying Cheatin' Resolution after the check. Future `_24214`, `_24184`, `_24144` need the same live hands.

The previous Dealer now starts the Gamblin' Cheatin' window. That matches "As with traits, start with the Dealer" after the traits paragraph names the previous turn's Dealer.

## Exchange storage

Physically move the cards between GamblingHand-{id} locations so every existing reader (compare, LeMat faces, reconnect) sees the new hand. OwnerId is untouched.

`DRAW_HANDS_CONSIDERED_LEGAL` marks the receiver's hand legal in `evaluateGamblingHand`, after debug overrides so the card effect wins. Cleared when that hand is discarded.

## Shipped

- `Action_24165` + shared `State_cheatinResolution24165` (4024165). Mode comes from SHOOTOUT_ACTIVE/LOCATION or GAMBLIN_LOWBALL_PENDING, so I did not reuse CHEATIN_RESOLUTION_CONTEXT.
- `ShootoutTrait::exchangeDrawHands` raises `EventDrawHandsExchanged`; EventHub sends `drawHandsExchanged` and logs both new hands.
- `syncGamblinHandLegality` rewrites the Lowball snapshots so Coachwhip sees the post-swap legality.
- Discard props are collected after both hands are discarded, because exchanged cards go to the other player's pile.
- Full suite 1217 passed. No Studio pass.

## Caveats

- Studio force-cheatin' is keyed to the player, so after a swap the forced opponent still reads as cheatin'. Debug only.
- A tie created after Cheatin' Resolutions redraws without reopening the window. In 2-player a swap cannot create a new tie.
- LeMat `_24162` is still shootout-only. Not touched.

## Follow-up: does "draw hand" include Lowball?

User asked. Yes. Gamblin' phase text literally says "draws a five card hand from their deck (a draw hand)" and "Reveal your draw hands". The DRAW HAND definition is just "a hand of cards for poker". So Quickdraw's Gamblin' support stands. Plain "Resolution" is a different question: the Dealer-order list says "play a Resolution during a Shootout" and "play a Cheatin' Resolution during the Gamblin' Phase", and Gamblin' only opens a Cheatin' Resolution window.

## Follow-up: how is "considered legal" forced, and when is it cleared?

User asked how we force legality and whether it lasts past the hand.

It is a player-id list, `DRAW_HANDS_CONSIDERED_LEGAL`. After the swap, `exchangeDrawHands` sets the receiver to true. Evaluation still ranks the cards normally (`PokerHand::fromCards`); then `applyDrawHandLegalityOverrides` calls `withCheatin(false)`. Rank and faces stay as dealt. The flag is applied after Studio force-cheatin' so the printed effect wins in a debug table.

Cleared at hand end. `discardGamblingHand` drops that player from the list. Shootout compare, Lowball settle, and redraws all go through that discard. Belt-and-suspenders: `stShootoutReveal`, `stGamblinResolution`, and `resetShootoutRound` call `clearDrawHandsConsideredLegal()` so a leftover flag cannot leak into the next reveal. The owner-discard test asserts `isDrawHandConsideredLegal(1)` is false after compare.

Why a per-player flag instead of rewriting cards: "considered legal" is about this revealed hand, and the next draw must evaluate naturally. Attaching the flag to the player and dropping it on discard matches that duration.

Lowball first-pass `stGamblinResolution` still uses `applyDebugGamblingHandOverrides` only. That is fine because the clear-at-start wipe happens before any exchange, and the pending settle path uses `applyDrawHandLegalityOverrides`. If a future card marks a hand legal *before* Lowball reveal, that first pass would miss it. Not a 24165 bug today.

## Follow-up: clear Studio force-cheatin' when considered legal is set

User wants the debug force-cheatin' flag dropped when we mark a hand considered legal, not just overridden at evaluate time.

`setForcedLegalHand` already drops force-cheatin' for that same player. `setDrawHandConsideredLegal` did not. Evaluation still won because considered-legal runs last, but the Studio flag stayed on the player. After a 24165 swap that is worse: testers force the *opponent* cheatin', the flag is keyed to the player, and the opponent's new (originally legal) hand still reads cheatin'. That was the debug-only caveat I left in the ship notes.

Plan: when `exchangeDrawHands` marks a player's new hand considered legal, clear that player's `DEBUG_FORCE_CHEATIN_HANDS`. Also clear the other player's force-cheatin', because that flag described the hand that just moved. Leave sticky `DEBUG_FORCE_LEGAL_HANDS` alone — Studio force-legal is a tester choice across hands, and considered-legal is already the card effect for this hand.

Do the clear in `exchangeDrawHands`, not `DeckTrait::setDrawHandConsideredLegal`. DeckTraitHost has no ShootoutTrait, so calling `setForcedCheatinHand` from DeckTrait would break the deck suites. Exchange is currently the only path that sets considered-legal true.

Keep `applyDrawHandLegalityOverrides` applying considered-legal last. If a tester re-forces cheatin' after the swap, the printed effect should still win for this hand.

Shipped: `exchangeDrawHands` clears force-cheatin' for the receiver and the other player when the new hand is considered legal. Regression: Studio-forced opponent cheatin' is gone after Quickdraw, both hands evaluate legal; direct exchange also clears a leftover receiver flag. Full suite 1218 passed. Left `DEBUG_FORCE_LEGAL_HANDS` sticky on purpose.
