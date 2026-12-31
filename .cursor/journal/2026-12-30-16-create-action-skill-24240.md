# create-action skill: fold in This'll Hurt in the Mornin' `_24240`

User: update the create-action skill with what was learned on 24240. Skill only.

The 24240 note grew after the first ship: unclickable picker, stale discard piles, the reshuffle ruling, and explanatory choice logs. Those follow-ups are the most useful lessons, so I'm documenting the corrected code rather than my first version.

## What goes in

- "Cheatin' hand" = GamblingHand. Owner vs holder for discard, draw, and ace.
- "If your hand is legal" is read per card. Coachwhip swaps the chooser; 24240 unlocks a later clause. Ricochet `_24242` and Flight of the Lepus `_24249` have their own clauses.
- Sentence by sentence: all discards (and their logs) before any replacement draw.
- Reuse `EventDrawHandCardsReplaced`. `cardsDiscarded` is log-only, so piles ride on the replacement notify.
- Picker panel traps: pointer-events on the floating wrapper, placement above the gambling row, hidden placeholder, late active flag.
- Paying another player needs a second stash notify. Coachwhip's `adjustPlayerStash` does not exist.
- Custom log text on the shared stash / ace helpers.
- Test traps: seed posses; the opponent is active after the advance even when they never chose.

## Scope calls

- The reshuffle ruling is recorded as 24240's ruling. The general lesson is to re-check that a card is still in discard before acting on it later, and to ask when DT2e is silent. I don't want a future agent treating one card's ruling as universal.
- Jokers discarded out of a revealed draw hand are still unruled. Flagged as open so `_24214` doesn't silently copy 24240.
- Kept Coachwhip as the canonical Cheatin' Resolution. 24240 is the exemplar for draw-hand changes.
- Put the new material in a subsection of pattern-hand.md. A separate companion would be overkill for one card.
- Left out the 3+ player auto-pick caveat; gameinfos only allows 2 players.
- `Diamonds` in the test seeds is not the real `Diams` suit. I won't teach that spelling.

## Shipped

Main material is two subsections under Cheatin' Resolution in pattern-hand.md, with pointers in SKILL.md, wiring.md, references.md, and checklist.md.

I also fixed stale wording that only made sense for Coachwhip or plain Resolutions: the checklist said "Hand Shootout / Resolution" pays, marks Used, and discards on confirm, which contradicted Cheatin' Resolutions doing all three in `beginResolution()`.

The SKILL.md description is close to the 1024-char limit, so the next fold should trim it before adding more.
