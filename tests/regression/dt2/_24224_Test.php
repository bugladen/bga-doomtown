<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_cheatinResolution24224;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24224;
use Bga\Games\doomtown\cards\dt2\actions\Action_24224;

final class _24224_Test extends TestCase
{
    public function name(): string
    {
        return 'Coachwhip! (_24224)';
    }

    public function tests(): array
    {
        return [
            'Gamblin legal hand: caster chooses cheatin opponent dude to boot' => function () {
                $game = $this->makeGame();
                $p1 = 1;
                $p2 = 2;

                $coachwhip = $this->seedHandCoachwhip($game, $p1);
                $oppDude = $this->seedDude($game, $p2, "Home-{$p2}", false);

                $game->globals->set(Game::DEALER, $p1);
                $game->globals->set(Game::GAMBLIN_CHEATIN_PLAYERS, json_encode([$p2]));
                $game->clearShootoutCheatinResolutions();
                $game->activePlayerId = $p1;
                $game->currentPlayerId = $p1;

                $actions = $game->getAvailableGamblinCheatinResolutionActionsForPlayer($p1);
                Assert::same(1, count($actions), 'Coachwhip! available in Gamblin Cheatin Resolution');
                $action = $actions[0]['action'];
                Assert::instanceOf(Action_24224::class, $action, 'action class');

                $game->actGamblinCheatinResolutionChosen($action->Id);

                $freshCard = $game->getCardObjectFromDb($coachwhip->Id);
                Assert::same($game->getPlayerDiscardName($p1), $freshCard->Location, 'Coachwhip! discarded on announce');
                Assert::true($game->hasCheatinResolutionBeenUsedAgainst($p2), 'marked used against p2');
                Assert::same($p1, (int) $game->getActivePlayerId(), 'legal hand: caster chooses');
                Assert::same('24224', end($game->gamestate->transitions), 'transitioned to 24224');

                $state = new State_cheatinResolution24224($game);
                $args = $state->getArgs();
                Assert::same('gamblin', $args['mode'], 'gamblin mode');
                Assert::same([$oppDude->Id], $args['dudeIds'], 'valid target dude');

                $state->actSelect24224Dude($oppDude->Id);

                $bootedDude = $game->getCardObjectFromDb($oppDude->Id);
                Assert::true((bool) $bootedDude->Booted, 'target dude booted in Gamblin');
                Assert::same('next_gamblin', end($game->gamestate->transitions), 'returns to Gamblin Cheatin Resolution');
            },

            'Gamblin cheatin hand: cheatin opponent chooses their own dude to boot' => function () {
                $game = $this->makeGame();
                $p1 = 1;
                $p2 = 2;

                $this->seedHandCoachwhip($game, $p1);
                $oppDude = $this->seedDude($game, $p2, "Home-{$p2}", false);

                $game->globals->set(Game::DEALER, $p1);
                $game->globals->set(Game::GAMBLIN_CHEATIN_PLAYERS, json_encode([$p1, $p2]));
                $game->clearShootoutCheatinResolutions();
                $game->activePlayerId = $p1;
                $game->currentPlayerId = $p1;

                $actions = $game->getAvailableGamblinCheatinResolutionActionsForPlayer($p1);
                Assert::same(1, count($actions), '1 action available');

                $game->actGamblinCheatinResolutionChosen($actions[0]['action']->Id);

                // Both cheated => p1's hand is NOT legal => p2 becomes active to choose.
                Assert::same($p2, (int) $game->getActivePlayerId(), 'cheatin hand: cheatin opponent chooses');

                $game->currentPlayerId = $p2;
                $state = new State_cheatinResolution24224($game);
                $state->actSelect24224Dude($oppDude->Id);

                $bootedDude = $game->getCardObjectFromDb($oppDude->Id);
                Assert::true((bool) $bootedDude->Booted, 'opponent dude booted');
                Assert::same('next_gamblin', end($game->gamestate->transitions), 'returns to Gamblin');
            },

            'Shootout legal hand: caster aces cheatin opponent dude and removes from posse' => function () {
                $game = $this->makeGame();
                $p1 = 1;
                $p2 = 2;

                $this->seedHandCoachwhip($game, $p1);
                $p1Dude = $this->seedDude($game, $p1, Game::LOCATION_TOWN_SQUARE, false);
                $p2Dude = $this->seedDude($game, $p2, Game::LOCATION_TOWN_SQUARE, false);

                $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
                $game->globals->set(Game::SHOOTOUT_LOCATION, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, $p1);
                $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, $p2);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$p1Dude->Id]));
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$p2Dude->Id]));
                $game->clearShootoutCheatinResolutions();

                $this->seedLegalDrawHand($game, $p1);
                $this->seedCheatinDrawHand($game, $p2);

                $game->activePlayerId = $p1;
                $game->currentPlayerId = $p1;

                $actions = $game->getAvailableResolutionActionsForPlayer($p1);
                Assert::same(1, count($actions), 'Coachwhip! available in Shootout Resolution');

                $game->actShootoutResolutionChosen($actions[0]['action']->Id);
                Assert::same($p1, (int) $game->getActivePlayerId(), 'legal hand: caster chooses');
                Assert::same('24224', end($game->gamestate->transitions), 'transitioned to 24224');

                $state = new State_cheatinResolution24224($game);
                $args = $state->getArgs();
                Assert::same('shootout', $args['mode'], 'shootout mode');
                Assert::same([$p2Dude->Id], $args['dudeIds'], 'valid target dude');

                $state->actSelect24224Dude($p2Dude->Id);

                $acedDude = $game->getCardObjectFromDb($p2Dude->Id);
                Assert::same($game->getPlayerBootHillName($p2), $acedDude->Location, 'target dude aced to Boot Hill');
                Assert::same('[]', (string) $game->globals->get(Game::SHOOTOUT_MARK_POSSE, '[]'), 'aced dude removed from shootout posse');
                Assert::same('end', end($game->gamestate->transitions), 'empty posse ends the shootout');
            },

            'Shootout Coachwhip with a remaining opposing dude returns to Resolution' => function () {
                $game = $this->makeGame();
                $p1 = 1;
                $p2 = 2;

                $this->seedHandCoachwhip($game, $p1);
                $p1Dude = $this->seedDude($game, $p1, Game::LOCATION_TOWN_SQUARE, false);
                $p2Dude = $this->seedDude($game, $p2, Game::LOCATION_TOWN_SQUARE, false);
                $p2Backup = $this->seedDude($game, $p2, Game::LOCATION_TOWN_SQUARE, false);

                $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
                $game->globals->set(Game::SHOOTOUT_LOCATION, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, $p1);
                $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, $p2);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$p1Dude->Id]));
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$p2Dude->Id, $p2Backup->Id]));
                $game->clearShootoutCheatinResolutions();

                $this->seedLegalDrawHand($game, $p1);
                $this->seedCheatinDrawHand($game, $p2);

                $game->activePlayerId = $p1;
                $game->currentPlayerId = $p1;

                $actions = $game->getAvailableResolutionActionsForPlayer($p1);
                $game->actShootoutResolutionChosen($actions[0]['action']->Id);

                $state = new State_cheatinResolution24224($game);
                $state->actSelect24224Dude($p2Dude->Id);

                Assert::same(
                    [$p2Backup->Id],
                    $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE),
                    'backup remains in the posse'
                );
                Assert::same('next', end($game->gamestate->transitions), 'returns to Shootout Resolution');
            },

            'Availability gates and Gamblin check skips when no one cheated' => function () {
                $game = $this->makeGame();
                $p1 = 1;
                $p2 = 2;

                $this->seedHandCoachwhip($game, $p1);
                $this->seedDude($game, $p2, "Home-{$p2}", false);

                $game->globals->set(Game::GAMBLIN_CHEATIN_PLAYERS, '[]');
                $game->stGamblinCheatinResolutionCheck();
                Assert::same('done', end($game->gamestate->transitions), 'skips window when no one cheated');
                Assert::same([], $game->getAvailableGamblinCheatinResolutionActionsForPlayer($p1), 'no actions when no cheatin');

                $game->globals->set(Game::GAMBLIN_CHEATIN_PLAYERS, json_encode([$p2]));
                $game->markCheatinResolutionUsedAgainst($p2);
                Assert::same([], $game->getAvailableGamblinCheatinResolutionActionsForPlayer($p1), 'one per cheatin player');
            },
        ];
    }

    private function makeGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::SHOOTOUT_LOCATION, '');
        $game->globals->set(Game::GAMBLIN_CHEATIN_PLAYERS, '[]');
        $game->globals->set(Game::CHEATIN_RESOLUTION_CONTEXT, '');
        $game->clearShootoutCheatinResolutions();
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];

        return $game;
    }

    private function seedHandCoachwhip(FrameworkActionsGame $game, int $ownerId): _24224
    {
        $hand = $game->getPlayerHandName($ownerId);
        $card = $game->createCardInLocation('24224', $hand, $ownerId, $ownerId);
        Assert::instanceOf(_24224::class, $card, 'coachwhip');

        return $card;
    }

    private function seedDude(FrameworkActionsGame $game, int $ownerId, string $location, bool $booted): Dude
    {
        $dude = $game->createCardInLocation('24078', $location, $ownerId, $ownerId);
        Assert::instanceOf(Dude::class, $dude, 'dude');
        $dude->Booted = $booted;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function seedLegalDrawHand(FrameworkActionsGame $game, int $playerId): void
    {
        $loc = $game->getPlayerGamblingHandName($playerId);
        $ranks = [2, 3, 4, 5, 7];
        $suits = ['Spades', 'Hearts', 'Diamonds', 'Clubs', 'Spades'];
        foreach ($ranks as $i => $rank) {
            $c = $game->createCardInLocation('24078', $loc, $playerId, $playerId);
            $c->Rank = $rank;
            $c->Suit = $suits[$i];
            $c->Value = $suits[$i] . $rank;
            $game->updateCardObjectInDb($c);
        }
    }

    private function seedCheatinDrawHand(FrameworkActionsGame $game, int $playerId): void
    {
        $loc = $game->getPlayerGamblingHandName($playerId);
        // Duplicate 5 of Spades -> cheatin' hand.
        $ranks = [5, 5, 4, 7, 9];
        $suits = ['Spades', 'Spades', 'Diamonds', 'Clubs', 'Hearts'];
        foreach ($ranks as $i => $rank) {
            $c = $game->createCardInLocation('24078', $loc, $playerId, $playerId);
            $c->Rank = $rank;
            $c->Suit = $suits[$i];
            $c->Value = $suits[$i] . $rank;
            $game->updateCardObjectInDb($c);
        }
    }
}
