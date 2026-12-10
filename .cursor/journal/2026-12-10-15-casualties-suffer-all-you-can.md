# Casualties: must suffer all you can (no stopping short)

User had 2 casualties and 1 (non-Harrowed) dude in the posse and the UI let them Discard (covers 1). Rulebook "9. Take Your Lumps" says "required to do all that you can to suffer all of your casualties" and can't suffer excess; example: 4 casualties / 2 dudes -> can't discard both and stop, must ace both. So lone dude vs 2 = ace is forced.

## Root cause
`applyShootoutCasualty` only checked `cover <= remaining`. After the posse emptied, the leftover shortfall was silently cleared ("Nothing left that can cover more"). Nobody checked the choice was maximal.

## Fix
- `maxCasualtyCoverage(model, limit)` in ShootoutTrait: subset-sum over dudes. Per dude: stay + discard 0..N sidekicks, OR leave for 1/2 (Harrowed 1/2/3). Bounded by `limit` (no excess).
- `assertCasualtyChoiceMaximizes`: choice legal iff `cover + max(after, remaining-cover) >= max(before, remaining)`. Throws a clienttranslate UserException.
- `getCasualtyAllowedModes` -> `casualtyModes` in `argShootoutCasualties`; Setup.js disables illegal buttons per selected dude.

## Subtleties (WHY it looks like this)
- Removing a Dude also removes its Sidekicks (they go to discard), so discarding a Dude with a Sidekick vs 2 casualties is illegal (only 1 covered); Sidekick first then Dude is legal. Model handles it via "leave" option dropping the sidekick count.
- Harrowed with 2 casualties: discard (2) is the only legal; ace is excess, send-home strands 1.
- The client UI only lets you pick Dudes, not Sidekicks (sidekickIds are in args but unused) — so a dude+sidekick posse facing 2 only offers Ace in the UI. Server permits the sidekick-first path. Not extending the UI now.
- Didn't touch the `remaining > 0 && maxCoverable...` post-check; with the new gate it only triggers when truly nothing can cover.

## Not done
- Third-party dude variant and Programmed Reflexes untouched.
- Cards that force-target casualties (Pinned Down etc.) not audited against this gate.

Tests: ShootoutRound_Test (lone dude, rulebook 4/2 example, 2/2 both discard, Harrowed, sidekick ordering, coverage unit).

## Follow-up: zombie
ZombieTrait shootoutCasualties used posse[0] with ace-if-remaining>=2, which overshot for Harrowed (2 remaining -> ace). Now picks first posse Dude with a legal mode from getCasualtyAllowedModes (ace > discard > sendHome by cover). If none, clears remaining to avoid a loop. Tests in ZombieTrait_Test.
