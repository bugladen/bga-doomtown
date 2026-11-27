<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2;

use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventDudeJoinedPosse;

class _24095 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24095';
        $this->Title = clienttranslate('"Mahogany" Jackson');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 95;
        $this->Quantity = 2;
        $this->Text = clienttranslate('Whenever Mahogany joins a posse, discard the top two cards of your deck.');
        $this->Flavor = clienttranslate('"I came back to Gomorra to put my father to rest, not to take his place."');
        $this->Keywords = [
            clienttranslate('Kung Fu 1'),
        ];
        $this->Illustrator = 'Mario Wibisono';
        $this->Image = '24095.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 5;
        $this->Value = 'Spades5';
        $this->Cost = 4;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }

    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        // Forced: Whenever Mahogany joins a posse, discard the top two cards of your deck.
        // WHY card-local (7s Corncob): EventHub only mutates board; mill is printed ability text.
        if (!($event instanceof EventDudeJoinedPosse)
            || (int) $event->dudeId !== $this->Id
            || $this->ControllerId <= 0
        ) {
            return;
        }

        $game = $event->world->game;
        $playerId = (int) $this->ControllerId;
        $players = $game->loadPlayersBasicInfos();

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${card_inject_code} joins a posse: discard the top two cards of ${player_name}\'s deck'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? $game->getPlayerNameById($playerId),
                'card_inject_code' => $this->getInjectCode(),
            ]
        );

        $game->discardTopCardsFromPlayerDeck($playerId, 2);
    }
}
