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

use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventCardEnteredPlay;
use Bga\GameFramework\SystemException;

class _24154 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24154';
        $this->Title = clienttranslate('Tusk');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 154;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>After this card enters play, draw a card.</p>
<p>This dude gets +5 value for the purpose of opposing card effects.</p>');
        $this->Flavor = clienttranslate('"Not a classier tool out there for hunting." -Shelby Hunt');
        $this->Keywords = [
            clienttranslate('Weapon'),
        ];
        $this->Illustrator = 'Ambrose H. Hoilman';
        $this->Image = '24154.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 4;
        $this->Value = 'Hearts4';
        $this->Cost = 1;
        $this->Bullets = 1;
        $this->Influence = null;
        $this->Shooter = clienttranslate('Bonus');

        $this->resetCard();
    }

    public function getHostValueBonusForOpposingEffects(): int
    {
        return 5;
    }

    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        // Forced: After this card enters play, draw a card.
        if (
            !($event instanceof EventCardEnteredPlay)
            || (int) $event->cardId !== $this->Id
            || !$this->isInPlay()
        ) {
            return;
        }

        $game = $event->world->game;
        $playerId = $event->playerId > 0 ? $event->playerId : (int) $this->ControllerId;
        if ($playerId <= 0) {
            return;
        }

        $deckLocation = $game->getPlayerDeckName($playerId);
        $discardLocation = $game->getPlayerDiscardName($playerId);
        if (
            $game->cards->countCardsInLocation($deckLocation) === 0
            && $game->cards->countCardsInLocation($discardLocation) === 0
        ) {
            return;
        }

        try {
            $drawn = $game->playerDrawCard($playerId);
        } catch (SystemException) {
            return;
        }

        $players = $game->loadPlayersBasicInfos();
        $game->notifyPlayer(
            $playerId,
            'drawCard',
            clienttranslate('Private: You drew ${card_inject_code} because of ${source_inject_code}.'),
            [
                'card_inject_code' => $drawn->getInjectCode(),
                'source_inject_code' => $this->getInjectCode(),
                'card' => $drawn->getHandPropertyArray($game, $playerId),
            ]
        );
        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} drew a card because of ${card_inject_code}.'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? $game->getPlayerNameById($playerId),
                'card_inject_code' => $this->getInjectCode(),
            ]
        );
        $game->notifyPlayerDeckCount($playerId);
    }
}
