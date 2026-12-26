<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\dt2\_24119;

/**
 * Killer Bunnies Casino (_24119) — controller may discard one extra card at Nightfall.
 */
class _24119_Test extends TestCase
{
    public function name(): string
    {
        return '_24119 Killer Bunnies Casino';
    }

    private function game(array $players = []): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers($players !== [] ? $players : [
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_NIGHTFALL);
        $game->globals->set(Game::NIGHTFALL_PLAYER, 1);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];

        return $game;
    }

    private function putCasino(
        FrameworkActionsGame $game,
        int $ownerId,
        ?int $controllerId = null,
        string $side = 'left',
        bool $booted = false
    ): _24119 {
        $location = $side === 'right'
            ? $game->getPlayerStreetRightName($ownerId)
            : $game->getPlayerStreetLeftName($ownerId);
        $deed = $game->createCardInLocation('24119', $location, $ownerId, $ownerId);
        Assert::instanceOf(_24119::class, $deed, 'casino');
        $order = (int) $game->cards->countCardsInLocation($location);
        $game->moveCard($deed->Id, $location, max(1, $order), $deed);
        $deed = $game->getCardObjectFromDb($deed->Id);
        Assert::instanceOf(_24119::class, $deed, 'casino after place');
        if ($controllerId !== null && $controllerId !== $ownerId) {
            $deed->ControllerId = $controllerId;
        }
        $deed->Booted = $booted;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    /** @return list<array<string, mixed>> */
    private function nightfallBeginLogs(FrameworkActionsGame $game): array
    {
        $game->world->queueEvent(EventFactory::createNightfallBeginEvent());
        $game->world->runEvents(true);

        return array_values(array_filter(
            $game->notify->messages,
            static fn(array $m) => ($m['type'] ?? '') === 'message'
                && str_contains((string) ($m['message'] ?? ''), 'may discard up to')
        ));
    }

    /** @return list<object> */
    private function putCardsInHand(FrameworkActionsGame $game, int $playerId, int $count): array
    {
        $cards = [];
        for ($i = 0; $i < $count; $i++) {
            $cards[] = $game->createCardInLocation('24070', $game->getPlayerHandName($playerId), $playerId, $playerId);
        }

        return $cards;
    }

    public function tests(): array
    {
        return [
            'Constructor stats match DTDB (Cost 3 / Control 1 / Production 2)' => function () {
                $deed = new _24119();
                Assert::same(3, $deed->Cost, 'cost');
                Assert::same(1, $deed->Control, 'control');
                Assert::same(2, $deed->Production, 'production');
                Assert::same(1, $deed->ModifiedControl, 'modified control');
                Assert::true($deed->hasKeyword('Public'), 'Public');
                Assert::true($deed->hasKeyword('Saloon'), 'Saloon');
                Assert::true($deed->hasKeyword('Casino'), 'Casino');
                Assert::true(str_contains($deed->Text, 'additional card each Nightfall'), 'printed trait');
            },

            'Without the deed, Nightfall allowance stays 1' => function () {
                $game = $this->game();
                Assert::same(1, $game->getNightfallDiscardAllowance(1), 'alice base');
                Assert::same(1, $game->getNightfallDiscardAllowance(2), 'bob base');
            },

            'Controller allowance becomes 2; opponent stays 1' => function () {
                $game = $this->game();
                $this->putCasino($game, 1);
                Assert::same(2, $game->getNightfallDiscardAllowance(1), 'controller +1');
                Assert::same(1, $game->getNightfallDiscardAllowance(2), 'opponent unchanged');
            },

            'Booted casino still grants the extra discard' => function () {
                $game = $this->game();
                $this->putCasino($game, 1, null, 'left', true);
                Assert::same(2, $game->getNightfallDiscardAllowance(1), 'trait while in play');
            },

            'Casino in hand does not grant the extra discard' => function () {
                $game = $this->game();
                $game->createCardInLocation('24119', $game->getPlayerHandName(1), 1, 1);
                Assert::same(1, $game->getNightfallDiscardAllowance(1), 'hand copy');
            },

            'Control flip swaps who may discard the extra card' => function () {
                $game = $this->game();
                $deed = $this->putCasino($game, 1);
                Assert::same(2, $game->getNightfallDiscardAllowance(1), 'alice before flip');
                Assert::same(1, $game->getNightfallDiscardAllowance(2), 'bob before flip');

                $deed->ControllerId = 2;
                $game->updateCardObjectInDb($deed);
                $game->world->addCardToWorld($deed);

                Assert::same(1, $game->getNightfallDiscardAllowance(1), 'alice after flip');
                Assert::same(2, $game->getNightfallDiscardAllowance(2), 'bob after flip');
            },

            'Leaving play drops the extra discard' => function () {
                $game = $this->game();
                $deed = $this->putCasino($game, 1);
                Assert::same(2, $game->getNightfallDiscardAllowance(1), 'in play');

                $game->moveCard($deed->Id, $game->getPlayerDiscardName(1), 1);
                Assert::same(1, $game->getNightfallDiscardAllowance(1), 'left play');
            },

            'One player controlling two casinos from distinct owners stacks to 3' => function () {
                $game = $this->game([
                    1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
                    2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
                    3 => ['player_name' => 'Carol', 'player_color' => '00aa00'],
                ]);
                $this->putCasino($game, 1, 1, 'left');
                $this->putCasino($game, 2, 1, 'left');

                Assert::same(3, $game->getNightfallDiscardAllowance(1), 'alice controls both');
                Assert::same(1, $game->getNightfallDiscardAllowance(2), 'bob controls neither');
                Assert::same(1, $game->getNightfallDiscardAllowance(3), 'carol');
            },

            'argNightfallDiscard exposes the raised allowance' => function () {
                $game = $this->game();
                $this->putCasino($game, 1);
                $this->putCardsInHand($game, 1, 3);

                $args = $game->argNightfallDiscard();
                Assert::same(2, $args['allowance'], 'raised allowance');
                Assert::count(3, $args['_private'][1]['hand'], 'private hand');
            },

            'actNightfallDiscard allows two cards and rejects three' => function () {
                $game = $this->game();
                $this->putCasino($game, 1);
                $cards = $this->putCardsInHand($game, 1, 3);

                Assert::throws(
                    fn() => $game->actNightfallDiscard(
                        $cards[0]->Id . ',' . $cards[1]->Id . ',' . $cards[2]->Id
                    ),
                    'at most',
                    'over raised allowance'
                );

                $game->gamestate->transitions = [];
                $game->actNightfallDiscard($cards[0]->Id . ',' . $cards[1]->Id);
                Assert::same(1, $game->cards->countCardsInLocation($game->getPlayerHandName(1)), 'two discarded');
                Assert::same(['discardEvents'], $game->gamestate->transitions, 'next');
            },

            'Public seat is not Private' => function () {
                $game = $this->game();
                $deed = $this->putCasino($game, 1);
                $seat = $game->getDeedLocationName($deed->Id);
                Assert::false($game->isPrivateLocation($seat), 'public seat');
            },

            'Nightfall begin announces the controller may discard up to two cards' => function () {
                $game = $this->game();
                $deed = $this->putCasino($game, 1);
                $game->notify->messages = [];

                $logs = $this->nightfallBeginLogs($game);

                Assert::count(1, $logs, 'one announce');
                Assert::contains('Alice', (string) $logs[0]['args']['player_name'], 'controller');
                Assert::same(2, (int) $logs[0]['args']['allowance'], 'up to two');
                Assert::same($deed->getInjectCode(), $logs[0]['args']['card_inject_code'], 'inject');
                Assert::contains('may discard up to', (string) $logs[0]['message'], 'log text');
            },

            'Nightfall begin is silent when the casino is only in hand' => function () {
                $game = $this->game();
                $game->createCardInLocation('24119', $game->getPlayerHandName(1), 1, 1);
                $game->notify->messages = [];

                Assert::count(0, $this->nightfallBeginLogs($game), 'hand copy silent');
            },

            'Nightfall begin names the current controller after a flip' => function () {
                $game = $this->game();
                $this->putCasino($game, 1, 2);
                $game->notify->messages = [];

                $logs = $this->nightfallBeginLogs($game);

                Assert::count(1, $logs, 'one announce');
                Assert::same(2, (int) $logs[0]['args']['player_id'], 'bob controls');
                Assert::same('Bob', $logs[0]['args']['player_name'], 'bob name');
                Assert::same(2, (int) $logs[0]['args']['allowance'], 'bob allowance');
            },

            'Booted casino still announces at Nightfall begin' => function () {
                $game = $this->game();
                $this->putCasino($game, 1, null, 'left', true);
                $game->notify->messages = [];

                $logs = $this->nightfallBeginLogs($game);

                Assert::count(1, $logs, 'trait while in play');
                Assert::same(2, (int) $logs[0]['args']['allowance'], 'booted still two');
            },

            'Stacked casinos announce the real allowance' => function () {
                $game = $this->game([
                    1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
                    2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
                    3 => ['player_name' => 'Carol', 'player_color' => '00aa00'],
                ]);
                $this->putCasino($game, 1, 1, 'left');
                $this->putCasino($game, 2, 1, 'left');
                $game->notify->messages = [];

                $logs = $this->nightfallBeginLogs($game);

                Assert::count(2, $logs, 'one line per casino');
                Assert::same(3, (int) $logs[0]['args']['allowance'], 'alice stacked');
                Assert::same(3, (int) $logs[1]['args']['allowance'], 'same total');
                Assert::same(1, (int) $logs[0]['args']['player_id'], 'alice');
            },
        ];
    }
}
