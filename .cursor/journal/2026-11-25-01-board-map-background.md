# Board map background

## Context

User dropped a Weird West parchment map (Deadlands-style: Coyote Confederation, Sioux Nations) and asked to put it on the game board background.

## What was already there

`img/backgrounds/background.jpg` already held the same art at **1440×960** (~339 KB). User upload was the same map at **1024×682** (~169 KB). CSS never referenced the file — `#doomtown-table` used pure sand gradients + synthetic dust grain.

## Decision

- **Keep the higher-res asset** already in `img/backgrounds/background.jpg` — do not overwrite with the smaller upload.
- Wire `#doomtown-table` / `.doomtown-table` to `url('img/backgrounds/background.jpg')` with `cover` / `center`.
- Replace the CSS dust-grain `::before` with a light sand wash so labels/chrome stay readable without burying the map.
- Leave `--sand-mid` as `background-color` fallback while the image loads.

## WHY not put it on `html` like 7s5s Theah_Map

7s5s tiles the map on `html` behind the whole page. User asked for the **game board** background — scoped to `#doomtown-table` so BGA chrome / player panels stay untouched. Can promote to page-level later if they want the whole Studio frame wrapped in parchment.

## Unfinished / watch

- If labels feel muddy on Studio, tweak the `::before` wash opacity (currently ~0.18–0.28).
- Deploy needs the `img/backgrounds/` path on Studio SFTP — confirm that folder syncs with the rest of `img/`.
