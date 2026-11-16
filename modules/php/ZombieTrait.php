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
                    // Must write deck_source before releasing — later setup reads it.
                    // Do not call actPickDeck (uses getCurrentPlayerId).
                    $available = $this->argDeckPicker()['availableDecks'];
                    if (!empty($available)) {
                        $choice = $available[0];
                        $deck = $this->findStarterDeckById($choice['id']);
                        if ($deck !== null) {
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
                                    'player_name' => $this->getPlayerNameById($playerId),
                                    'deck_id' => $deck->id,
                                    'deck_name' => $deck->name,
                                    'gang' => $deck->gang,
                                    'outfit' => $deck->outfit,
                                    'i18n' => ['deck_name'],
                                ]
                            );
                        }
                    }

                    $this->gamestate->setPlayerNonMultiactive($playerId, 'deckPicked');
                    break;

                case 'chooseStartingDudes':
                    // Empty gang is legal ("up to five"); avoids getCurrentPlayerId.
                    $hand = $this->getPlayerHandName($playerId);
                    $deck = $this->getPlayerDeckName($playerId);
                    foreach ($this->cards->getCardsInLocation($hand) as $row) {
                        $card = $this->getCardObjectFromDb((int) $row['id']);
                        $this->moveCard($card->Id, $deck, 0, $card);
                    }
                    $this->setPendingCoreDeed($playerId, 0);
                    $ghostRock = (int) $this->getUniqueValueFromDB(
                        "SELECT player_available_ghost_rock FROM player WHERE player_id = {$playerId}"
                    );
                    $this->notifyAllPlayers(
                        'startingGang',
                        clienttranslate('${player_name} hires a starting gang for ${cost} Ghost Rock'),
                        [
                            'player_id' => $playerId,
                            'player_name' => $this->getPlayerNameById($playerId),
                            'cost' => 0,
                            'ghost_rock' => $ghostRock,
                            'available_ghost_rock' => $ghostRock,
                            'dudes' => [],
                            'pending_deed' => null,
                        ]
                    );
                    $this->gamestate->setPlayerNonMultiactive($playerId, 'startingDudesChosen');
                    break;

                case 'chooseCoreDeedSide':
                    $pending = $this->getPendingCoreDeeds();
                    if (isset($pending[$playerId])) {
                        $deed = $this->getCardObjectFromDb($pending[$playerId]);
                        $location = $this->getPlayerStreetLeftName($playerId);
                        $this->moveCard($deed->Id, $location, $playerId, $deed);
                        $this->setPendingCoreDeed($playerId, 0);
                        $props = $deed->getPropertyArray($this);
                        $props['streetSide'] = 'left';
                        $this->notifyAllPlayers(
                            'playDeed',
                            clienttranslate('${player_name} plays ${deed_name} to the ${side} of their Outfit'),
                            [
                                'i18n' => ['deed_name', 'side'],
                                'player_id' => $playerId,
                                'player_name' => $this->getPlayerNameById($playerId),
                                'deed_name' => $deed->Title,
                                'side' => clienttranslate('left'),
                                'deed' => $props,
                            ]
                        );
                    }
                    $this->gamestate->setPlayerNonMultiactive($playerId, 'coreDeedPlaced');
                    break;

                default:
                    throw new \feException("Zombie mode not supported at this game state: \"{$stateName}\".");
            }
            return;
        }

        throw new \feException("Zombie mode not supported at this game state: \"{$stateName}\".");
    }
}
