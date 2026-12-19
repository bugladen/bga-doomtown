# High Noon Main Action Sub-State Descriptions

## Decision
Updated the `description` field (shown to non-active/opposing players) on all 16 pre-commit High Noon main action sub-states in `states.inc.php` to:

```php
"description" => clienttranslate('${actplayer} is choosing options for a Noon Action'),
```

while keeping `descriptionmyturn` specific so the active player still gets clear instructions.

## WHY
If a player clicks a High Noon main action (e.g., Buy Goods, Learn Spell, Invent Gadget, Play Deed, Recruit Dude, Move, Trade, Call Out, Actin') and then clicks Back to change their mind, specific `description` strings would leak information about what cards are in their hand or what they were considering. A uniform generic `description` prevents that leak.

Post-commit resolution states (such as `HIGH_NOON_INVENT_GADGET_JOKER`, `HIGH_NOON_INVENT_GADGET_PLACE_DEED`, and `HIGH_NOON_CALL_OUT_RESPOND`) keep their specific descriptions because the action is already committed and public.
