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
 * FrameworkActionsTrait.php
 *
 * Player-facing act* handlers (auto-wired from the client).
 *
 */
declare(strict_types=1);

namespace Bga\Games\doomtown;

trait FrameworkActionsTrait
{
    /**
     * Player chooses Law Dogs or Outlaws.
     */
    public function actChooseOutfit(string $outfitId): void
    {
        $this->checkAction('actChooseOutfit');

        $playerId = (int) $this->getCurrentPlayerId();

        if (!isset($this->outfits[$outfitId])) {
            throw new \BgaUserException(clienttranslate('Invalid outfit'));
        }

        $existing = $this->getUniqueValueFromDB(
            "SELECT player_outfit FROM player WHERE player_id = {$playerId}"
        );
        if ($existing !== null && $existing !== '') {
            throw new \BgaUserException(clienttranslate('You already chose an outfit'));
        }

        $taken = $this->getTakenOutfits();
        if (isset($taken[$outfitId])) {
            throw new \BgaUserException(clienttranslate('That outfit is already taken'));
        }

        $safeOutfitId = addslashes($outfitId);
        self::DbQuery(
            "UPDATE player SET player_outfit = '{$safeOutfitId}' WHERE player_id = {$playerId}"
        );

        $outfitName = $this->outfits[$outfitId]['name'];

        $this->notifyAllPlayers(
            'outfitChosen',
            clienttranslate('${player_name} chose ${outfit_name}'),
            [
                'player_id' => $playerId,
                'player_name' => $this->getCurrentPlayerName(),
                'outfit_id' => $outfitId,
                'outfit_name' => $outfitName,
                'i18n' => ['outfit_name'],
            ]
        );

        $this->gamestate->setPlayerNonMultiactive($playerId, 'deckPicked');
    }
}
