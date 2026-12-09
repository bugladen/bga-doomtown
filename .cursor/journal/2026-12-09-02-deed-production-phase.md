# Deed production during Production Phase?

User asked if Deed production values are taken into account during Production.

## Rules (rulebook.txt)

Yes. Production Phase: each player totals production from outfit, deeds they own and control, and other cards with production, then adds that GR from the bank to stash.

## Code

`States.php` comment on `PRODUCTION_PHASE` says "collect Ghost Rock from controlled deeds / outfits."

Journal `2026-11-17-11` listed deed production as "Not yet" after outfit-only landing — check whether that gap closed.

**Yes in code now.** `stProductionPhase` sums outfit `ModifiedProduction` + each in-play deed from `getInPlayDeedsControlledByPlayer` (`ModifiedProduction`). Notify carries `outfit_amount` / `deed_amount` / `deed_ids`.

Regression covers controlled deeds, and skips when another player controls (owner without control gets no deed GR).

Rulebook "own and control" matches code: `getInPlayDeedsForPlayer` filters `ControllerId`, then `getInPlayDeedsControlledByPlayer` also requires `OwnerId`. Controller without ownership / owner without control → no deed GR.

## Follow-up: "Ensure Rowdy produces for its controller"

User asked to ensure a Rowdy deed produces for its controller. Rulebook + DTR explicit: production needs **own and control**; controlling an opponent's deed denies their income but you do **not** take the production (abilities + CP yes). Rowdy only changes the contest metric (bullets vs influence).

Did not change code — asked user what they meant (override rules vs regression that owner+controller still pays when Rowdy / bullet control).
