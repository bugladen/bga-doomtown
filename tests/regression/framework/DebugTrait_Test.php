<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\DebugTraitHost;
use Bga\Games\doomtown\Tests\Harness\TestCase;

class DebugTrait_Test extends TestCase
{
    public function name(): string
    {
        return 'DebugTrait';
    }

    public function tests(): array
    {
        return [
            'debug_SetStash updates player_stash and notifies' => function () {
                $game = new DebugTraitHost();
                $game->players[1]['player_stash'] = 3;

                $game->debug_SetStash(17, 1);

                Assert::same(17, (int) $game->players[1]['player_stash'], 'stash written');
                $notifs = $game->notifsOfType('stash');
                Assert::count(1, $notifs, 'one stash notif');
                Assert::same(1, (int) $notifs[0]['args']['player_id'], 'player_id');
                Assert::same(17, (int) $notifs[0]['args']['stash'], 'stash arg');
                Assert::same('Player One', $notifs[0]['args']['player_name'], 'player_name');
            },

            'debug_SetStash can zero a stash' => function () {
                $game = new DebugTraitHost();
                $game->players[2]['player_stash'] = 12;

                $game->debug_SetStash(0, 2);

                Assert::same(0, (int) $game->players[2]['player_stash'], 'zeroed');
                $notifs = $game->notifsOfType('stash');
                Assert::count(1, $notifs, 'notif');
                Assert::same(2, (int) $notifs[0]['args']['player_id'], 'player 2');
                Assert::same(0, (int) $notifs[0]['args']['stash'], 'zero arg');
            },
        ];
    }
}
