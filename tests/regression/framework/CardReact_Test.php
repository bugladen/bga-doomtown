<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\dt2\_24126;
use Bga\Games\doomtown\cards\dt2\reacts\React_24126;

/**
 * CardReact status-bar breadcrumbs (7s CardReaction / RiskReaction).
 */
class CardReact_Test extends TestCase
{
    public function name(): string
    {
        return 'CardReact';
    }

    private function game(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);

        return $game;
    }

    private function reactOf(_24126 $deed): React_24126
    {
        foreach ($deed->getReacts() as $react) {
            if ($react instanceof React_24126) {
                return $react;
            }
        }
        Assert::true(false, 'React_24126 missing');
        throw new \RuntimeException('unreachable');
    }

    public function tests(): array
    {
        return [
            'in-play React description is Title > React:' => function () {
                $game = $this->game();
                $deed = $game->createCardInLocation(
                    '24126',
                    $game->getPlayerStreetLeftName(1),
                    1,
                    1
                );
                Assert::true($deed instanceof _24126, 'gazette');
                $game->world->addCardToWorld($deed);

                $desc = $this->reactOf($deed)->getReactDescription($game);
                Assert::true(
                    str_starts_with($desc, 'The Gomorra Gazette > React:'),
                    'in-play breadcrumb'
                );
                Assert::false(str_starts_with($desc, 'Play Hand'), 'not play hand');
            },

            'play-hand React description starts with Play Hand > Title' => function () {
                $game = $this->game();
                $deed = $game->createCardInLocation(
                    '24126',
                    $game->getPlayerHandName(1),
                    1,
                    1
                );
                Assert::true($deed instanceof _24126, 'hand gazette');

                $desc = $this->reactOf($deed)->getReactDescription($game);
                Assert::true(
                    str_starts_with($desc, 'Play Hand > The Gomorra Gazette > React:'),
                    'play-hand breadcrumb'
                );
            },

            'GamblingHand is not prefixed Play Hand' => function () {
                $game = $this->game();
                $deed = $game->createCardInLocation(
                    '24126',
                    $game->getPlayerGamblingHandName(1),
                    1,
                    1
                );
                Assert::true($deed instanceof _24126, 'gambling gazette');

                $desc = $this->reactOf($deed)->getReactDescription($game);
                Assert::true(
                    str_starts_with($desc, 'The Gomorra Gazette > React:'),
                    'gambling uses in-play shape'
                );
                Assert::false(str_contains($desc, 'Play Hand'), 'not play hand');
            },
        ];
    }
}
