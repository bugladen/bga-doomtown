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
    use StatesTrait;
    use FrameworkActionsTrait;
    use ArgumentsTrait;
    use ZombieTrait;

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
        $this->doZombieTurn($state, $active_player);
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
