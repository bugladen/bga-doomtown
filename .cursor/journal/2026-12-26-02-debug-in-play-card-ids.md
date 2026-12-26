# Debug overlay: in-play card ids

User asked: when `window.isDebug`, show the card id in the lower-right of every in-play card.

Last note (12-26-01) was rules Q&A only. Hattie `_24076` was the last card work.

## What "card id" means here

`data-card-id` / `card.id` is the DB instance id, not the printed type code (`data-code`, e.g. 24076). Studio helpers (`debug_BootCard`, etc.) take that instance id. The existing `createCardHtml` comment already says inspect-on-art is for that id. Showing the printed code would not help those helpers.

If they actually wanted the catalog number they can say so.

## Approach

CSS `::after { content: attr(data-card-id) }` gated on `html.dt-debug`, not a JS badge.

WHY: `paintDudeStatBadges` / `refreshDeedStatBadges` strip and rebuild child badges. A JS overlay would have to be re-appended on every paint path (dude, deed, goods attach, condition, shootout rebuild). Pseudo-element survives those wipes and automatically covers every `.dt-card` from `createCardHtml`.

`html.dt-debug` rather than a class on the game area: discard flyers are appended to `document.body`.

Lower-right is already occupied by upkeep (every Dude) and production (every Deed/Outfit). Sit the id in the true corner on Goods/Spells; lift it above the GR chip when those badges exist so Studio play still shows upkeep. User said "corner" — lifting is still the lower-right region.

Shootout panel dudes are in-play copies. Their art node did not carry `data-card-id` (the wrapper did). Add it on `.dt-shootout-dude-art` so the same attr overlay works. Attachments already have `data-card-id` on `.dt-card`.

Skip hand / stock: those are not in play. Skip discard dialog: those are `<img>` tiles, not in-play seats.

No PHP, so no regression suite. Studio table was not open (Browser MCP also wanted an Allow click). Verified with a throwaway HTML fixture + doomtown.css: ids show only with `html.dt-debug`; goods/spells sit in the true corner; dudes/deeds/outfits lift above the GR chip; shootout art + attach copies work; 740px card shrink still reads. Fixture deleted after.

I still wonder if they meant the printed code (24076) rather than the instance id. Instance id is what Studio debug_* takes, so I went with that. If they wanted both, easy to switch `content` to `attr(data-code)` or show both.

Studio SFTP is on them — CSS/JS won't appear until they upload.
