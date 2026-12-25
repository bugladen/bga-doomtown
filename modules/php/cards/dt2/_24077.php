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
use Bga\Games\doomtown\cards\ActionTrait;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_24077;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventCheatinHand;

class _24077 extends Dude implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24077';
        $this->Title = clienttranslate('Bass Reeves');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 77;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>If you are [Law Dogs], reduce the cost to play Bass by 1 for each opposing wanted dude.</p>
<p>If your opponent in Bass\' shootout reveals a cheatin\' hand and yours is legal, raise your hand rank by 1.</p>
<p><b>Noon:</b> If Bass is unbooted, call out or boot a nearby wanted dude. If a call out is accepted by a dude at an adjacent location, boot Bass and move him to that location.</p>');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Deputy'),
            clienttranslate('Blessed 1'),
        ];
        $this->Illustrator = 'David Hammond';
        $this->Image = '24077.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 13;
        $this->Value = 'Spades13';
        $this->Cost = 9;
        $this->Bullets = 4;
        $this->Influence = 3;
        $this->Upkeep = 3;
        $this->Shooter = clienttranslate('Stud');

        $this->Actions = [
            new Action_24077(),
        ];

        $this->resetCard();
    }

    /**
     * Forced: "If your opponent in Bass' shootout reveals a cheatin' hand and yours is legal,
     * raise your hand rank by 1."
     *
     * WHY EventCheatinHand (not a Resolution hook): shootout reveals fire the same shared event
     * as Gamblin' cheatin' reveals, so this card reacts to the reveal itself, not to a later
     * Cheatin' Resolution window.
     * WHY the controller's legal hand only: "yours is legal" refers to Bass's controller's hand.
     * WHY the shootout-opponent check: "your opponent in Bass' shootout" must be the other side
     * of this shootout, not any player who revealed a cheatin' hand.
     */
    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        if (!$event instanceof EventCheatinHand || (int) $this->ControllerId <= 0) {
            return;
        }

        $game = $event->world->game;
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
        if ($hand === null || $hand->isCheatin()) {
            return;
        }

        $game->raiseShootoutHandRank($playerId, 1, $this->Id);
    }

    /**
     * "If you are [Law Dogs], reduce the cost to play Bass by 1 for each opposing wanted dude."
     *
     * WHY the outfit's gang: "you are [Law Dogs]" refers to the player's faction (their outfit),
     * not the gang icon on Bass himself.
     * WHY "opposing" = any dude controlled by an opponent, at any location (.cursor/rules/opposing-keyword.mdc).
     * WHY max(0, …): cost cannot go below 0.
     */
    public function getEffectiveCost(Game $game, int $playerId): int
    {
        $printed = (int) ($this->Cost ?? 0);
        if ($game->getOutfitGangCode($playerId) !== 'lawdogs') {
            return $printed;
        }

        $opposingWanted = 0;
        foreach ($game->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId && (int) $dude->Bounty > 0) {
                $opposingWanted++;
            }
        }

        return max(0, $printed - $opposingWanted);
    }
}
