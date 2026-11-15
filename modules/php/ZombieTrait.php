<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * ZombieTrait.php
 *
 * Auto-play for players who quit mid-table.
 *
 */
declare(strict_types=1);

namespace Bga\Games\doomtown;

trait ZombieTrait
{
    /**
     * Called each time it is the turn of a player who has quit (= "zombie").
     *
     * Important: this runs from the gameserver cron path, not a browser. There is
     * no current player — never use getCurrentPlayerId() / getCurrentPlayerName().
     *
     * @param array{ type: string, name: string } $state
     * @throws \feException if the zombie mode is not supported at this game state
     */
    protected function doZombieTurn(array $state, int $playerId): void
    {
        $stateName = $state['name'];

        if ($state['type'] === 'activeplayer') {
            switch ($stateName) {
                default:
                    throw new \feException("Zombie mode not supported at this game state: \"{$stateName}\".");
            }
        }

        if ($state['type'] === 'multipleactiveplayer') {
            switch ($stateName) {
                case 'deckPicker':
                    // Must assign an outfit — releasing without one can wedge later setup.
                    // Do not call actChooseOutfit (uses getCurrentPlayerId).
                    $available = $this->argDeckPicker()['availableOutfits'];
                    if (!empty($available)) {
                        $outfitId = $available[0]['id'];
                        $safeOutfitId = addslashes($outfitId);
                        self::DbQuery(
                            "UPDATE player SET player_outfit = '{$safeOutfitId}' WHERE player_id = {$playerId}"
                        );
                        $this->notifyAllPlayers(
                            'outfitChosen',
                            clienttranslate('${player_name} chose ${outfit_name}'),
                            [
                                'player_id' => $playerId,
                                'player_name' => $this->getPlayerNameById($playerId),
                                'outfit_id' => $outfitId,
                                'outfit_name' => $this->outfits[$outfitId]['name'],
                                'i18n' => ['outfit_name'],
                            ]
                        );
                    }

                    $this->gamestate->setPlayerNonMultiactive($playerId, 'deckPicked');
                    break;

                default:
                    throw new \feException("Zombie mode not supported at this game state: \"{$stateName}\".");
            }
            return;
        }

        throw new \feException("Zombie mode not supported at this game state: \"{$stateName}\".");
    }
}
