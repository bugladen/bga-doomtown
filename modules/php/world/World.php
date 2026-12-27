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
 * In-memory town / board model and event orchestrator (Doomtown analogue of 7s5s Theah).
 *
 * Core loop: queueEvent → runEvents drains the DB queue → EventHub + cards handle each event
 * → EventTransition / EventChangeActivePlayer may leave the hub early.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventChangeActivePlayer;
use Bga\Games\doomtown\world\events\EventTransition;

class World
{
    public Game $game;

    /** @var array<int, Card> */
    private array $cards = [];

    private DB $db;
    private bool $worldBuilt = false;
    /**
     * WHY: refreshDudeAttachmentBonuses drains Modified* events with runEvents(true).
     * A nested skipTransitions drain would steal the next queued event (e.g. the
     * other player's NightfallRefresh) before the outer event finishes delivering.
     *
     * Depth, not a boolean: BGA nextState runs the next game-state action
     * immediately. After HIGH_NOON_END_EVENTS drains, SUNDOWN_BEGIN_EVENTS
     * calls stRunEvents while the previous hub is still on the stack. That
     * nested runEvents(false) must still drain and transition.
     */
    private int $runEventsDepth = 0;

    use EventHub;

    public function __construct(Game $game)
    {
        $this->game = $game;
        $this->db = new DB($game);
    }

    public function getDBObject(): DB
    {
        return $this->db;
    }

    public function addCardToWorld(Card $card): void
    {
        $this->cards[$card->Id] = $card;
    }

    public function getCardById(int $cardId): ?Card
    {
        if ($cardId <= 0) {
            return null;
        }

        // WHY: Prefer RAM before buildWorld(). setUsed → getCardById after addCardToWorld
        // used to call buildWorld while worldBuilt was still false, wipe $this->cards, and
        // persist a fresh DB copy that still had Used=false.
        if (isset($this->cards[$cardId])) {
            return $this->cards[$cardId];
        }

        $this->buildWorld();
        if (isset($this->cards[$cardId])) {
            return $this->cards[$cardId];
        }

        $row = $this->game->getObjectFromDB(
            "SELECT card_serialized FROM card WHERE card_id = {$cardId}"
        );
        if ($row === null || !isset($row['card_serialized']) || $row['card_serialized'] === '') {
            return null;
        }

        $card = $this->game->getCardObjectFromDb($cardId);
        $this->cards[$cardId] = $card;

        return $card;
    }

    /**
     * @return array<int, Card>
     */
    public function getAllCards(): array
    {
        $this->buildWorld();
        return $this->cards;
    }

    /**
     * Load cards currently relevant to event delivery into RAM.
     * Draw-deck cards stay out until something moves them into play / hand.
     */
    public function buildWorld(): void
    {
        if ($this->worldBuilt) {
            return;
        }

        $this->cards = [];
        $players = $this->game->loadPlayersBasicInfos();
        $locations = [Game::LOCATION_TOWN_SQUARE];
        foreach (array_keys($players) as $playerId) {
            $playerId = (int) $playerId;
            $locations[] = $this->game->getPlayerHomeName($playerId);
            $locations[] = $this->game->getPlayerStreetLeftName($playerId);
            $locations[] = $this->game->getPlayerStreetRightName($playerId);
            $locations[] = $this->game->getPlayerOutOfTownName($playerId);
            $locations[] = $this->game->getPlayerHandName($playerId);
            $locations[] = $this->game->getPlayerGamblingHandName($playerId);
            $locations[] = $this->game->getPlayerDiscardName($playerId);
            $locations[] = $this->game->getPlayerBootHillName($playerId);
        }

        foreach ($locations as $location) {
            foreach ($this->game->cards->getCardsInLocation($location) as $row) {
                $card = $this->game->getCardObjectFromDb((int) $row['id']);
                $this->cards[$card->Id] = $card;
            }
        }

        // Dudes seated at Deed-{id} after a Noon move (or card effect).
        foreach ($this->cards as $card) {
            if (!$card instanceof \Bga\Games\doomtown\cards\Deed) {
                continue;
            }
            $deedSeat = $this->game->getDeedLocationName($card->Id);
            foreach ($this->game->cards->getCardsInLocation($deedSeat) as $row) {
                $occupant = $this->game->getCardObjectFromDb((int) $row['id']);
                $this->cards[$occupant->Id] = $occupant;
            }
        }

        // WHY: Goods/Spells live under Dude-{id}. eventCheck and NightfallRefresh
        // walk RAM cards, so attached traits (Fancy New Hat _24179) and attached
        // Actions must be present on a fresh BGA request — addCardToWorld during
        // attach does not survive into the next click.
        $dudeIds = [];
        foreach ($this->cards as $card) {
            if ($card instanceof \Bga\Games\doomtown\cards\Dude) {
                $dudeIds[] = (int) $card->Id;
            }
        }
        foreach ($dudeIds as $dudeId) {
            $attachLoc = $this->game->getDudeAttachmentLocationName($dudeId);
            foreach ($this->game->cards->getCardsInLocation($attachLoc) as $row) {
                $attached = $this->game->getCardObjectFromDb((int) $row['id']);
                $this->cards[$attached->Id] = $attached;
            }
        }

        $this->worldBuilt = true;
    }

