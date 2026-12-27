# Production: log each producing card

User: during production, total GR is announced per player; also add a log entry for each individual card that produces.

Last work was Orphanage 24111 + create-deed skill fold-in. Production payout (`stProductionPhase`) still only logs `${player_name} produces ${amount} Ghost Rock (Stash: …)`. That total is also the `production` notif the client uses to fly GR from the outfit into stash.

## Why this shape

Upkeep already logs per dude (`pays N Ghost Rock upkeep for ${card_inject_code}`). Production should match: the table needs to see which outfit/deed contributed, especially after Orphanage / Long Strides change `ModifiedProduction`.

Keep the existing player-total `production` notif. Do **not** reuse type `production` for per-card lines — `notif_production` flies the full amount from the outfit and updates stash. Extra `production` notifs would animate twice and break tests that count one notif per player.

Per-card lines: type `message`, inject badge, `ModifiedProduction` (not printed). Order: outfit, then deeds you own and control (same scan the payout already uses), then the player total. Breakdown then sum reads naturally.

Skip `ModifiedProduction === 0`. Several deeds print Production 0 (Joker's Smile, etc.). Logging those would spam the phase. Log negative if it ever happens — that's a real delta.

Do not include stash on per-card lines. Stash still updates once per player with the total; running stash would fight the later total animation.

No client change. `message` is a built-in BGA log notif.

## Tests

Extend `StatesTrait_Test`: outfit + deed inject lines, ModifiedProduction amount, skip 0-prod deed, skip deed owned by another player, per-card lines before the total. Existing total/count assertions stay on type `production`.

## Shipped

`stProductionPhase` logs `${player_name} produces ${amount} Ghost Rock from ${card_inject_code}` for the outfit and each owned/controlled deed with non-zero ModifiedProduction, then the existing player total. Helper `notifyCardProduced` skips 0. Type is `message` so `notif_production` still flies the total once from the outfit.

StatesTrait suite 61 passed. Full suite 1181 passed.

## Leftover

Studio log smoke after SFTP: Production shows one line per producing card, then the player total / stash. No client work unless they want per-card GR flights later — that would be a separate UX change.

I like keeping animation on the total. Flying every deed would look nicer but it was not asked, and the current handler assumes one `production` notif per player.
