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

class _24089 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24089';
        $this->Title = clienttranslate('Larry "Sevens" Swift');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 89;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>React:</b> If Larry is in your posse after both posses are formed, boot his spell and give him 1 bounty to boot an opposing attachment. Unless you are the Dealer, Larry must be unbooted.');
        $this->Flavor = clienttranslate('"Give Sevens my regards,Valeria." -Maria Kingsford');
        $this->Keywords = [
            clienttranslate('Huckster 1'),
        ];
        $this->Illustrator = 'Ron Spencer';
        $this->Image = '24089.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 11;
        $this->Value = 'Spades11';
        $this->Cost = 4;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }
}
