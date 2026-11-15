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

use Bga\GameFramework\Components\Deck;
use Bga\Games\doomtown\world\World;

require_once(APP_GAMEMODULE_PATH . "module/table/table.game.php");

class Game extends \Table
{
    use DeckTrait;
    use StatesTrait;
    use FrameworkActionsTrait;
    use ArgumentsTrait;
    use ZombieTrait;

    // Card locations (Deck component + Card->Location)
    final const LOCATION_TOWN_SQUARE = 'Town Square';
    final const LOCATION_HAND = 'hand';

    // Globals
    final const DEALER = 'dealer';

    public World $world;

    /** BGA Deck component over the `card` table. */
    public Deck $cards;

    /**
     * @var array<string, array{id: string, name: string}>
     */
    public array $outfits = [];

    public function __construct()
    {
        parent::__construct();

        $this->initGameStateLabels([]);
        $this->cards = $this->deckFactory->createDeck('card');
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
            "SELECT COUNT(*) FROM player WHERE deck_source IS NOT NULL AND deck_source <> ''"
        );

        return (int) floor(($chosen / $total) * 100);
    }

    public function upgradeTableDb($from_version)
    {
        // AvailableGhostRock on player (starting posse budget / unspent stash).
        if ($from_version <= 2611151521) {
            $this->applyDbUpgradeToAllDB(
                "ALTER TABLE DBPREFIX_player ADD `player_available_ghost_rock` INT NOT NULL DEFAULT 0"
            );
        }
    }

    protected function getAllDatas()
    {
        $result = [];
        $currentPlayerId = (int) $this->getCurrentPlayerId();

        $result['players'] = $this->getCollectionFromDb(
            "SELECT player_id id, player_id, player_score score, player_no no, " .
            "player_color color, player_name name, player_outfit outfit, deck_source, " .
            "outfit_card_id, player_ghost_rock ghost_rock, " .
            "player_available_ghost_rock available_ghost_rock FROM player"
        );

        foreach ($result['players'] as $playerId => $player) {
            $playerId = (int) $playerId;
            $deckId = null;
            $gang = null;
            if (!empty($player['deck_source'])) {
                $deck = json_decode($player['deck_source']);
                if ($deck !== null) {
                    $deckId = $deck->id ?? null;
                    $gang = $deck->gang ?? null;
                }
            }
            $result['players'][$playerId]['deck_id'] = $deckId;
            $result['players'][$playerId]['gang'] = $gang;
            $result['players'][$playerId]['ghost_rock'] = (int) ($player['ghost_rock'] ?? 0);
            $result['players'][$playerId]['available_ghost_rock'] = (int) (
                $player['available_ghost_rock'] ?? 0
            );
            $result['players'][$playerId]['deckCount'] = (int) $this->cards->countCardsInLocation(
                $this->getPlayerDeckName($playerId)
            );
            // Full deck lists are large; clients only need pick metadata until buildDecks.
            unset($result['players'][$playerId]['deck_source']);
        }

        $result['outfits'] = $this->outfits;
        $result['starterDecks'] = array_map(
            static fn($deck) => [
                'id' => $deck->id,
                'name' => $deck->name,
                'gang' => $deck->gang,
                'outfit' => $deck->outfit,
            ],
            $this->getStarterDeckCatalog()
        );
        $result['homeCards'] = $this->getCardPropertiesAtHomes();
        $result['dealer'] = (int) $this->globals->get(self::DEALER, 0);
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
     * @return list<object>
     */
    public function getStarterDeckCatalog(): array
    {
        $catalog = json_decode(StarterDecks::$decksJson);
        if ($catalog === null || !isset($catalog->decks) || !is_array($catalog->decks)) {
            return [];
        }

        return array_values($catalog->decks);
    }

    public function findStarterDeckById(string $deckId): ?object
    {
        foreach ($this->getStarterDeckCatalog() as $deck) {
            if (($deck->id ?? null) === $deckId) {
                return $deck;
            }
        }

        return null;
    }

    /**
     * @return array<string, int> deckId => playerId
     */
    public function getTakenDecks(): array
    {
        $rows = $this->getCollectionFromDb(
            "SELECT player_id, deck_source FROM player WHERE deck_source IS NOT NULL AND deck_source <> ''"
        );

        $taken = [];
        foreach ($rows as $row) {
            $deck = json_decode($row['deck_source']);
            if ($deck !== null && isset($deck->id)) {
                $taken[$deck->id] = (int) $row['player_id'];
            }
        }

        return $taken;
    }

    /**
     * @return array<string, int> gang name => playerId
     */
    public function getTakenGangs(): array
    {
        $rows = $this->getCollectionFromDb(
            "SELECT player_id, deck_source FROM player WHERE deck_source IS NOT NULL AND deck_source <> ''"
        );

        $taken = [];
        foreach ($rows as $row) {
            $deck = json_decode($row['deck_source']);
            if ($deck !== null && isset($deck->gang)) {
                $taken[$deck->gang] = (int) $row['player_id'];
            }
        }

        return $taken;
    }

    /**
     * Cards currently at each player's home (outfit, later starting posse).
     *
     * @return list<array<string, mixed>>
     */
    public function getCardPropertiesAtHomes(): array
    {
        $cards = [];
        $players = $this->loadPlayersBasicInfos();
        foreach (array_keys($players) as $playerId) {
            $location = $this->getPlayerHomeName((int) $playerId);
            foreach ($this->cards->getCardsInLocation($location) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                $cards[] = $card->getPropertyArray($this);
            }
        }

        return $cards;
    }
}
