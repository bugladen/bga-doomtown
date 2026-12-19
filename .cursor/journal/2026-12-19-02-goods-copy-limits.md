# Goods copy limits (rules question)

Question from user: are goods limited to 1 per deck?

Checked `misc/Assets/rulebook.txt` (text-first rule):
- Deck building (~line 305): outfit + 52 suited cards + up to two Jokers. Only deck-level copy cap is "no more than four cards sharing the same suit + value". No goods-specific cap.
- Unique & Non-Unique (~line 213-235): cards are unique only if they carry the Unique keyword. Goods and spells are non-unique by default, so multiple copies can be in play.
- Attire / Horse / Weapon (~line 259): the one-per-type limit is per dude (a dude can have only one attached), not per deck or per player.

Answer: no. Goods are not capped at 1 per deck. The only limits are the 4-of-same-suit-and-value deck rule (goods carry suit/value, so they count toward it) and the Unique keyword if a specific goods has it.

Why it matters: the Attire/Horse/Weapon wording is easy to misread as a deck-wide cap. Keep those limits per dude when implementing.

## Who can equip Gadgets

Checked `misc/Assets/rulebook.txt` (p. 29, lines 1139–1184):
- **Normal Noon play (Inventing):** Must be invented by an unbooted **Mad Scientist** at a location you control (boots, pays cost, makes Mad Scientist skill test vs. Gadget difficulty). On success, a Gadget goods attaches to the inventing Mad Scientist.
- **Once in play:** "Once invented, Gadgets are identical to normal cards of their type." Any dude can equip/hold a Gadget goods via Trade Goods (normal unbooted + controlled location + Attire/Weapon/Horse restrictions) or card effects — no Mad Scientist skill required.
- **Inventing via card effect:** Still requires booting a Mad Scientist and passing the skill pull (p. 30). A Gadget goods does **not** need to attach to the inventor (p. 29, "if the Gadget is a goods").
- **RETRACTED (2026-12-19, see `2026-12-19-04-inventing-via-card-effect.md`):** The note below previously misread "(allowed by the card)" backwards and flipped `Action_24117.php` to `$requireControlledLocation = true`. Re-reading DT2e p. 29 "INVENTING VIA CARD EFFECT" confirms that when inventing via a card effect, *"the inventor can be at any location (allowed by the card), and does not need to control that location!"* — meaning any location is allowed unless the card itself restricts the location, and control is NOT required. Reverted `Action_24117.php` back to `$requireControlledLocation = false` and extended `getEligibleMadScientistsForPlayer()` with optional `$allowedLocations` and `$requireUnbooted`.

