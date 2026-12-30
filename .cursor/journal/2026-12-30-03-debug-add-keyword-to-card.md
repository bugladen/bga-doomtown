# debug_AddKeywordToCard

User asked for a Studio `debug_` that adds a Keyword to a card in play. Last note was the shootout bare-dude undim; unrelated.

## Why this shape

Studio already takes the DB instance id (`debug_BootCard`, `debug_SetBounty`). Same here, plus the keyword label as typed (`Deputy`, `Huckster 2`).

User said "a card", not "a dude". `GrantedKeywords` lives on `Card`, hover merges it via `getAllKeywordLabels()`, and resetCard already clears grants on leave-play. Restricting to Dudes would make deed/goods keyword smoke-tests impossible from Studio.

## Grant path

- Dudes: `grantKeywordToDude` so Bobo still hears `EventDudeKeywordChanged`. Drain with `runEvents(true)` — debug must not advance the machine.
- Other in-play types: persist the same `GrantedKeywords` list. No new event. `EventDudeKeywordChanged` is Dude-keyed; inventing `EventCardKeywordChanged` for a Studio helper is more than this ask. If Tin Star / a deed grant later needs observers, add the event then.

Do not mutate printed `Keywords`. Leave-play reset would otherwise be wrong.

## Hover

EventHub still says keyword change is card-react only, hover sync reserved. Without a client notif, Studio hover would lie until refresh. Send `cardKeywordsChanged` with full `getPropertyArray` and merge + `refreshTooltipForCard` (same idea as condition stamps). No badge pulse — keywords are hover-only.

## Shipped

`debug_AddKeywordToCard(cardId, keyword)` on DebugTrait. Client `cardKeywordsChanged` merges props and rebuilds Tippy. Tests in DebugTrait_Test: Dude grant, Bobo Huckster drain, deed, attached goods, rejections. Full suite 1269/0.

JS/PHP need Studio upload. No live table this turn (Browser MCP wanted Allow; Cursor browser had no tabs).

## Out of scope

No `debug_RemoveKeyword`. User asked add only. `removeGrantedKeywordFromDude` already exists for production. Duplicate exact labels are not granted twice (`grantKeywordToDude` / non-Dude in_array), but a second call still logs "gained". Harmless for Studio.
