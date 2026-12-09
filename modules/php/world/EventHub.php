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

use Bga\Games\doomtown\cards\dt2\actions\Action_24079;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventActionUsed;
use Bga\Games\doomtown\world\events\EventCardBooted;
use Bga\Games\doomtown\world\events\EventCardDiscardedFromPlay;
use Bga\Games\doomtown\world\events\EventCardUnbooted;
use Bga\Games\doomtown\world\events\EventDudeAced;
use Bga\Games\doomtown\world\events\EventDudeDiscarded;
use Bga\Games\doomtown\world\events\EventProductionPhaseEnd;

trait EventHub
{
    public function handleEvent(Event $event): void
    {
        if ($event->canceled) {
            return;
        }

        switch (true) {
            case $event instanceof EventCardDiscardedFromPlay:
                $this->handleCardDiscardedFromPlay($event);
                break;

            case $event instanceof EventDudeDiscarded:
                $this->handleDudeDiscarded($event);
                break;

            case $event instanceof EventDudeAced:
                $this->handleDudeAced($event);
                break;

            case $event instanceof EventCardBooted:
                $this->handleCardBooted($event);
                break;

            case $event instanceof EventCardUnbooted:
                $this->handleCardUnbooted($event);
                break;

            case $event instanceof EventActionUsed:
                $this->handleActionUsed($event);
                break;

            case $event instanceof EventProductionPhaseEnd:
                // WHY: Ike (_24079) Rowdy lasts until after next Production — sweep here so
                // expiry does not depend on Ike still being in play.
                Action_24079::clearExpiredRowdyConditions($this->game);
                break;

            default:
                break;
        }
    }

    private function handleCardDiscardedFromPlay(EventCardDiscardedFromPlay $event): void
    {
        $card = $this->getCardById($event->cardId);
        if ($card === null) {
            return;
        }

        $ownerId = $event->ownerId > 0 ? $event->ownerId : ($card->OwnerId ?: $card->ControllerId);
        $discardPile = $this->game->getPlayerDiscardName($ownerId);
        $fromLocation = $event->fromLocation !== '' ? $event->fromLocation : $card->Location;

        $this->game->moveCard($event->cardId, $discardPile, $ownerId, $card);
        $card->resetCard();
        $card->Location = $discardPile;
        $card->IsUpdated = true;

        $players = $this->game->loadPlayersBasicInfos();
        $playerName = $players[$ownerId]['player_name'] ?? '';

        $this->game->notifyAllPlayers(
            'cardDiscardedFromPlay',
            clienttranslate('${player_name} discards ${card_inject_code} from play'),
            [
                'player_id' => $ownerId,
                'player_name' => $playerName,
                'card_id' => $event->cardId,
                'card_inject_code' => $card->getInjectCode(),
                'from_location' => $fromLocation,
                'card' => $card->getPropertyArray($this->game),
                'discard' => $this->game->getCardPropertiesInPlayerDiscard($ownerId),
            ]
        );
    }

    private function handleDudeDiscarded(EventDudeDiscarded $event): void
    {
        $card = $this->getCardById($event->dudeId);
        if ($card === null) {
            return;
        }

        $ownerId = $event->ownerId > 0 ? $event->ownerId : ($card->OwnerId ?: $card->ControllerId);
        $controllerId = (int) $card->ControllerId;
        if ($controllerId <= 0) {
            $controllerId = $ownerId;
        }
        $discardPile = $this->game->getPlayerDiscardName($ownerId);
        $fromLocation = $event->fromLocation !== '' ? $event->fromLocation : $card->Location;

        $this->game->moveCard($event->dudeId, $discardPile, $ownerId, $card);
        $card->resetCard();
        $card->Location = $discardPile;
        $card->IsUpdated = true;

        // WHY: Deed control first so panel Control matches final controllers, then
        // include the controller's Influence/Control so the client panel updates.
        $this->game->refreshDeedControlAfterMove($fromLocation, $discardPile);
        $influence = $this->game->getTotalInfluenceForPlayer($controllerId);
        $control = $this->game->getTotalControlForPlayer($controllerId);

        $players = $this->game->loadPlayersBasicInfos();
        $playerName = $players[$ownerId]['player_name'] ?? '';

        $this->game->notifyAllPlayers(
            'cardDiscardedFromPlay',
            clienttranslate('${player_name} discards ${card_inject_code} from play'),
            [
                'player_id' => $ownerId,
                'player_name' => $playerName,
                'controller_id' => $controllerId,
                'card_id' => $event->dudeId,
                'card_inject_code' => $card->getInjectCode(),
                'from_location' => $fromLocation,
                'card' => $card->getPropertyArray($this->game),
                'discard' => $this->game->getCardPropertiesInPlayerDiscard($ownerId),
                'influence' => $influence,
                'control' => $control,
            ]
        );
    }

