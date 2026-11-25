# Pile icons below splayed Outfit dudes

## WHY

Deck / discard / Boot Hill sit in `.street-pile-icons` beside the Outfit. That column had `z-index: 40` so icons stayed above tucked goods peeks overhanging left. Splayed location stacks only lift `.street-outfit` / `.street-home` to `25`/`26`, so sibling icons at `40` still painted on top of fanned dudes — clicking/seeing the splay was wrong.

## Fix

Drop `.street-pile-icons` to `z-index: 15`:
- Still `> .street-outfit` default (`2`) → icons win vs collapsed peeks (goods are trapped in the outfit stacking context)
- Still `<` splayed column lift (`25`/`26`) → splayed dudes win

Do **not** push icons back above 25 thinking you need to beat occupant `z-index: 21+` — those locals only compete inside the outfit stack, not against the icon sibling.

## Not changed

Shootout overlay's unrelated `z-index: 40` left alone.
