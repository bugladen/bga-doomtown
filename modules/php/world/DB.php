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
 * Persistence helpers for the World event queue (and later card sync).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\world\events\Event;

class DB
{
    private Game $game;

    public function __construct(Game $game)
    {
        $this->game = $game;
    }

    public function queueEvent(Event $event): void
    {
        $priority = $event->priority;
        $serialized = addslashes(serialize($event));
        $this->game->DbQuery(
            "INSERT INTO events (event_priority, event_serialized) VALUES ({$priority}, '{$serialized}')"
        );
    }

    public function stackEvent(Event $event): void
    {
        $priority = Event::HIGHEST_PRIORITY;
        $result = $this->game->getUniqueValueFromDB('SELECT MIN(event_priority) FROM events');
        if ($result !== null) {
            $priority = (int) $result - 1;
        }

        $event->priority = $priority;
        $event->wasStacked = true;
        $serialized = addslashes(serialize($event));
        $this->game->DbQuery(
            "INSERT INTO events (event_priority, event_serialized) VALUES ({$priority}, '{$serialized}')"
        );
    }

    public function peekNextEvent(): ?Event
    {
        $data = $this->game->getObjectFromDB(
            'SELECT event_id AS id, event_serialized AS json FROM events ORDER BY event_priority, event_id LIMIT 1'
        );
        if (!$data) {
            return null;
        }

        return $this->unserializeEvent($data['json']);
    }

    public function peekNextEventByRunImmediately(): ?Event
    {
        $data = $this->game->getObjectFromDB(
            "SELECT event_id AS id, event_serialized AS json FROM events
             WHERE event_serialized LIKE '%runImmediately\";b:1%'
             ORDER BY event_priority, event_id LIMIT 1"
        );
        if (!$data) {
            return null;
        }

        return $this->unserializeEvent($data['json']);
    }

    public function hasQueuedReactionTransition(): bool
    {
        $rows = $this->game->getCollectionFromDb(
            "SELECT event_serialized AS json FROM events
             WHERE event_serialized LIKE '%EventTransition%'
             ORDER BY event_priority, event_id"
        );
        if (!is_array($rows)) {
            return false;
        }
        foreach ($rows as $row) {
            $event = $this->unserializeEvent((string) ($row['json'] ?? ''));
            if ($event instanceof \Bga\Games\doomtown\world\events\EventTransition
                && $event->transition === 'reaction'
            ) {
                return true;
            }
        }

        return false;
    }

    public function getNextEvent(): ?Event
    {
        // Same-priority events stay FIFO via event_id.
        $data = $this->game->getObjectFromDB(
            'SELECT event_id AS id, event_serialized AS json FROM events ORDER BY event_priority, event_id LIMIT 1'
        );

        if (!$data) {
            return null;
        }

        $this->game->DbQuery("DELETE FROM events WHERE event_id = {$data['id']}");

        return $this->unserializeEvent($data['json']);
    }

    public function getNextEventByRunImmediately(): ?Event
    {
        $data = $this->game->getObjectFromDB(
            "SELECT event_id AS id, event_serialized AS json FROM events
             WHERE event_serialized LIKE '%runImmediately\";b:1%'
             ORDER BY event_priority, event_id LIMIT 1"
        );

        if (!$data) {
            return null;
        }

        $this->game->DbQuery("DELETE FROM events WHERE event_id = {$data['id']}");

        return $this->unserializeEvent($data['json']);
    }

    private function unserializeEvent(string $serialized): ?Event
    {
        $event = unserialize($serialized);
        return $event instanceof Event ? $event : null;
    }
}
