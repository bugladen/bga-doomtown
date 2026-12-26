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

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventNightfallBegin;

/**
 * Killer Bunnies Casino — controller may discard one extra card each Nightfall.
 *
 * WHY no Actin': printed text is a trait, not a Noon ability. Nightfall already
 * lets the player discard 0..allowance, so this card only raises that allowance.
 *
 * WHY the deed may be booted: traits apply while the card is in play. The printed
 * text never says unbooted.
 */
class _24119 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24119';
        $this->Title = clienttranslate('Killer Bunnies Casino');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 119;
        $this->Quantity = 2;
        $this->Text = clienttranslate('The controller of this deed may discard one additional card each Nightfall.');
        $this->Flavor = clienttranslate('"I sure do miss Clementine and her bar. Here\'s hoping I can find an establishment with equal beauties in Lost Angels." -Pancho Castillo');
        $this->Keywords = [
            clienttranslate('Public'),
            clienttranslate('Saloon'),
            clienttranslate('Casino'),
        ];
        $this->Illustrator = 'David Hovey';
        $this->Image = '24119.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 6;
        $this->Value = 'Diams6';
        $this->Cost = 3;
        $this->Control = 1;
        $this->Production = 2;

        $this->resetCard();
    }

    /**
     * The controller of this deed may discard one additional card each Nightfall.
     * Controller is ControllerId, not OwnerId.
     */
    public function getNightfallDiscardAllowanceBonus(Game $game, int $playerId): int
    {
        unset($game);
        if (!$this->isInPlay()) {
            return 0;
        }
        if ((int) $this->ControllerId !== $playerId) {
            return 0;
        }

        return 1;
    }

    /**
     * Announce at Nightfall begin so the table sees the raised discard allowance
     * before that player's discard window opens.
     *
     * WHY ControllerId: printed text says controller, and a control flip moves
     * the extra discard with the deed.
     */
    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        if (!($event instanceof EventNightfallBegin) || !$this->isInPlay()) {
            return;
        }

        $playerId = (int) $this->ControllerId;
        if ($playerId <= 0) {
            return;
        }

        $game = $event->world->game;
        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name']
            ?? $game->getPlayerNameById($playerId);
        $allowance = $game->getNightfallDiscardAllowance($playerId);

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} may discard up to ${allowance} cards this Nightfall (${card_inject_code})'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'allowance' => $allowance,
                'card_id' => $this->Id,
                'card_inject_code' => $this->getInjectCode(),
            ]
        );
    }
}
