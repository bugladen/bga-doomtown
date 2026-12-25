# `debug_DiscardAttachedGoods`

Studio helper: unequip a Goods from a Dude and discard it.

## Context inherited

Last work was Erik `_24070` (While Mystical / Melee). Important leftover: `EventHub::handleCardDiscardedFromPlay` now refreshes the host Dude's Modified* and ships `dude` props on `cardDiscardedFromPlay`. Attachments live in `Dude-{id}` and **are not loaded by `World::buildWorld()`** — callers must `addCardToWorld` before queueing discard, or the hub silently no-ops (`getCardById` returns null). Faithful Hound `_24153` already does that.

## Decision

Route through `EventCardDiscardedFromPlay` + `runEvents(true)`, same as Boot/Unboot. Do not hand-move to discard: the hub is what resets the card, peels shootout clones, refreshes host bonuses, Long Strides production, and client discard animation.

Signature: `debug_DiscardAttachedGoods(int $cardId)` — the goods DB id, matching `debug_BootCard`. Dude id is redundant because location is `Dude-{id}`. Reject spells, goods in hand, and anything not on a Dude (Improvements on deeds, if they show up later).

Lookup from DB, not `world->getCardById` after `buildWorld` — attachments are missing from the RAM set otherwise, which would look like "Goods not found" even when the card is equipped.

Host lookup also from DB: Dude at a deed seat is loaded, but keeping the same DB path avoids depending on which seats `buildWorld` knows about.

Shootout: if `SHOOTOUT_ACTIVE`, call `notifyPosseSync` after discard so panel totals rebuild. `cardDiscardedFromPlay` already peels the attach clone and pulses host badges, but posse bullet sums live on `posseFormed`. Only when a shootout is actually running — empty-posse `posseFormed` outside a fight would be noise.

Skip extra DEBUG log: the hub already logs the discard, which is the client animation hook (same as Boot reusing `cardBooted`).

## Trap: `getCardObjectFromDb` on a missing id

First test pass exploded on `debug_DiscardAttachedGoods(999999)` — DeckTrait unserialize of a null row. `World::getCardById` is the right Studio lookup: missing → null, and the DB fallback finds Dude-{id} attachments that `buildWorld` never loaded. Still `addCardToWorld` both goods and host before queueing so EventHub `handleEvent` RAM walk includes them.

## Outcome

Shipped `debug_DiscardAttachedGoods(int $cardId)`. Tests cover Stud drop on Pearl-Handled Revolver, skipTransitions, shootout `posseFormed`, and rejections (missing / dude / hand goods). Full suite 1001 passed.
