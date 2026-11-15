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
 * StatesTrait.php
 *
 * Game-state enter handlers (st* from states.inc.php).
 *
 */
declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\GameFramework\SystemException;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\cards\Outfit;

trait StatesTrait
{
    /**
     * Make every player active so each can pick a starter deck.
     */
    public function stDeckPicker(): void
    {
        $this->gamestate->setAllPlayersMultiactive();
    }

    /**
     * BUILD_TABLE — create outfits, draw decks, and starting ghost rock.
     */
    public function stBuildDecks(): void
    {
        $this->buildDecks();
        $this->gamestate->nextState('');
    }

    /**
     * SETUP_TABLE — re-check every deck_source, grant starting Ghost Rock from
     * outfit Wealth, then queue EventTableSetup for cards with "during setup" text.
     */
    public function stSetupTable(): void
    {
        $players = $this->loadPlayersBasicInfos();
        foreach ($players as $playerId => $player) {
            $playerId = (int) $playerId;
            $row = $this->getObjectFromDB(
                "SELECT deck_source, outfit_card_id FROM player WHERE player_id = {$playerId}"
            );
            $deck = json_decode($row['deck_source'] ?? '');
            $errors = [];
            if (!DeckValidator::validate($this, $deck, $errors)) {
                $detail = implode(' ', $errors);
                throw new UserException(sprintf(
                    clienttranslate('A deck failed validation during setup: %s'),
                    $detail
                ));
            }

            $outfitCardId = (int) ($row['outfit_card_id'] ?? 0);
            if ($outfitCardId <= 0) {
                throw new SystemException("Player {$playerId} has no outfit_card_id during setup");
            }
            $outfit = $this->getCardObjectFromDb($outfitCardId);
            if (!$outfit instanceof Outfit) {
                throw new SystemException("Player {$playerId} outfit_card_id is not an Outfit");
            }

            $ghostRock = $outfit->Wealth;
            $this->DbQuery(
                "UPDATE player SET player_ghost_rock = {$ghostRock}, " .
                "player_available_ghost_rock = {$ghostRock} WHERE player_id = {$playerId}"
            );
            $this->notifyAllPlayers(
                'ghostRock',
                clienttranslate('${player_name} starts with ${ghost_rock} Ghost Rock'),
                [
                    'player_id' => $playerId,
                    'player_name' => $player['player_name'],
                    'ghost_rock' => $ghostRock,
                    'available_ghost_rock' => $ghostRock,
                ]
            );
        }

        $event = EventFactory::createTableSetupEvent();
        $this->world->queueEvent($event);
        $this->gamestate->nextState('');
    }

    /**
     * Event-resolution hub (setup, and later Gamblin'/Noon/shootout drains).
     */
    public function stRunEvents(): void
    {
        $this->world->runEvents();
    }

    /**
     * TOSS_COIN — pick a random Dealer for the opening turn (DT2e setup step 2).
     * Only matters through the first Gamblin' phase; lowball chooses Dealer thereafter.
     */
    public function stTossCoin(): void
    {
        $players = $this->loadPlayersBasicInfos();
        $playerIds = array_map('intval', array_keys($players));
        if ($playerIds === []) {
            throw new SystemException('stTossCoin: no players at the table');
        }

        $dealerId = $playerIds[bga_rand(0, count($playerIds) - 1)];
        $this->globals->set(Game::DEALER, $dealerId);
        $this->gamestate->changeActivePlayer($dealerId);

        $this->notifyAllPlayers(
            'dealer',
            clienttranslate('${player_name} wins the coin toss and is the ${role}'),
            [
                'i18n' => ['role'],
                'player_id' => $dealerId,
                'player_name' => $players[$dealerId]['player_name'],
                'role' => clienttranslate('Dealer'),
            ]
        );

        $this->gamestate->nextState('');
    }
}
