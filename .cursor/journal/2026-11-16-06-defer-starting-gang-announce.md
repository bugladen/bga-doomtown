# Defer starting-gang Ghost Rock announce

## Why

As each player confirmed a starting gang, the public log immediately showed
`${player_name} hires a starting gang for ${cost} Ghost Rock` and the player
panel Ghost Rock counter updated. That leaks spend (and board composition)
before slower players finish choosing — same problem we fixed for starter
deck picks.

## Change

- `actChooseStartingDudes`: apply hire in DB; private `startingGangConfirmed`
  only (clear candidate hand). No public `startingGang`.
- Zombie empty gang: release without announce.
- `stAfterStartingDudes`: once, reveal every player's gang (log + GR + dudes),
  then route to Core deed side choice / done. Re-entry after side choice is
  gated by `STARTING_GANGS_REVEALED`.

Reveal happens only after the last confirm transitions into `AFTER_STARTING_DUDES`.
