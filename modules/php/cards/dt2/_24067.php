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
use Bga\Games\doomtown\world\events\EventCheatinHand;

class _24067 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24067';
        $this->Title = clienttranslate('Tommy Harden');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 67;
        $this->Quantity = 2;
        $this->Text = clienttranslate('If your opponent in Tommy\'s shootout reveals a cheatin\' hand, raise your hand rank by 1 this round. If your draw hand is also legal, raise it by 2 instead.');
        $this->Flavor = clienttranslate('"He couldn\'t catch me, but he did catch Hawley\'s plague." -Allie Hensman');
        $this->Keywords = [
            clienttranslate('Deputy'),
        ];
        $this->Illustrator = 'David Hovey';
        $this->Image = '24067.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 3;
        $this->Value = 'Spades3';
        $this->Cost = 5;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }

    /**
     * Forced: "If your opponent in Tommy's shootout reveals a cheatin' hand,
     * raise your hand rank by 1 this round. If your draw hand is also legal,
     * raise it by 2 instead."
     *
     * WHY EventCheatinHand (not a Resolution hook): shootout reveals fire the same
     * shared event as Gamblin' cheatin' reveals. This card's "Tommy's shootout"
     * wording still requires the posse / opponent gates below, so Lowball does not
     * raise a shootout rank.
     * WHY +2 instead of +1 then +2: "instead" replaces the +1; a legal own hand is
     * a single raise of 2.
     * WHY raise even when own hand is cheatin': unlike Bass, the legal-hand clause
     * only upgrades the amount.
     * WHY reveal only: Quickdraw Handgun (_24165) swaps after reveal. A later swap
     * must not grant this raise, and must not take back a raise that already fired
     * because the opponent revealed a cheatin' hand.
     */
    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        if (!$event instanceof EventCheatinHand || (int) $this->ControllerId <= 0) {
            return;
        }

        $game = $event->world->game;
        // WHY: Quickdraw swaps after reveal. Tommy's cheatin' hand moving to the
        // opponent is not a new reveal, and the swapped-in hand is considered legal.
        if ($game->shootoutDrawHandsWereExchanged()) {
            return;
        }

        $playerId = (int) $this->ControllerId;
        if ((int) $event->playerId === $playerId) {
            return;
        }
        if (!$game->isDudeInPlayerPosse($this->Id, $playerId)) {
            return;
        }
        if ($game->getShootoutOpponentId($playerId) !== (int) $event->playerId) {
            return;
        }

        $hand = $game->evaluateGamblingHand($playerId);
        if ($hand === null) {
            return;
        }

        $delta = $hand->isCheatin() ? 1 : 2;
        $game->raiseShootoutHandRank($playerId, $delta, $this->Id);
    }
}
