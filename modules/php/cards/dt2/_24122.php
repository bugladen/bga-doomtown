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
use Bga\Games\doomtown\cards\Deed;

/**
 * Cattle Market — continuous Ranch CP + location value (Pattern A).
 *
 * WHY no Actin' / handleEvent for the CP While: Ranch enter/leave is a board mutate
 * edge. refreshAllDeedAbilityControl at placeBuiltDeed + deed discard-from-play is the
 * Miranda-style choke (EventCardControlChanged via commit).
 *
 * WHY value via ModifiedValue (not a parallel BonusValue): same durable pattern as
 * bullets/influence. getValueBonusForDudesHere feeds refreshDudeLocationValue on
 * moveCard (AppliedLocationValueBonus swap) so grit/reconnect read ModifiedValue.
 */
class _24122 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24122';
        $this->Title = clienttranslate('Cattle Market');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 122;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>If another Ranch is in play, this deed gets +1 control points.</p>
<p>Dudes at this deed get +3 value.</p>');
        $this->Flavor = clienttranslate('"I\'ll say one thing for Tombstone: at least I felt safe eating steak again." -Xiong "Wendy" Cheng');
        $this->Keywords = [
            clienttranslate('Private'),
            clienttranslate('Ranch'),
        ];
        $this->Illustrator = 'Brent Chumley';
        $this->Image = '24122.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 7;
        $this->Value = 'Diams7';
        $this->Cost = 3;
        $this->Control = 0;
        $this->Production = 2;

        $this->resetCard();
    }

    /**
     * If another Ranch is in play, this deed gets +1 control points.
     * "Another" excludes this instance; two Cattle Markets each see the other.
     */
    public function getAbilityControlBonus(Game $game): int
    {
        return $game->countOtherInPlayDeedsWithKeyword($this, 'Ranch') > 0 ? 1 : 0;
    }

    /** Dudes at this deed get +3 value. */
    public function getValueBonusForDudesHere(): int
    {
        return 3;
    }

    public function notifyAbilityControlBonusChanged(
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
            'deedControlPointsChanged',
            $newBonus > $oldBonus
                ? clienttranslate('${deed_inject_code} gets +1 control (another Ranch is in play)')
                : clienttranslate('${deed_inject_code} no longer gets +1 control (no other Ranch in play)'),
            [
                'player_id' => $controllerId,
                'player_name' => $playerName,
                'deed_id' => $this->Id,
                'deed_inject_code' => $this->getInjectCode(),
                'deed' => $this->getPropertyArray($game),
                'control' => $controllerId > 0
                    ? $game->getTotalControlForPlayer($controllerId)
                    : 0,
            ]
        );
    }
}
