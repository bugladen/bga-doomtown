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
 * Game.php
 *
 * This is the main file for your game logic.
 *
 * In this PHP file, you are going to defines the rules of the game.
 */
declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\Games\doomtown\world\World;

require_once(APP_GAMEMODULE_PATH . "module/table/table.game.php");

class Game extends \Table
{
    public const OUTFIT_LAW_DOGS = 'law_dogs';
    public const OUTFIT_OUTLAWS = 'outlaws';

    public World $world;

    /**
     * @var array<string, array{id: string, name: string}>
     */
    public array $outfits = [];

    public function __construct()
    {
        parent::__construct();

        $this->initGameStateLabels([]);
        $this->world = new World($this);
    }

    /**
     * Make every player active so each can pick an outfit.
     */
    public function stDeckPicker(): void
    {
        $this->gamestate->setAllPlayersMultiactive();
    }

    /**
     * @return array{availableOutfits: list<array{id: string, name: string}>, takenOutfits: array<string, int>}
     */
    public function argDeckPicker(): array
    {
        $taken = $this->getTakenOutfits();
        $available = [];

        foreach ($this->outfits as $outfitId => $outfit) {
            if (!isset($taken[$outfitId])) {
                $available[] = [
                    'id' => $outfit['id'],
                    'name' => $outfit['name'],
                ];
            }
        }

        return [
            'availableOutfits' => $available,
            'takenOutfits' => $taken,
        ];
    }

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

    /**
     * Placeholder after outfits are chosen — ends the stub table for now.
     */
    public function stAfterDeckPick(): void
    {
        $this->gamestate->nextState('');
    }

    public function getGameProgression()
    {
        $players = $this->loadPlayersBasicInfos();
        $total = count($players);
        if ($total === 0) {
            return 0;
        }

        $chosen = (int) $this->getUniqueValueFromDB(
            "SELECT COUNT(*) FROM player WHERE player_outfit <> ''"
        );

        return (int) floor(($chosen / $total) * 100);
    }

    public function upgradeTableDb($from_version)
    {
    }

    protected function getAllDatas()
    {
        $result = [];
        $currentPlayerId = (int) $this->getCurrentPlayerId();

        $result['players'] = $this->getCollectionFromDb(
            "SELECT player_id, player_score score, player_outfit outfit FROM player"
        );

        $result['outfits'] = $this->outfits;
        $result['current_player_id'] = $currentPlayerId;

        return $result;
    }

    protected function getGameName()
    {
        return "doomtown";
    }

    protected function setupNewGame($players, $options = [])
    {
        $gameinfos = $this->getGameinfos();
        $default_colors = $gameinfos['player_colors'];

        $query_values = [];
        foreach ($players as $player_id => $player) {
            $query_values[] = vsprintf("('%s', '%s', '%s', '%s', '%s')", [
                $player_id,
                array_shift($default_colors),
                $player["player_canal"],
                addslashes($player["player_name"]),
                addslashes($player["player_avatar"]),
            ]);
        }

        static::DbQuery(
            sprintf(
                "INSERT INTO player (player_id, player_color, player_canal, player_name, player_avatar) VALUES %s",
                implode(",", $query_values)
            )
        );

        $this->reattributeColorsBasedOnPreferences($players, $gameinfos["player_colors"]);
        $this->reloadPlayersBasicInfos();

        $this->activeNextPlayer();
    }

    /**
     * @param array{ type: string, name: string } $state
     */
    protected function zombieTurn(array $state, int $active_player): void
    {
        $stateName = $state["name"];

        if ($state["type"] === "activeplayer") {
            $this->gamestate->nextState("zombiePass");
            return;
        }

        if ($state["type"] === "multipleactiveplayer") {
            if ($stateName === "deckPicker") {
                $available = $this->argDeckPicker()['availableOutfits'];
                if (!empty($available)) {
                    // Zombie picks the first remaining outfit.
                    $outfitId = $available[0]['id'];
                    $safeOutfitId = addslashes($outfitId);
                    self::DbQuery(
                        "UPDATE player SET player_outfit = '{$safeOutfitId}' WHERE player_id = {$active_player}"
                    );
                    $this->notifyAllPlayers(
                        'outfitChosen',
                        clienttranslate('${player_name} chose ${outfit_name}'),
                        [
                            'player_id' => $active_player,
                            'player_name' => $this->getPlayerNameById($active_player),
                            'outfit_id' => $outfitId,
                            'outfit_name' => $this->outfits[$outfitId]['name'],
                            'i18n' => ['outfit_name'],
                        ]
                    );
                }
            }

            $this->gamestate->setPlayerNonMultiactive($active_player, 'deckPicked');
            return;
        }

        throw new \feException("Zombie mode not supported at this game state: \"{$stateName}\".");
    }

    /**
     * @return array<string, int> outfitId => playerId
     */
    private function getTakenOutfits(): array
    {
        $rows = $this->getCollectionFromDb(
            "SELECT player_id, player_outfit FROM player WHERE player_outfit <> ''"
        );

        $taken = [];
        foreach ($rows as $row) {
            $taken[$row['player_outfit']] = (int) $row['player_id'];
        }

        return $taken;
    }
}
