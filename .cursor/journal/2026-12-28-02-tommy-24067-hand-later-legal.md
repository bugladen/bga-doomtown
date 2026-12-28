# _24067 Tommy: opponent's hand later no longer cheatin'

User asked: does 24067 handle when the opponent's hand is no longer cheatin'? Then: rules supersede compendium 1.9.2; what do the current rules say? Then: check floor rules v1.5.

Last session was Quickdraw `_24165`. I first answered from Pinebox Reloaded Rules Compendium 1.9.2. User correctly rejected that. Current rules are the DT2e rulebook (`misc/Assets/DT2eRulebook.pdf` / `rulebook.txt`, 2nd printing in this repo).

## What the current rulebook actually says

Tommy printed text: *If your opponent in Tommy's shootout reveals a cheatin' hand, raise your hand rank by 1 this round. If your draw hand is also legal, raise it by 2 instead.*

DT2e:

- Traits: plain text. "Some traits provide a constant effect, while others are circumstantial or triggered by an event in the game." Traits produce an effect while the card is in play.
- Shootout step 5: "Some cards might have traits that are triggered when draw hands are revealed (especially if cheatin' hands are revealed!). These happen before anything else after the reveal..."
- Then Reacts, then Resolution.
- Step 6 Cheatin' Resolution (2nd printing): "you can only use if your opponent currently has a cheatin' hand." Hands can be discarded and replaced; still only one Cheatin' Resolution against that player this hand.
- Changing suits/values: a hand can become legal or cheatin' after the fact.
- Modifying hand ranks: a card effect can raise or lower rank. Modified vs unmodified is a tiebreaker. No general "modifiers last until X" sentence.
- Compare: "your draw hand is finalized, so check what hand rank you've ended up with."
- Hand rank min 1 max 11.
- Gamblin' cheatin': traits that mention revealing a cheatin' hand activate, then Cheatin' Resolutions. Tommy is shootout-scoped so that window is not his.

The DT2e book has **no** Tommy-specific ruling, and **no** "reveal effects continue if the hand is later changed / becomes legal" sentence. That language lived in 1.9.2. Do not cite 1.9.2 as current rules.

Official WWE resources page lists the rulebook, multiplayer, floor rules, solo, legal list — not the old Reloaded compendium.

## Reading from current rules only

Tommy is a reveal-triggered trait. The printed duration of the raise is "this round." Resolution happens after those traits, and can change the cards. Compare uses the finalized hand. The book does not say to undo a raise because the opponent's hand later became legal.

That is an implication from trigger timing + printed duration, not an explicit later-legality clause. If the rules team wants the 1.9.2 persistence spelled out, it is not in the current book.

## Floor rules v1.5 (July 2026)

User dropped `misc/Assets/doomtown_floor_rules_v1.5.pdf`. Searched the extract for Tommy, Harden, cheatin', hand rank, reveal, legal hand, trait, modifier.

No mention of this interaction. Closest game-text bits: Ricochet Cheatin' Resolution errata; Hiding in Shadows errata; time-called "finish the shootout"; lowball Grifter simultaneous-choice procedure; Passing/"Check". Floor rules say they take precedence over the rulebook *when they contradict* — they do not contradict or clarify Tommy here.

Judges are expected to know "Comprehensive Rules" plus PBE errata/clarifications. That is a pointer, not a ruling in this PDF.

## Code (unchanged)

`_24067` raises at `EventCheatinHand` and leaves the player-keyed delta until the round clear. That matches reveal-then-this-round. Still no Tommy-specific regression for a later legality change.

## Correction

Previous entry treated 1.9.2 as the ruling. That was wrong for this project.

## Follow-up: Quickdraw swap must not keep Tommy's bonus

User: Tommy is in the fight, Quickdraw Cheatin' Resolution fires, Tommy is incorrectly given his bonus when the swap happens. Quickdraw: "Your new hand is considered legal."

I misread that as "undo the reveal raise after the swap." Shipped a reverse. Wrong.

## Correction: Tommy only raises on reveal

User: Tommy only gets his bonus on reveal. The handgun swap happens after reveal. He should not get the bonus because **his** cheatin' hand was swapped to the opponent. He should still get the bonus on reveal if the opponent's hand is cheatin'.

So two cases:

1. Opponent revealed cheatin', Tommy's hand legal → +2 at reveal. Quickdraw later does **not** take that +2 away.
2. Tommy's hand was the cheatin' one, opponent legal → no raise at reveal. Opponent Quickdraws, takes Tommy's cheatin' cards, swapped-in hand considered legal. Tommy still gets nothing. A post-swap `EventCheatinHand` must not grant +2 just because Tommy now holds a legal hand.

Reverted the reverse, the Tommy-only delta map, and the "unmark modified at delta 0" change. Those existed only for the wrong undo.

Hardening: shootout `exchangeDrawHands` sets `SHOOTOUT_DRAW_HANDS_EXCHANGED`. Tommy ignores `EventCheatinHand` after that. Reveal still raises. Next reveal clears the flag via `clearShootoutHandRankMods()`. Lowball exchanges do not set it.

Bass still has the same reveal raise and is not gated. User only named Tommy.

Shipped. Full suite 1221 passed.
