# Deed splay follows Dude on move

> **SUPERSEDED 2026-12-13** by `2026-12-13-05-move-always-splay-dest.md` — always unsplay origin + splay destination (any location stack), not only deed→deed when origin was still open. Confirm-on-Move collapses origin first, which made the old gate a no-op for High Noon Move.

## Ask

When a Dude moves to a new deed and the previous deed is splayed, collapse the previous deed and splay the destination.

## WHY

Location splay is local UI focus (click the deed/outfit anchor). If you had deed A open to watch occupants and a Dude moves A→B, leaving A open and B tucked is the wrong “camera”: you’re staring at the empty/stale fan while the action is at B. Transferring the fan only when A was already splayed avoids forcing a splay on every move (Home→Deed, TS→Deed, or moves while everything is tucked stay quiet).

## Where

Client only — `Utilities.js`:

- `isDeedLocationStack` — street / out-of-town deeds (not Outfit, not Town Square)
- `followDeedSplayOnDudeMove` — close origin + `openLocationStackSplay(dest)` when flags say so
- `animateDudeMove` — capture `fromWasSplayed` **before** place/refresh (empty origin clears the class in `refreshOriginLocationStack`), then transfer before flight `toRect` so the clone lands on the splayed seat
- `notif_moveDude` fallback path mirrors the same flags when `animateDudeMove` is missing

## Deliberate non-goals

- Do **not** auto-splay when leaving Home / Town Square even if Outfit was open
- Do **not** open destination if origin was tucked
- Actor-only vs all clients: splay is per-client DOM; each viewer who had origin open gets the transfer. That matches “my board focus follows the Dude I was looking at,” not goods attach’s actor-only rule.

## Risk

`openLocationStackSplay` already collapses other splays on the same `.player-street`; we still close origin explicitly so cross-street / out-of-town→in-town transfers don’t leave a remote fan open.
