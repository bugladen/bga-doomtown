# create-action skill: fold in Point Blank `_24257`

User: update the Create Action skill with anything learned implementing 24257.

Last note was the card itself (`2026-12-30-08`). This is skill-only.

## What is actually new

The skill already had hand **Cheatin'** Resolution (`_24224`). Copying Coachwhip onto Point Blank would have been the bug.

1. Printed `<b>Resolution:</b>` without Cheatin' is Shootout Resolution only. Leave `isCheatinResolutionAction()` false. Gamblin' scanner already ignores it. Do **not** add a `'NNNNN'` hop on `GAMBLIN_CHEATIN_RESOLUTION`.
2. Route `transitionToChosenResolutionAction()` with `nextState('NNNNN')`, not `beginResolution()`. Coachwhip discards on click because the Cheatin' mark and chooser switch happen at announce.
3. Pre-commit like in-play Resolution confirms (`24085`) and hand Shootout (`_24236`): card stays in hand, `actBack()` returns to `SHOOTOUT_RESOLUTION`, white hand highlight. Discard / `setUsed` on confirm, not on hub click.
4. "Your opponent must …" is a real second choice. After the caster pays the cost, `changeActivePlayer` to the shootout opponent and open a second GameState. Do not let the caster pick the opponent's ace.
5. Restore the caster **before** `advanceShootoutResolutionAfterPlay()`. That helper then calls `activeNextPlayer()`. A 2-player test that asserts the caster is still active after the ace is wrong — it lands on the opponent. Skipping the restore would give the caster two Resolutions in a row.
6. Hiding in the Shadows does **not** apply. Resolution, not Shootout. Assert a protected opposing dude stays aceable.
7. Boot is a cost → unbooted only. Stud via `getEffectiveBulletType`. Non-token: Gunslinger `_24261` is a Stud token.
8. Resolutions can only affect dudes in the shootout. Availability needs a legal boot **and** a legal follow-up (strictly lower bullets). Equal bullets are illegal. Rulebook: if the ability cannot resolve, it cannot be used.
9. Ace with `removeDudeFromShootoutPosseIfPresent` + `aceDudeFromPlayByEffect($dude, $casterId, $cardId)`. Pass the **caster** as acting player so bounty is not skipped (the chooser is the aced dude's controller). Ace state needs `'end'` because an empty posse ends the fight.
10. Checklist pay / `EventActionTriggered` / discard-on-announce rows are Noon-shaped. Hand Resolution follows the Shootout confirm path.

## What I will not change

- PHP / tests. User asked skill only.
- Skill-only turn left the Point Blank bounty bug in PHP. User then said Fix; caster id is now passed, with a Wanted bounty regression.
- Coachwhip stays canonical for Cheatin' Resolution.

## Shipped

SKILL.md, pattern-hand.md, wiring.md, references.md, checklist.md. No PHP/tests.
