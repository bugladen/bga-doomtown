# Illustrator on all card-type Tippy hovers

## WHY

Cards already store `$this->Illustrator` but `getPropertyArray` never shipped it, so Tippy tables could not show credits. Players asked for Illustrator on every card-type hover (outfit / dude / deed / goods / spell / action / joker).

## Approach

- **PHP** — add `'illustrator' => $this->Illustrator` on base `Card::getPropertyArray` so every subclass inherits it.
- **JS** — append the row once in `attachImageTextTooltip` (shared by all type builders), after Card # and before Conditions / Abilities.
  - Label: `_('Illustrator')`
  - Value: raw `card.illustrator` (proper name — do not `_()`)
  - Skip empty string so stubs without a credit stay clean.

## Alternatives considered

- Duplicate `row(_('Illustrator'), …)` in each `createTextTooltipFor*` — seven copies, easy to miss a type later.
- Put illustrator next to Title at the top — credit belongs with Card # footer metadata, not stats.

## Tests

`Card_Base_Test`: asserts illustrator key/value for one sample of each type (+ Mahogany credit string).
