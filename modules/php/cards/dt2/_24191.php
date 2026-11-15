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

use Bga\Games\doomtown\cards\Spell;

class _24191 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24191';
        $this->Title = clienttranslate('Onward Christian Soldiers');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 191;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout Miracle 4, Boot:</b> All dudes in your posse get +1 bullets, and cannot have their bullets reduced or changed to a draw by other players\' card effects.');
        $this->Flavor = clienttranslate('"I carry onward - for Abram, for Erik, for everyone." -Deborah West');
        $this->Keywords = [
            clienttranslate('Miracle'),
            clienttranslate('Hymn'),
        ];
        $this->Illustrator = 'Biagio D\'Alessandro';
        $this->Image = '24191.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 2;
        $this->Value = 'Hearts2';
        $this->Cost = 1;

        $this->resetCard();
    }
}
