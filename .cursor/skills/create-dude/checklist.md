> Part of **create-dude**. Run before marking a Dude done.

## When you finish

1. **Text clauses** — each printed clause maps to exactly one pattern (constructor / Keywords / Pattern A / Pattern B). Stats are not a "pattern."
2. **Art check** — Title, Gang, Cost, Bullets, Influence, Upkeep, Shooter, Suit/Rank, Text, Keywords match the card JPG / catalog; `Code` / `Number` / `Image` match `_NNNNN`.
3. **`resetCard()`** called after setting printed stats.
4. **Keywords** — Loaded keywords implemented per [keywords.md](keywords.md) (at least KF → `getInPlayValue`; Gadget → starting-gang gate already on base Dude).
5. **i18n** — Title, Text, Gang, Keywords, Shooter, Suit, notify logs, UserExceptions use `clienttranslate`. Log card names use `getInjectCode()` / `*_inject_code` (not Titles; not in `i18n`).
6. **Pattern A** — `parent::handleEvent` first; identity + ControllerId gates; shared World event for shared triggers.
7. **Posse join** — do not special-case inside `actJoinPosse` without `EventDudeJoinedPosse`. Job sites already fire the same event with `context: 'job'`. **Map each printed phrase to `side`** using the rulebook (mark's posse / job-opposing = `mark`; leader's posse never) and test both sides through the **real** `act*` paths. If the effect is join-granted *state*, add the undo in `actLeaveJobPosse` (mark side; **after** the unboot refund — stale-object write-back).
7b. **Effect visible before a Shootout panel exists?** (job form) → hover Condition + Condition-driven board icon (`_24103`), cleared at shootout end **and** at `clearJobState` when no shootout is active. Panel-only state set before the panel opens must ride in the **`shootoutStarted`** payload; assert that payload in tests.
8. **Mill / draw helpers** — use `discardTopCardsFromPlayerDeck` / `playerDrawCard`; empty-deck reshuffle; no soft-lock on forced mill.
9. **React after Hex cast** (if any) — `IHasReacts` + `ReactTrait` + `reacts/React_NNNNN.php` (not methods on the Dude; not `Action_NNNNN`); `EventHexCastResolved` via `finishShootoutHexCast`; confirm/decline GameState (Decline ≠ Back); fire success+fail; skip when `$ended`; Hex states have `'NNNNN'` transition; FakeGame globals mirrored. See [pattern-a.md](pattern-a.md).
9b. **Used** — every Action/React resolve calls `setUsed($game, true)` + `runEvents` (hover strikethrough); decline/pass does **not**; Nightfall refreshes via `CardAction`/`CardReact`. `.cursor/rules/ability-used.mdc`.
10. **Pattern B** (if any) — Action + availability on a real set; state ids unique; JS enter vs buttons split; see create-outfit checklist items 6–18. Shootout/Resolution posse Dude picks → panel only (`.cursor/rules/shootout-panel-select.mdc`). Do **not** use Pattern B for post-cast Reacts.
10b. **Deed-target Noon** (if any) — `actinDeedIds` + `#card-{deedId}` highlights + `actSelectActinDeed`; do not reuse dude-seat actin helpers. Exemplar: `_24079`.
10c. **`setUsed` World sync** — after boot/events, `getCardObjectFromDb` + `addCardToWorld($owner)` **before** `setUsed` (Allie/Ike wipe trap).
10d. **Target validation** — reject against the eligible id set **before** `getCardObjectFromDb` (bogus ids → null unserialize warnings).
10e. **Dude-printed Job** (if any) — [pattern-c.md](pattern-c.md): `isJob` / `bootsLeaderToStart` (method) / `beginJob` / `resolveJobSuccess`; Dude is leader; auto-mark when forced, tie → card GameState (no Back after Boot); Actin' hub transitions (`NNNNN`, `formLeaderPosse`, `formMarkPosse`, `checkOpposition`); shared Job code dispatches on `isJob()`, never one card's class. Ace via `aceDudeFromPlayByEffect` (actor claims bounty; attachments incl. spells discarded). Posse goes home on **success only**. Tests: auto vs tie, success, fail, mark gone, `EventJobSucceeded` order.
10f. **Cost modifier** (if any) — override `getEffectiveCost` (floor 0, printed `Cost` untouched); recruit check/pay/notify all use it; gang gate = outfit gang; hand overlay via `getHandPropertyArray` (`effectiveCost` only when different) + `handCostsChanged`; new notifs registered in Notifications.js `notifs` list. Tests: discount, opponent not counted, wrong outfit, floor, stash boundary.
10g. **Wanted / bounty** (if any) — add bounty only through `addBountyToDude` (0→positive fires `EventDudeBecameWanted`); loss fires `EventDudeNoLongerWanted` (EventHub captures before `resetCard`). Use `debug_MakeDudeWanted` / `debug_ClearDudeWanted` in Studio; add `EventFactory_Test` for new events.
10h. **Card-effect ace/discard of a Dude** — client `notif_cardAced` / `notif_cardDiscardedFromPlay` must remove the node, refresh splay/stack metrics, and animate to Boot Hill / discard; verify no ghost seat in a splayed location (live-play bug found on `_24090`).
11. **Shootout bullet-type change** (if any) — `getEffectiveBulletType` / round global; `notifyShootoutPanelBulletTypes` on start/end; panel badges only (never board seats — sole exception: changes that start during job formation, Condition-driven, `_24103`); pulse-old-then-swap anim. See [wiring.md](wiring.md) § Shootout bullet-type changes. Choose lifetime explicitly: **this round** (`SHOOTOUT_ALL_DRAW_ROUND`, cleared on chamber) vs **until shootout end** (`SHOOTOUT_STUD_UNTIL_END`, cleared only in `clearShootoutState`).
11b. **Timed Conditions** (if any) — place/clear helpers + Started/Ended notifs; expiry via **EventHub** phase-end sweep when stamp lives on another card; do not strip printed Keywords; recheck control/metrics after place/clear. Board icon when hover alone is insufficient (`_24079` Rowdy).
11c. **Rowdy / control-metric keywords** — shared `isDeedRowdy`-style helper (keyword OR Condition); bullets vs influence only for **deed control**, not shootout combat.
12. **Regression** — `tests/regression/<expansion>/_NNNNN_Test.php` covers happy path, wrong-dude / scope reject, and the real fire site(s) (auto-join, `actJoinPosse`, and/or Hex cast); for timed stamps also assert Production/Nightfall clear + keyword preserved; run `php tests/run.php`.
13. **Journal** — `.cursor/journal/YYYY-MM-DD-NN-<slug>.md` with WHYs (shared event vs branch, card-local mill, keyword value, React vs Action, EventHub expiry vs card-local).
14. **Theme** — weird west only; no 7s pirate names in player-facing strings.
15. **Pascal Case** — framework classes Pascal; printed card files stay `_NNNNN.php`.
16. **Card-number identifiers** — JS/PHP actions, notifs, and helpers use `_NNNNN` / `NNNNN`, not titles (`.cursor/rules/card-number-identifiers.mdc`).

