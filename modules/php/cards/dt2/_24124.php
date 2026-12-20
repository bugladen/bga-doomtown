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

use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventShootoutStarted;

class _24124 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24124';
        $this->Title = clienttranslate('Sherman Mortgage');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 124;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>When a shootout starts, boot this deed.</p>
<p>While unbooted, increase the cost of each other player\'s deeds by 1 for every four deeds that player owns (round down).</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Public'),
        ];
        $this->Illustrator = 'Biagio D\'Alessandro';
        $this->Image = '24124.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 7;
        $this->Value = 'Diams7';
        $this->Cost = 2;
        $this->Control = 1;
        $this->Production = 1;

        $this->resetCard();
    }

    /**
     * "When a shootout starts, boot this deed."
     */
    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        if ($event instanceof EventShootoutStarted && $this->isInPlay() && !$this->Booted) {
            $controllerId = $this->ControllerId > 0 ? $this->ControllerId : $this->OwnerId;
            $event->world->queueEvent(
                EventFactory::createCardBootedEvent($controllerId, $this->Id)
            );
        }
    }

    /**
     * "While unbooted, increase the cost of each other player's deeds by 1 for every
     * four deeds that player owns (round down)."
     */
    public function getOtherPlayerDeedCostIncrease(Game $game, int $playerId): int
    {
        if ($this->Booted || !$this->isInPlay()) {
            return 0;
        }
        $controllerId = $this->ControllerId > 0 ? $this->ControllerId : $this->OwnerId;
        if ($controllerId === $playerId) {
            return 0;
        }

        // WHY: Printed text says "owns", not "controls" — count by OwnerId across in-play deeds.
        $ownedCount = 0;
        foreach ($game->getAllInPlayDeeds() as $deed) {
            if ((int) $deed->OwnerId === $playerId) {
                $ownedCount++;
            }
        }

        return intdiv($ownedCount, 4);
    }
}
