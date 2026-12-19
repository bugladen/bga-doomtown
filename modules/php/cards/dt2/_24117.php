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
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_24117;

/**
 * Long Strides Ranch — continuous +2 production while controlling 2+ Horses (Pattern A)
 * + Controller Noon, Boot: attach a Horse from hand to your dude at -2 cost (Pattern B).
 */
class _24117 extends Deed implements IHasActions
{
    use ActionTrait;

    /** Mid-flow stash between step 1 (pick Horse from hand) and step 2 (pick your dude). */
    public int $SelectedHorseId = 0;

    /** Mid-flow stash for Gadget Horses: dude the Horse will attach to if invented. */
    public int $TargetDudeId = 0;

    /** Mid-flow stash for Gadget Horses: Mad Scientist booting to make the skill pull. */
    public int $InventorDudeId = 0;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24117';
        $this->Title = clienttranslate('Long Strides Ranch');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 117;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>While you control at least two Horses, this deed gets +2 production.</p>
<p><b>Controller Noon, Boot:</b> Attach a Horse from your hand to your dude, reducing its cost by 2 <i>(a Gadget still needs to be invented.)</i></p>');
        $this->Flavor = clienttranslate('"Keep Diego\'s feed away from my herds. It ain\'t normal." -Jon Longstride');
        $this->Keywords = [
            clienttranslate('Private'),
            clienttranslate('Ranch'),
            clienttranslate('Out of Town'),
        ];
        $this->Illustrator = 'Kamila Szutenberg';
        $this->Image = '24117.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 5;
        $this->Value = 'Diams5';
        $this->Cost = 3;
        $this->Control = 0;
        $this->Production = 1;

        $this->Actions = [
            new Action_24117(),
        ];

        $this->resetCard();
    }

    /**
     * While you control at least two Horses, this deed gets +2 production.
     */
    public function getAbilityProductionBonus(Game $game): int
    {
        $controllerId = (int) $this->ControllerId;
        if ($controllerId <= 0) {
            return 0;
        }

        return $game->countInPlayAttachmentsWithKeywordForPlayer($controllerId, 'Horse') >= 2
            ? 2
            : 0;
    }

    public function notifyAbilityProductionBonusChanged(
        Game $game,
        int $oldBonus,
        int $newBonus
    ): void {
        if ($newBonus === $oldBonus) {
            return;
        }

        $controllerId = (int) $this->ControllerId;
        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$controllerId]['player_name']
            ?? ($controllerId > 0 ? $game->getPlayerNameById($controllerId) : '');

        $game->notifyAllPlayers(
            'deedProductionChanged',
            $newBonus > $oldBonus
                ? clienttranslate('${deed_inject_code} gets +2 production (at least two Horses in play)')
                : clienttranslate('${deed_inject_code} no longer gets +2 production (fewer than two Horses in play)'),
            [
                'player_id' => $controllerId,
                'player_name' => $playerName,
                'deed_id' => $this->Id,
                'deed_inject_code' => $this->getInjectCode(),
                'deed' => $this->getPropertyArray($game),
            ]
        );
    }
}
