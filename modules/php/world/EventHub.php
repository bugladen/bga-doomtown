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
use Bga\Games\doomtown\world\events\EventCardBooted;
use Bga\Games\doomtown\world\events\EventCardDiscardedFromPlay;
use Bga\Games\doomtown\world\events\EventCardUnbooted;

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

            case $event instanceof EventCardBooted:
                $this->handleCardBooted($event);
                break;

            case $event instanceof EventCardUnbooted:
                $this->handleCardUnbooted($event);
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
            clienttranslate('${player_name} discards ${card_name} from play'),
            [
                'i18n' => ['card_name'],
                'player_id' => $ownerId,
                'player_name' => $playerName,
                'card_id' => $event->cardId,
                'card_name' => $card->Title,
                'from_location' => $fromLocation,
                'card' => $card->getPropertyArray($this->game),
                'discard' => $this->game->getCardPropertiesInPlayerDiscard($ownerId),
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
            clienttranslate('${player_name} boots ${card_name}'),
            [
                'i18n' => ['card_name'],
                'player_id' => $event->playerId,
                'player_name' => $this->game->getPlayerNameById($event->playerId),
                'card_id' => $card->Id,
                'card_name' => $card->Title,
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
            clienttranslate('${player_name} unboots ${card_name}'),
            [
                'i18n' => ['card_name'],
                'player_id' => $event->playerId,
                'player_name' => $this->game->getPlayerNameById($event->playerId),
                'card_id' => $card->Id,
                'card_name' => $card->Title,
            ]
        );
    }
}
