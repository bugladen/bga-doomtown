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
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventDudeJoinedPosse;

class _24103 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24103';
        $this->Title = clienttranslate('Jacqueline Isham');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 103;
        $this->Quantity = 2;
        $this->Text = clienttranslate('When Jacqueline joins a mark\'s posse, or a posse opposing a job, she becomes a stud until the end of the shootout.');
        $this->Flavor = clienttranslate('"Sir, I already told you: I\'m not looking for a fight, but I\'m more than ready to defend what\'s ours. Last Warning."');
        $this->Keywords = [];
        $this->Illustrator = 'Hinkle/Silva Art';
        $this->Image = '24103.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 13;
        $this->Value = 'Spades13';
        $this->Cost = 3;
        $this->Bullets = 2;
        $this->Influence = 0;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }

    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        // Forced: When Jacqueline joins a mark's posse, or a posse opposing a job,
        // she becomes a stud until the end of the shootout.
        // WHY side===mark only: both phrases are the defending/opposing side in our
        // event model (shootout mark's posse + job-opposing posse; rulebook "Form the
        // Mark's Posse" is the posse that opposes a job, and any player may form it).
        // Leader-side joins (call-out leader or job leader's posse) stay printed Draw.
        if (!($event instanceof EventDudeJoinedPosse)
            || (int) $event->dudeId !== $this->Id
            || $this->ControllerId <= 0
            || $event->side !== 'mark'
        ) {
            return;
        }

        $game = $event->world->game;
        if ($game->isDudeStudUntilShootoutEnd($this->Id)) {
            return;
        }

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${card_inject_code} becomes a stud until the end of the shootout'),
            [
                'card_inject_code' => $this->getInjectCode(),
            ]
        );

        $game->markDudeStudUntilShootoutEnd($this->Id);

        // WHY: Job posse formation has no Shootout panel, so the panel badge swap can't
        // show she is a stud yet — stamp a hover Condition (cleared when the flag clears).
        $fresh = $game->getCardObjectFromDb($this->Id);
        if ($fresh instanceof Dude) {
            self::placeCondition24103($game, $fresh);
        }
    }

    /**
     * Stamp the Dude for hover until the shootout ends (idempotent).
     */
    public static function placeCondition24103(Game $game, Dude $dude): void
    {
        if ($dude->hasCondition(Game::STUD_UNTIL_END_CONDITION)) {
            return;
        }
        $dude->addCondition(Game::STUD_UNTIL_END_CONDITION);
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);
        $game->notifyAllPlayers('condition24103Started', '', [
            'cardId' => $dude->Id,
            'dude' => $dude->getPropertyArray($game),
        ]);
    }

    /**
     * Clear the Stud Condition (idempotent).
     */
    public static function clearCondition24103(Game $game, Dude $dude): void
    {
        if (!$dude->hasCondition(Game::STUD_UNTIL_END_CONDITION)) {
            return;
        }
        $dude->removeCondition(Game::STUD_UNTIL_END_CONDITION);
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);
        $game->notifyAllPlayers('condition24103Ended', '', [
            'cardId' => $dude->Id,
            'dude' => $dude->getPropertyArray($game),
        ]);
    }

    /**
     * Clear by id if the Dude is still loadable (may have left play mid-shootout).
     */
    public static function clearCondition24103ByDudeId(Game $game, int $dudeId): void
    {
        if ($dudeId <= 0) {
            return;
        }
        try {
            $dude = $game->getCardObjectFromDb($dudeId);
        } catch (\Throwable) {
            return;
        }
        if ($dude instanceof Dude) {
            self::clearCondition24103($game, $dude);
        }
    }
}
