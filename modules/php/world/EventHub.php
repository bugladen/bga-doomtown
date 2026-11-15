<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * World-side handlers for events after (or before) cards see them.
 * Pattern mirrors 7s5s EventHub: switch on event type, mutate board, notify.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world;

use Bga\Games\doomtown\world\events\Event;

trait EventHub
{
    public function handleEvent(Event $event): void
    {
        if ($event->canceled) {
            return;
        }

        // Concrete handlers land here as Doomtown events are implemented, e.g.:
        // case $event instanceof EventCardMoved: ...
        switch (true) {
            default:
                break;
        }
    }
}
