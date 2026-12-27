# Dude move: attachments should fly with the host

User: when a dude with an equipped good moves, the good should animate with him. Currently the good is drawn at the new location first, then the dude flies.

Last session: Fancy New Hat skill wrap-up. Unrelated.

## Root cause (read, not yet reproduced on a live table)

`animateDudeMove` in `Utilities.js`:

1. `placeDudeAtLocation` + `placeAttachmentsForDude` put the host **and** goods at the destination immediately.
2. Deed/home: `placeOccupantInLocationStack` even moves the existing `.dt-goods-stack` as a unit — goods jump before any flight.
3. TS: `removeCardNode` destroys the stack; `placeAttachmentsForDude` redraws goods at TS.
4. Flight then hides **only** `#card-{dudeId}` (`toEl.style.visibility = 'hidden'`). Goods are siblings in the stack, so they stay visible at the destination.
5. The flyer is a clone of the dude face only.

First animation frame: goods already at dest, dude clone leaving origin. Matches the report.

## Plan

- Snapshot attachments from `gamedatas.dudeAttachments` before the place rebuild.
- Hide the whole dest `.dt-goods-stack` during flight (layout stays; `getBoundingClientRect` still works).
- Build the flyer with tucked goods clones (fake ids so dest `#card-{id}` stays unique) behind the dude.
- Keep collapsed tuck on the flyer even if dest splay opens — the fan is a seated look, not a flight look.
- Unhide in finally so an aborted flight cannot leave the stack invisible.

Did not route this onto `animateCardOntoBoard` — that helper is for hand/deck → board faces without attachments.

JS-only; PHP regression rule does not apply.

## Shipped

`animateDudeMove` now snapshots `getAttachmentsForDude`, hides the dest goods stack, and puts tucked goods clones on the flyer (ids `flyer-att-{dude}-{good}`). Flyer CSS peeks occupants left of the dude. Hide/unhide is in `finally`.

## Verify

Studio SCP was skipped by the user, so I did not exercise table 1029000. Local harness (`tmp/move-goods-anim.html`, deleted after) imported real `Utilities.animateDudeMove`:

- TS → Deed-99 at 80ms: dest stack `visibility:hidden`, flyer had dude + 1 goods, dest seat empty
- 280ms: flyer mid-path with Bowie peek still on the dude
- land: dest visible, flyer gone
- reverse Deed → TS: same hide + flyer goods; land back in `#town-square-cards`

SFTP `uploadOnSave` may already have pushed JS/CSS; otherwise Studio needs a reload after the files sync. Live table still has the old client until then.

Did not fly a splayed goods fan — dest splay is a seated look. Booted host still rotates the whole flyer, goods included.
