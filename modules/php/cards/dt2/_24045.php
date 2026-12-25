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
use Bga\Games\doomtown\world\events\EventDudeKeywordChanged;

/**
 * Bobo — continuous While-style bullet bonus from the board.
 *
 * "Bobo gets a bullet bonus equal to the highest Huckster skill rating in play."
 * Keyword Abomination is targeting-only (no rules text), so it is display only here.
 *
 * The bonus is a pure function of in-play Huckster ratings and Bobo's own location.
 * refreshDudeAttachmentBonuses folds it on every attachment / bounty / CP rebuild.
 * moveCard refreshes it when any Dude enters or leaves play. A mid-play Huckster
 * grant does not move a card, so Bobo listens for EventDudeKeywordChanged.
 */
class _24045 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24045';
        $this->Title = clienttranslate('Bobo');
        $this->Gang = clienttranslate('Fearmongers');
        $this->GangCode = 'fearmongers';
        $this->GangLetter = 'f';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 45;
        $this->Quantity = 2;
        $this->Text = clienttranslate('Bobo gets a bullet bonus equal to the highest Huckster skill rating in play.');
        $this->Flavor = clienttranslate('"May he rot in the hell he surely came from." -Nathan Shane');
        $this->Keywords = [
            clienttranslate('Abomination'),
        ];
        $this->Illustrator = 'Larry Wilson';
        $this->Image = '24045.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 6;
        $this->Value = 'Spades6';
        $this->Cost = 1;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 3;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }

    /**
     * Forced trait: when any Dude's Huckster rating changes, refold Bobo's bullet bonus.
     * WHY here and not in grantKeywordToDude: the printed text is Bobo's, and the event
     * is the shared path other cards can also react to.
     */
    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        if (!($event instanceof EventDudeKeywordChanged) || $event->keyword !== 'Huckster') {
            return;
        }
        if (!$this->isInPlay() || (int) $this->ControllerId <= 0) {
            return;
        }

        $game = $event->world->game;
        // WHY refresh self only: each in-play Bobo hears the same event and updates his own bullets.
        $game->refreshDudeAttachmentBonuses($this, $event->sourceId > 0 ? $event->sourceId : $event->dudeId);
        if (isset($game->world)) {
            $game->world->addCardToWorld($this);
        }
    }

    /**
     * Bobo gets a bullet bonus equal to the highest Huckster rating among all Dudes in play.
     * Off the board (hand, deck, discard, Boot Hill) → 0, so a leave-play refresh drops it.
     */
    public function getAbilityBulletBonus(Game $game): int
    {
        if (!$this->isInPlay()) {
            return 0;
        }

        return $game->getHighestSkillRatingInPlay('Huckster');
    }

    /**
     * Log only on a bonus edge (gain, change, or loss). Shares the Miranda-style hook so
     * refreshDudeAttachmentBonuses decides when to call it.
     */
    public function notifyAbilityStatBonusChanged(
        Game $game,
        int $oldInfluenceBonus,
        int $newInfluenceBonus,
        int $oldBulletBonus,
        int $newBulletBonus
    ): void {
        if ($newBulletBonus === $oldBulletBonus) {
            return;
        }

        if ($newBulletBonus > 0) {
            $game->notifyAllPlayers(
                'message',
                clienttranslate('${card_inject_code} gets a bullet bonus of +${bullets} from the highest Huckster rating in play'),
                [
                    'card_inject_code' => $this->getInjectCode(),
                    'bullets' => $newBulletBonus,
                ]
            );
            return;
        }

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${card_inject_code} no longer gets a bullet bonus from Huckster ratings in play'),
            [
                'card_inject_code' => $this->getInjectCode(),
            ]
        );
    }
}
