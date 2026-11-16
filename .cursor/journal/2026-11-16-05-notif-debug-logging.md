# Notification debug console logging

## Why

Studio debugging is hard without seeing which notifications fire and with what args. 7s5s already gates `console.info` behind studio host / `#debug` and calls `debug()` at the start of each `notif_*` handler.

## What

- `Game.js`: define `window.isDebug` / `window.debug` (no-op when not debugging).
- `Notifications.js`: log subscription setup and each handler name + payload.

## Notes

Enable with Studio URL or by appending `#debug` on production-like hosts.