## Quick smoke (manual / table)

- Dude in play with legal shootout: join as leader/mark or backup → ability log + expected GR / mill / stud.
- Another dude joining does **not** fire this card's self-join text.
- Kung Fu dude: hover / props show `inPlayValue` = Rank + KF (when UI shows it).
- Gadget dude: cannot be selected in starting gang.
- Side-gated join Dude (Jacqueline): join the **opposing job posse** → board icon flips to Stud + hover Condition; **Remove** her → back to Draw; join the **leader's** posse → no change; shootout starts → panel shows Stud; shootout ends → Draw + Condition gone; abandon job before shootout → no leak into the next shootout.
- Job Dude (Jessica-style): Actin' → she boots, single top-bullets opposing dude is auto-marked (tie → pick, no Back); success → posse home booted, mark flies to Boot Hill with **no ghost** in the splayed location, actor gets bounty; fail → nothing changes.
- Cost-modifier Dude in hand: overlay shows current price; make a dude Wanted mid-turn (`debug_MakeDudeWanted`) → overlay updates without refresh; recruit charges the reduced price.
- Hex-cast React Dude: after Shootout Hex cast → Discard Hex / Decline; confirm → Hex in discard + panel Draw badges; other Huckster cast does not offer this Dude's React.
- Deed-target Noon (Ike-style): Actin' → pick deed → Confirm → dude booted, Condition + board icon, Used strikethrough; next Production clears Condition; printed Rowdy deeds keep keyword + icon.
