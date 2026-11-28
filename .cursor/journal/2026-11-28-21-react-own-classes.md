# React abilities in own classes (7s Reaction_* split)

## Ask

User: printed "React" abilities need their own classes; use 7s exemplars; note in all card skills.

## WHY (not Action_*, not methods on the card)

Earlier Dave `_24086` put `handleEvent` + `resolveReactConfirm/Decline` on the Dude. That worked for one card but fights the 7s composite model (`Reaction_NNNNN` + `IHasReactions` + `ReactionTrait`) and the DT Action split (`Action_NNNNN`). Putting Reacts on `IHasActions` was already ruled out (hub scanners + fake Action chrome). Leaving resolve on the card body would scatter every future React across Dude/Outfit/Spell files and make hover/Used/Nightfall refresh inconsistent.

## Approach

Parallel DT Action stack, Doomtown naming (**React** not Reaction — matches card text):

| 7s | Doomtown |
|---|---|
| `Reaction_NNNNN` / `CardReaction` | `React_NNNNN` / `CardReact` |
| `IHasReactions` + `ReactionTrait` | `IHasReacts` + `ReactTrait` |
| `cards/.../reactions/` | `cards/.../reacts/` |

- `Card::handleEvent` / `eventCheck` forward to Reacts (same as Actions)
- `DeckTrait` wires `updateReactOwnerIds` on create + OwnerId-0 repair
- Dude/Outfit/Spell `getPropertyArray` ship `reacts` for hover
- Hover `appendAbilityRows` lists Actions + Reacts; `actionUsed` also updates react availability
- Dave: thin `_24086` shell; logic in `React_24086`; State/tests call the React

## Not done / deliberate

- No full `playerReaction` hub yet — Dave still uses confirm/decline GameState
- Reacts reuse `EventActionUsed` for Used strikethrough until a dedicated reactUsed is needed

## Follow-up (same day): once-per-turn Used + hover

User confirmed DT2e once-per-turn applies to Reacts. Gap was only Dave confirm — `CardReact` already refreshed on `EventNightfallRefresh` and `setUsed` already queued `actionUsed` for hover strikethrough (`notif_actionUsed` updates `card.reacts[].available`).

Shipped on `React_24086`:
- `handleEvent` skips when `Used` (no second window)
- `resolveConfirm` calls `setUsed(true)` + `runEvents` after effects (decline does **not** mark Used — ability unused)
- Tests: Used + actionUsed + hover `available:false`; decline keeps available; Used blocks window; Nightfall clears + hover `available:true`

WHY decline ≠ Used: rule is once per *use*, not once per opportunity. Passing leaves the React for a later Hex that day.

## Docs (same ask)

User: note that all abilities should be set to used — rule vs skills my call.

WHY **alwaysApply rule** (`.cursor/rules/ability-used.mdc`) over skills-only: Dave missed setUsed even with React class docs in the skill; checklists are progressive-disclosure and easy to skip; this is a hard DT2e + hover contract like state-id uniqueness. Skills get a one-line checklist pointer (dude 9b / outfit 6c / spell cast order) + pattern-a React gates — not a full duplicate of the rule.

## Skills touched

create-dude, create-spell, create-outfit, doomtown-bga — Naming + pattern tables + checklists all say: Reacts → own `React_NNNNN`, never card body, never `Action_NNNNN`.

## Tests

`_24086` (13 cases incl. Used / Nightfall / hover available) + `_24181` (decline via React) green.
