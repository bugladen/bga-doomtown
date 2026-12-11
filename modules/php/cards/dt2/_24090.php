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
use Bga\Games\doomtown\cards\dt2\actions\Action_24090;

class _24090 extends Dude implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24090';
        $this->Title = clienttranslate('Jessica Patchett');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 90;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>If you are [Outlaws], reduce Jessica\'s cost by the number of wanted dudes you control.</p>
<p><b>Noon Job, Boot:</b> Mark the opposing dude with the highest bullets <i>(you choose in case of a tie).</i> If successful, ace the mark.</p>');
        $this->Flavor = clienttranslate('"I\'ve moved on from that life..."');
        $this->Keywords = [];
        $this->Illustrator = 'Gareth Keenan';
        $this->Image = '24090.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 13;
        $this->Value = 'Spades13';
        $this->Cost = 10;
        $this->Bullets = 5;
        $this->Influence = 3;
        $this->Upkeep = 3;
        $this->Shooter = clienttranslate('Stud');

        $this->Actions = [
            new Action_24090(),
        ];

        $this->resetCard();
    }

    /**
     * "If you are [Outlaws], reduce Jessica's cost by the number of wanted dudes you control."
     *
     * WHY the outfit's gang: "you are [Outlaws]" refers to the player's faction (their
     * outfit), not to the gang icon printed on Jessica herself.
     * WHY max(0, …): cost cannot go below 0.
     * WHY in-play dudes only: Jessica is in hand when this is evaluated, so she never
     * counts herself.
     */
    public function getEffectiveCost(Game $game, int $playerId): int
    {
        $printed = (int) ($this->Cost ?? 0);
        if ($game->getOutfitGangCode($playerId) !== 'outlaws') {
            return $printed;
        }

        $wanted = 0;
        foreach ($game->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId === $playerId && (int) $dude->Bounty > 0) {
                $wanted++;
            }
        }

        return max(0, $printed - $wanted);
    }
}
