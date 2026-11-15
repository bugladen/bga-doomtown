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

class _24090 extends Dude
{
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
        $this->Text = clienttranslate('<p>If you are <img src="/web/bundles/dtdbbuilder/images/outlaws-20.png" title="Outlaws">, reduce Jessica\'s cost by the number of wanted dudes you control.</p>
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

        $this->resetCard();
    }
}
