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

use Bga\Games\doomtown\cards\ActionTrait;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_24123;

class _24123 extends Deed implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24123';
        $this->Title = clienttranslate('Hunter Protections');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 123;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Noon, Boot:</b> Boot your dude without a control point at this location. Raise their bounty by 2. They get 1 permanent control point.');
        $this->Flavor = clienttranslate('"Sloane left town, but they\'re still in business. Bloody suspicious." -Clyde Owens');
        $this->Keywords = [
            clienttranslate('Private'),
        ];
        $this->Illustrator = 'Matthew Sweeney';
        $this->Image = '24123.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 7;
        $this->Value = 'Diams7';
        $this->Cost = 3;
        $this->Control = 1;
        $this->Production = 1;

        $this->Actions = [
            new Action_24123(),
        ];

        $this->resetCard();
    }
}
