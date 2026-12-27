> Part of **create-spell**. Run before marking a Spell done.

## When you finish

1. **Text clauses** — each printed clause maps to exactly one pattern (constructor / Keywords / casting / Pattern A / Pattern B).
2. **Art check** — Title, Cost, Suit/Rank, Text, Keywords match the card JPG; `Code` / `Number` / `Image` match `_NNNNN`.
3. **`resetCard()`** after printed fields.
4. **School Keyword** — Hex / Miracle / Spirit / Totem correct; Totem not learnable via 4.4.
5. **i18n** — Title, Text, Keywords, notify logs, UserExceptions use `clienttranslate`. Log card names use `getInjectCode()` / `*_inject_code` (not Titles; not in `i18n`).
6. **Action Name** — avoid `Title: Title` hub doubling (Name === Title is OK).
6b. **Reacts** (if the Spell prints a React) — `IHasReacts` + `reacts/React_NNNNN.php`; never methods on the Spell or as `Action_NNNNN`. `getReactDescription` uses `parent::getReactDescription` (`{Title} > React:` / `Play Hand > {Title} > React:`). Any-phase: [`create-deed` pattern-react](../create-deed/pattern-react.md); paint with `bga.statusBar.setTitle`. After-cast Dave-style GameState still needs the `{Title} > React:` breadcrumb on `descriptionMyTurn`.
7. **Cast order** — targets → Boot spell → pull / skill test → effects; **`setUsed` on success and fail** (+ `runEvents` for hover). `.cursor/rules/ability-used.mdc`.
8. **Host gates** — skill rating present; Shootout ⇒ in posse; spell unbooted.
8b. **Opposing dude target (Shootout)** — if the Hex / Miracle / Spirit is a Shootout ability that targets or affects an opposing dude, filter candidates through `ShootoutTrait::canOpposingShootoutAbilityAffectDude()` (Hiding in the Shadows `_24226`), in both the target list and the `act*` re-check. Add a regression for a protected dude. `.cursor/rules/opposing-keyword.mdc`.
9. **Joker** — value GameState if pull can be joker; `finishPull` aces jokers; no Back after boot.
10. **State ids** — unique (`40NNNNN` / `50NNNNN`); grepped in `States.php`; transition from hub; integrity test green.
11. **Attachments scanner** — Action visible via `Dude-{id}` (do not assume street seats).
12. **FakeGame** — any new `Game::` constant mirrored in `tests/harness/FakeGame.php`.
13. **JS** — enter owns highlights; updates refresh buttons only; posse Dude picks use **shootout panel** highlights only (never board seats).
14. **Empty posse** — ability that clears a posse ends shootout without flee.
15. **Regression** — `tests/regression/<expansion>/_NNNNN_Test.php`; run `php tests/run.php`.
16. **Journal** — `.cursor/journal/YYYY-MM-DD-NN-<slug>.md` with WHYs.
17. **Pascal Case** — framework Pascal; printed card files stay `_NNNNN.php`.
18. **Card-number identifiers** — JS/PHP actions, notifs, and helpers use `NNNNN`, not titles (`.cursor/rules/card-number-identifiers.mdc`).

## Quick smoke (manual / table)

- Learn Hex onto Huckster → cast from Shootout plays when both in posse.
- Success: opposing dude home booted; Hex booted; Action Used.
- Big success (margin ≥ printed N): ace instead.
- Fail: Hex booted, host boots, target stays.
- Joker pull: value buttons; joker goes to Boot Hill.
- Last opposing dude removed → shootout ends (no flee).
- Noon Actin' does **not** list Shootout Hex Actions.
