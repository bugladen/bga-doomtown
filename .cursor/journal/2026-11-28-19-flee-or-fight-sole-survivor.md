# Flee or Fight — sole surviving posse

User asked: if only one side still has dudes at `shootoutFleeOrFight`, is the choice valid or should stay be automatic? Any benefit to fleeing?

## Rulebook (DT2e pp.26–27)

**Choice is valid — not automatic stay.**

Ending a shootout: empty ≥1 posse (casualties, abilities, or flee). Surviving posse wins.

Special case when emptied **by casualties**: survivor **still gets** the flee opportunity (send any/all/none home booted). Emptied by Shootout/Resolution abilities → survivor does **not** get that window.

Normal Flight or Fight (both sides still populated after lumps): loser then winner each choose flee-all / some / none. Then Chamber Another Round only if both posses still have dudes.

## Benefit of fleeing as sole survivor

Stay → posse dissolves; dudes **remain at the shootout location** (unbooted by this step).
Flee → chosen dudes go **home booted**.

So fleeing is free repositioning at the cost of Boot — often worth it to get off an opponent's deed / Town Square / into Home for defense. Already-booted / already-home dudes can still "flee."

## Code alignment

`beginFleeSide` skips empty posses and activates the survivor; both empty → end. Matches casualty-empty survivor flee. Do not auto-skip flee when only one side remains after casualties.
