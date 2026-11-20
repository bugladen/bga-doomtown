<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;

/**
 * Goods attach / unattach adjust Dude ModifiedBullets / Influence / Control.
 */
class GoodsAttachmentBonuses_Test extends TestCase
{
    public function name(): string
    {
        return 'Goods attachment Modified* bonuses';
    }

    private function game(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;

        return $game;
    }

    private function putDude(FrameworkActionsGame $game, string $code = '24070'): Dude
    {
        $dude = $game->createCardInLocation(
            $code,
            $game->getPlayerHomeName(1),
            1,
            1
        );
        Assert::true($dude instanceof Dude, 'dude');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);

        return $dude;
    }

    private function putGoodsOnDude(
        FrameworkActionsGame $game,
        Dude $dude,
        string $code
    ): Goods {
        $goods = $game->createCardInLocation(
            $code,
            $game->getDudeAttachmentLocationName($dude->Id),
            1,
            1
        );
        Assert::true($goods instanceof Goods, 'goods');
        $game->updateCardObjectInDb($goods);

        return $goods;
    }

    public function tests(): array
    {
        return [
            'refreshDudeAttachmentBonuses adds bullet bonus from Bowie Knife' => function () {
                $game = $this->game();
                $dude = $this->putDude($game);
                $printed = $dude->Bullets;
                $this->putGoodsOnDude($game, $dude, '24149');

                $game->refreshDudeAttachmentBonuses($dude);

                Assert::same($printed + 1, $dude->ModifiedBullets, 'bullets +1');
                Assert::same($dude->Influence, $dude->ModifiedInfluence, 'influence untouched');
                Assert::same($dude->Control, $dude->ModifiedControl, 'control untouched');
            },

            'refreshDudeAttachmentBonuses adds influence from Fancy New Hat' => function () {
                $game = $this->game();
                $dude = $this->putDude($game);
                $printed = $dude->Influence;
                $this->putGoodsOnDude($game, $dude, '24179');

                $game->refreshDudeAttachmentBonuses($dude);

                Assert::same($printed + 1, $dude->ModifiedInfluence, 'influence +1');
                Assert::same($dude->Bullets, $dude->ModifiedBullets, 'bullets untouched');
            },

            'refreshDudeAttachmentBonuses adds control when goods prints control' => function () {
                $game = $this->game();
                $dude = $this->putDude($game);
                $goods = $this->putGoodsOnDude($game, $dude, '24143');
                $goods->Control = 2;
                $game->updateCardObjectInDb($goods);
                $printed = $dude->Control;

                $game->refreshDudeAttachmentBonuses($dude);

                Assert::same($printed + 2, $dude->ModifiedControl, 'control +2');
            },

            'refreshDudeAttachmentBonuses stacks multiple goods' => function () {
                $game = $this->game();
                $dude = $this->putDude($game);
                $this->putGoodsOnDude($game, $dude, '24149'); // +1 bullets
                $this->putGoodsOnDude($game, $dude, '24179'); // +1 influence

                $game->refreshDudeAttachmentBonuses($dude);

                Assert::same($dude->Bullets + 1, $dude->ModifiedBullets, 'knife');
                Assert::same($dude->Influence + 1, $dude->ModifiedInfluence, 'hat');
            },

            'refresh after goods leave restores printed Modified*' => function () {
                $game = $this->game();
                $dude = $this->putDude($game);
                $goods = $this->putGoodsOnDude($game, $dude, '24149');
                $game->refreshDudeAttachmentBonuses($dude);
                Assert::same($dude->Bullets + 1, $dude->ModifiedBullets, 'attached');

                $game->moveCard($goods->Id, $game->getPlayerDiscardName(1), 0, $goods);
                $game->refreshDudeAttachmentBonuses($dude);

                Assert::same($dude->Bullets, $dude->ModifiedBullets, 'unattached');
                Assert::same($dude->Influence, $dude->ModifiedInfluence, 'influence restored');
            },

            'moveAttachedGoodsToDude transfers bonuses between Dudes' => function () {
                $game = $this->game();
                $from = $this->putDude($game, '24070');
                $to = $this->putDude($game, '24071');
                $goods = $this->putGoodsOnDude($game, $from, '24149');
                $game->refreshDudeAttachmentBonuses($from);

                $game->moveAttachedGoodsToDude($goods, $to, 1);

                $from = $game->getCardObjectFromDb($from->Id);
                $to = $game->getCardObjectFromDb($to->Id);
                Assert::true($from instanceof Dude && $to instanceof Dude, 'dudes');
                Assert::same($from->Bullets, $from->ModifiedBullets, 'from unattached');
                Assert::same($to->Bullets + 1, $to->ModifiedBullets, 'to attached');
            },

            'null goods stats do not change Modified*' => function () {
                $game = $this->game();
                $dude = $this->putDude($game);
                // Baijiu Jar — no printed bullet/influence/control bonus
                $this->putGoodsOnDude($game, $dude, '24143');

                $game->refreshDudeAttachmentBonuses($dude);

                Assert::same($dude->Bullets, $dude->ModifiedBullets, 'bullets');
                Assert::same($dude->Influence, $dude->ModifiedInfluence, 'influence');
                Assert::same($dude->Control, $dude->ModifiedControl, 'control');
            },
        ];
    }
}
