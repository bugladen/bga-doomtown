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
     * Player picks a starter deck. Canonical card lists come from StarterDecks
     * (client deck_json is ignored for starters).
     */
    public function actPickDeck(string $deck_type, string $deck_id, string $deck_json = ''): void
    {
        $this->checkAction('actPickDeck');

        $playerId = (int) $this->getCurrentPlayerId();

        $existing = $this->getUniqueValueFromDB(
            "SELECT deck_source FROM player WHERE player_id = {$playerId}"
        );
        if ($existing !== null && $existing !== '') {
            throw new \BgaUserException(clienttranslate('You already chose a deck'));
        }

        if ($deck_type !== 'starter') {
            throw new \BgaUserException(clienttranslate('Invalid deck type'));
        }

        $deck = $this->findStarterDeckById($deck_id);
        if ($deck === null) {
            throw new \BgaUserException(clienttranslate('Invalid starter deck'));
        }

        $takenGangs = $this->getTakenGangs();
        if (isset($takenGangs[$deck->gang])) {
            throw new \BgaUserException(clienttranslate('That gang is already taken'));
        }

        $deckJson = addslashes(json_encode($deck));
        $safeOutfit = addslashes((string) $deck->outfit);

        self::DbQuery(
            "UPDATE player SET deck_source = '{$deckJson}', player_outfit = '{$safeOutfit}' WHERE player_id = {$playerId}"
        );

        $this->notifyAllPlayers(
            'deckChosen',
            clienttranslate('${player_name} chose ${deck_name}'),
            [
                'player_id' => $playerId,
                'player_name' => $this->getCurrentPlayerName(),
                'deck_id' => $deck->id,
                'deck_name' => $deck->name,
                'gang' => $deck->gang,
                'outfit' => $deck->outfit,
                'i18n' => ['deck_name'],
            ]
        );

        $this->gamestate->setPlayerNonMultiactive($playerId, 'deckPicked');
    }
}
