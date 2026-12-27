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

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventCardInfluenceReducing;

class _24179 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24179';
        $this->Title = clienttranslate('Fancy New Hat');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 179;
        $this->Quantity = 2;
        $this->Text = clienttranslate('This dude\'s influence cannot be reduced by other players\' abilities.');
        $this->Flavor = clienttranslate('"One per customer now, ya hear?" -Pettigrew');
        $this->Keywords = [
            clienttranslate('Attire'),
        ];
        $this->Illustrator = 'Ambrose H. Hoilman';
        $this->Image = '24179.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 13;
        $this->Value = 'Hearts13';
        $this->Cost = 1;
        $this->Bullets = null;
        $this->Influence = 1;
        $this->Control = null;
        $this->Shooter = '';

        $this->resetCard();
    }

    /**
     * Other players' abilities cannot reduce this dude's influence (DT2e).
     * Own abilities, traits (Hustings), and Nightfall expiry still apply.
     */
    public function eventCheck(Event $event): void
    {
        parent::eventCheck($event);

        if (!($event instanceof EventCardInfluenceReducing) || !$this->isInPlay()) {
            return;
        }
        if (preg_match('/^Dude-(\d+)$/', $this->Location, $matches) !== 1) {
            return;
        }
        if ((int) $matches[1] !== (int) $event->cardId) {
            return;
        }

        $hostControllerId = (int) $event->controllerId;
        $game = $event->world->game ?? null;
        if ($game !== null) {
            $host = $game->getCardObjectFromDb((int) $matches[1]);
            if ($host instanceof Dude) {
                $hostControllerId = (int) $host->ControllerId;
            }
        }

        // WHY ControllerId: "other players" keys off who controls the ability vs the dude.
        if ((int) $event->playerId === $hostControllerId) {
            return;
        }

        throw new UserException(clienttranslate(
            'This dude\'s influence cannot be reduced by other players\' abilities.'
        ));
    }
}