    private function handleDudeAced(EventDudeAced $event): void
    {
        $card = $this->getCardById($event->dudeId);
        if ($card === null) {
            return;
        }

        $ownerId = $event->ownerId > 0 ? $event->ownerId : ($card->OwnerId ?: $card->ControllerId);
        $controllerId = (int) $card->ControllerId;
        if ($controllerId <= 0) {
            $controllerId = $ownerId;
        }
        $bootHill = $this->game->getPlayerBootHillName($ownerId);
        $fromLocation = $event->fromLocation !== '' ? $event->fromLocation : $card->Location;

        $this->game->moveCard($event->dudeId, $bootHill, $ownerId, $card);
        $card->resetCard();
        $card->Location = $bootHill;
        $card->IsUpdated = true;

        // WHY: Deed control first so panel Control matches final controllers, then
        // include the controller's Influence/Control so the client panel updates.
        $this->game->refreshDeedControlAfterMove($fromLocation, $bootHill);
        $influence = $this->game->getTotalInfluenceForPlayer($controllerId);
        $control = $this->game->getTotalControlForPlayer($controllerId);

        $players = $this->game->loadPlayersBasicInfos();
        $playerName = $players[$ownerId]['player_name'] ?? '';

        $this->game->notifyAllPlayers(
            'cardAced',
            clienttranslate('${player_name} aces ${card_inject_code}'),
            [
                'player_id' => $ownerId,
                'player_name' => $playerName,
                'controller_id' => $controllerId,
                'card_id' => $event->dudeId,
                'card_inject_code' => $card->getInjectCode(),
                'from_location' => $fromLocation,
                'card' => $card->getPropertyArray($this->game),
                'bootHill' => $this->game->getCardPropertiesInPlayerBootHill($ownerId),
                'influence' => $influence,
                'control' => $control,
            ]
        );
    }

    private function handleCardBooted(EventCardBooted $event): void
    {
        $card = $this->getCardById($event->cardId);
        if ($card === null) {
            return;
        }

        $card->Booted = true;
        $card->IsUpdated = true;

        $this->game->notifyAllPlayers(
            'cardBooted',
            clienttranslate('${player_name} boots ${card_inject_code}'),
            [
                'player_id' => $event->playerId,
                'player_name' => $this->game->getPlayerNameById($event->playerId),
                'card_id' => $card->Id,
                'card_inject_code' => $card->getInjectCode(),
            ]
        );
    }

    private function handleCardUnbooted(EventCardUnbooted $event): void
    {
        $card = $this->getCardById($event->cardId);
        if ($card === null) {
            return;
        }

        $card->Booted = false;
        $card->IsUpdated = true;

        $this->game->notifyAllPlayers(
            'cardUnbooted',
            clienttranslate('${player_name} unboots ${card_inject_code}'),
            [
                'player_id' => $event->playerId,
                'player_name' => $this->game->getPlayerNameById($event->playerId),
                'card_id' => $card->Id,
                'card_inject_code' => $card->getInjectCode(),
            ]
        );
    }

    private function handleActionUsed(EventActionUsed $event): void
    {
        // WHY: Empty log — UI-only sync for hover strikethrough (7s5s actionUsed).
        $this->game->notifyAllPlayers(
            'actionUsed',
            '',
            [
                'playerId' => $event->playerId,
                'ownerId' => $event->ownerId,
                'actionId' => $event->actionId,
                'used' => $event->used,
            ]
        );
    }
}
