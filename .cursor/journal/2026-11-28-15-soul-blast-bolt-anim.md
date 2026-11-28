# Soul Blast bolt animation (shootout24181)

## Goal

Blue energy bolt in the shootout panel from Soul Blast (`24181` attach face) → opposing target Dude, matching card art.

## WHY this approach

Dedicated `soulBlastCast` notif (not plain `message`) so all clients sync the FX on Confirm. Client-only on the caster’s Confirm click would leave opponents with a silent cast and no shared beat before boot/pull notifs.

DOM: `#dt-shootout-attach-{spellId}` → `.dt-shootout-dude[data-card-id="{target}"]`. Fallback to board `#card-*` if panel nodes missing. Collapsed panel is expanded first (body is `display:none` → zero rects). Left open after cast so the hit stays visible.

SVG jagged path + cyan glow (Web Animations stroke-dashoffset) mirrors GR flyer style and the printed bolt. Impact ring + `dt-soul-blast-target-hit` outline on the posse face.

## Shipped

- PHP: `Action_24181::resolveConfirmTarget` → `soulBlastCast` with `spell_id` / `dude_id`
- JS: `animateSoulBlastBolt` / `buildSoulBlastBoltPath` in Utilities; `notif_soulBlastCast` dynamic sync
- CSS: `.dt-soul-blast-*` overlay + target glow
- Test: success path asserts one `soulBlastCast` with ids

## Feel

Looks intentional once you see the card art. Slightly theatrical for a Hex cast — that’s the point. If more Hexes need bolts later, rename notif/helper to something generic (`hexCastBolt`) rather than copying Soul Blast–named bits.
