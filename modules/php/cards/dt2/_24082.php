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

/**
 * Miranda Clarke — continuous While traits on control / bounty.
 *
 * WHY no handleEvent: predicates are durable fields already mutated through
 * refreshDudeAttachmentBonuses (CP grant/clear, goods, setBountyOnDude). Folding
 * ability bonuses into that choke point matches 7s Ise's "do not wipe attachments"
 * constraint without a flag ±N that refresh would clobber. EventDudeBountyChanged /
 * EventCardControlChanged / EventCardInfluenceChanged exist for reacts; Miranda still
 * needs mutate-time refresh for ModifiedBullets / ModifiedInfluence.
 */
class _24082 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24082';
        $this->Title = clienttranslate('Miranda Clarke');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 82;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>While Miranda has a control point, she gets +1 influence.</p>
<p>While Miranda has at least 2 bounty, she gets +2 bullets.</p>');
        $this->Flavor = clienttranslate('"With Slim in charge of the gang, Gomorra\'s an interesting place to be again."');
        $this->Keywords = [];
        $this->Illustrator = 'Inna Vjuzhanina';
        $this->Image = '24082.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 4;
        $this->Value = 'Spades4';
        $this->Cost = 3;
        $this->Bullets = 0;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }

    /**
     * While Miranda has a control point, she gets +1 influence.
     * Reads ModifiedControl after refresh rebuilds printed + Bonus/Turn + goods.
     */
    public function getAbilityInfluenceBonus(Game $game): int
    {
        return $this->ModifiedControl > 0 ? 1 : 0;
    }

    /**
     * While Miranda has at least 2 bounty, she gets +2 bullets.
     */
    public function getAbilityBulletBonus(Game $game): int
    {
        return $this->Bounty >= 2 ? 2 : 0;
    }

    public function notifyAbilityStatBonusChanged(
        Game $game,
        int $oldInfluenceBonus,
        int $newInfluenceBonus,
        int $oldBulletBonus,
        int $newBulletBonus
    ): void {
        if ($newInfluenceBonus !== $oldInfluenceBonus) {
            $game->notifyAllPlayers(
                'message',
                $newInfluenceBonus > $oldInfluenceBonus
                    ? clienttranslate('${card_inject_code} gets +1 influence')
                    : clienttranslate('${card_inject_code} no longer gets +1 influence'),
                [
                    'card_inject_code' => $this->getInjectCode(),
                ]
            );
        }

        if ($newBulletBonus !== $oldBulletBonus) {
            $game->notifyAllPlayers(
                'message',
                $newBulletBonus > $oldBulletBonus
                    ? clienttranslate('${card_inject_code} gets +2 bullets')
                    : clienttranslate('${card_inject_code} no longer gets +2 bullets'),
                [
                    'card_inject_code' => $this->getInjectCode(),
                ]
            );
        }
    }
}