    public function createEvent(string $eventName): Event
    {
        $className = "\\Bga\\Games\\doomtown\\world\\events\\{$eventName}";
        /** @var Event $event */
        $event = new $className();
        return $event;
    }

    /**
     * Ask every in-world card whether this event is legal.
     * Cards throw if they veto.
     */
    public function eventCheck(Event $event): void
    {
        $this->buildWorld();
        $this->eventCheckCards($event);
    }

    protected function eventCheckCards(Event $event): void
    {
        foreach ($this->cards as $card) {
            $event->world = $this;
            $card->eventCheck($event);
            unset($event->world);
        }
    }

    public function hasQueuedReactionTransition(): bool
    {
        return $this->db->hasQueuedReactionTransition();
    }

    public function queueEvent(Event $event): void
    {
        $this->buildWorld();
        try {
            $this->eventCheck($event);
            $this->db->queueEvent($event);
        } catch (\Exception $e) {
            $this->game->notifyAllPlayers('message', clienttranslate($e->getMessage()), []);
        }
    }

    public function stackEvent(Event $event): void
    {
        $this->buildWorld();
        try {
            $this->eventCheck($event);
            $this->db->stackEvent($event);
        } catch (\Exception $e) {
            $this->game->notifyAllPlayers('message', clienttranslate($e->getMessage()), []);
        }
    }

    /**
     * Drain the event queue until empty or a transition interrupts.
     */
    public function runEvents(bool $skipTransitions = false): void
    {
        // Nested refresh drains (skipTransitions) must not steal the outer queue.
        // Nested hub drains (skipTransitions false) are a later stRunEvents.
        if ($this->runEventsDepth > 0 && $skipTransitions) {
            return;
        }

        $this->runEventsDepth++;
        try {
            $this->drainEvents($skipTransitions);
        } finally {
            $this->runEventsDepth--;
        }
    }

    private function drainEvents(bool $skipTransitions): void
    {
        $this->buildWorld();

        while (true) {
            // WHY: skipTransitions drains mid-play so notifies land immediately.
            // Only reaction EventTransitions stay queued — consuming them here
            // would drop the 7s playerReaction window. Other transitions
            // (hand Job '24216', etc.) still drain silently; those callers
            // already runEvents(false) when they need the hop.
            if ($skipTransitions) {
                $peek = $this->db->peekNextEventByRunImmediately();
                if (!$peek) {
                    $peek = $this->db->peekNextEvent();
                }
                if ($peek instanceof EventTransition && $peek->transition === 'reaction') {
                    return;
                }
            }

            $event = $this->db->getNextEventByRunImmediately();
            if (!$event) {
                $event = $this->db->getNextEvent();
                if (!$event) {
                    break;
                }
            }

            $event->world = $this;

            if (!$event->runEventHubAfterCards) {
                $this->handleEvent($event);
            }

            foreach ($this->cards as $card) {
                $card->handleEvent($event);
            }

            if ($event->runEventHubAfterCards) {
                $this->handleEvent($event);
            }

            foreach ($this->cards as $card) {
                if ($card->IsUpdated) {
                    $card->IsUpdated = false;
                    $this->game->updateCardObjectInDb($card);
                }
            }

            if (!$skipTransitions && $event instanceof EventChangeActivePlayer) {
                $this->game->gamestate->changeActivePlayer($event->playerId);
            }

            if (!$skipTransitions && $event instanceof EventTransition) {
                // WHY fail-closed (7s): orphaned reaction transitions after the
                // source left play or the React was already Used must not open UI.
                if ($event->transition === 'reaction') {
                    $card = $this->getCardById($event->sourceId);
                    if ($card === null || !($card instanceof \Bga\Games\doomtown\cards\IHasReacts)) {
                        continue;
                    }
                    $react = $card->getReactById($event->internalId);
                    if ($react === null || !$react->isAvailable()) {
                        continue;
                    }
                    if ($react instanceof \Bga\Games\doomtown\cards\reacts\CardReact) {
                        $owner = $react->getOwningCard($this->game);
                        if ($owner === null || !$owner->isInPlay()) {
                            continue;
                        }
                    }
                }

                if ($event->getPlayerId()) {
                    $this->game->gamestate->changeActivePlayer($event->getPlayerId());
                }

                $this->game->globals->set(
                    \Bga\Games\doomtown\Game::TRANSITION_SOURCE_ID,
                    $event->sourceId
                );
                $this->game->globals->set(
                    \Bga\Games\doomtown\Game::TRANSITION_INTERNAL_ID,
                    $event->internalId
                );
                $this->game->globals->set(
                    \Bga\Games\doomtown\Game::TRANSITION_CONTEXT_ID,
                    (int) ($event->contextId ?? 0)
                );

                $this->game->gamestate->nextState($event->transition);
                return;
            }
        }

        if ($skipTransitions) {
            return;
        }

        $this->game->gamestate->nextState('endOfEvents');
    }
}
