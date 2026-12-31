<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\DeckTraitHost;
use Bga\Games\doomtown\Tests\Harness\TestCase;

class Game_Test extends TestCase
{
    public function name(): string
    {
        return 'Game';
    }

    public function tests(): array
    {
        return [
            'getStarterDeckCatalog returns curated decks' => function () {
                $game = new Game();
                $catalog = $game->getStarterDeckCatalog();
                Assert::count(6, $catalog, 'count');
                Assert::same('SDSloaneGang', $catalog[0]->id, 'first');
                Assert::same('SDLawDogs', $catalog[1]->id, 'second');
                Assert::same('SDMorganRegulators', $catalog[2]->id, 'third');
                Assert::same('SD108GraciousGifts', $catalog[3]->id, 'fourth');
                Assert::same('SDSerpentineSyndicate', $catalog[4]->id, 'fifth');
                Assert::same('SDSpiritualSociety', $catalog[5]->id, 'sixth');
            },

            'getRandomAssignableStarterDeckCatalog is unique visible starters' => function () {
                $game = new Game();
                $assignable = $game->getRandomAssignableStarterDeckCatalog();
                $visible = $game->getVisibleStarterDeckCatalog();
                Assert::same(count($visible), count($assignable), 'same size as visible');
                $ids = array_map(static fn($deck) => $deck->id, $assignable);
                Assert::same(count($ids), count(array_unique($ids)), 'unique ids');
                foreach ($assignable as $deck) {
                    Assert::true(empty($deck->hidden), 'not hidden');
                }
            },

            'findStarterDeckById hit and miss' => function () {
                $game = new Game();
                Assert::same('SDLawDogs', $game->findStarterDeckById('SDLawDogs')->id, 'hit');
                Assert::same('SDMorganRegulators', $game->findStarterDeckById('SDMorganRegulators')->id, 'hit entrepreneurs');
                Assert::same('SD108GraciousGifts', $game->findStarterDeckById('SD108GraciousGifts')->id, 'hit anarchists');
                Assert::same('SDSerpentineSyndicate', $game->findStarterDeckById('SDSerpentineSyndicate')->id, 'hit fearmongers');
                Assert::same('SDSpiritualSociety', $game->findStarterDeckById('SDSpiritualSociety')->id, 'hit first peoples');
                Assert::same(null, $game->findStarterDeckById('nope'), 'miss');
            },

            'getGameProgression is percent of players with decks' => function () {
                $game = new Game();
                Assert::same(0, $game->getGameProgression(), 'none');
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                Assert::same(50, $game->getGameProgression(), 'half');
                $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
                Assert::same(100, $game->getGameProgression(), 'all');
            },

            'upgradeTableDb is a no-op while unreleased' => function () {
                $game = new Game();
                $game->upgradeTableDb(2611151521);
                Assert::count(0, $game->dbUpgrades, 'no upgrades while unreleased');
            },

            'getAllDatas shapes client payload' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'Alice']]);
                $host->setPlayerDeckSource(1, $host->findStarterDeckById('SDSloaneGang'));
                $host->buildDecks();
                $host->globals->set(Game::DEALER, 1);
                $host->globals->set(Game::DAY, 0);
                $host->globals->set(Game::PHASE, Game::PHASE_SELECTING_STARTING_GANG);
                $host->globals->set(Game::ANTE, 0);
                $data = $host->getAllDatas();
                Assert::same(1, $data['dealer'], 'dealer');
                Assert::same(0, $data['day'], 'day');
                Assert::same(Game::PHASE_SELECTING_STARTING_GANG, $data['phase'], 'phase');
                Assert::same(0, $data['ante'], 'ante');
                Assert::same([], $data['gamblingHand'], 'empty gambling hand');
                Assert::same(1, $data['current_player_id'], 'current');
                Assert::true(!isset($data['players'][1]['deck_source']), 'deck_source stripped');
                Assert::same('SDSloaneGang', $data['players'][1]['deck_id'], 'deck_id');
                Assert::same('Outlaws', $data['players'][1]['gang'], 'gang');
                Assert::true(isset($data['players'][1]['deckCount']), 'deckCount');
                Assert::true(is_array($data['players'][1]['discard']), 'discard array');
                Assert::same([], $data['players'][1]['discard'], 'discard empty after build');
                Assert::true(is_array($data['players'][1]['bootHill']), 'bootHill array');
                Assert::same([], $data['players'][1]['bootHill'], 'bootHill empty after build');
                Assert::same(0, (int) $data['players'][1]['bank_debt'], 'bank debt default');
                Assert::true(isset($data['players'][1]['stash']), 'stash field');
                Assert::count(2, $data['starterDecks'], 'visible starters only');
                Assert::count(1, $data['homeCards'], 'home cards');
                Assert::true(isset($data['outOfTownCards']), 'outOfTownCards');
                Assert::same([], $data['outOfTownCards'], 'no OoT yet');
            },

            'getCardPropertiesAtHomes returns outfit props' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'A']]);
                $host->setPlayerDeckSource(1, $host->findStarterDeckById('SDSloaneGang'));
                $host->buildDecks();
                $props = $host->getCardPropertiesAtHomes();
                Assert::count(1, $props, 'one home card');
                Assert::same('outfit', $props[0]['type'], 'type');
                Assert::true(isset($props[0]['wealth']), 'wealth');
            },

            'getAllDatas includes discard pile card props' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'Alice']]);
                $host->setPlayerDeckSource(1, $host->findStarterDeckById('SDSloaneGang'));
                $host->buildDecks();
                $discarded = $host->createCardInLocation('24095', $host->getPlayerDiscardName(1), 1, 1);
                $data = $host->getAllDatas();
                Assert::count(1, $data['players'][1]['discard'], 'one discard card');
                Assert::same($discarded->Id, (int) $data['players'][1]['discard'][0]['id'], 'discard id');
            },

            'getAllDatas includes Boot Hill card props' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'Alice']]);
                $host->setPlayerDeckSource(1, $host->findStarterDeckById('SDSloaneGang'));
                $host->buildDecks();
                $aced = $host->createCardInLocation('24095', $host->getPlayerBootHillName(1), 1, 1);
                $data = $host->getAllDatas();
                Assert::count(1, $data['players'][1]['bootHill'], 'one Boot Hill card');
                Assert::same($aced->Id, (int) $data['players'][1]['bootHill'][0]['id'], 'bootHill id');
            },
        ];
    }
}
