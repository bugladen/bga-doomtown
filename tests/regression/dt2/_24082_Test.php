<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\dt2\_24082;

/**
 * Miranda Clarke (_24082) — While has a CP → +1 influence; While bounty ≥ 2 → +2 bullets.
 */
class _24082_Test extends TestCase
{
    public function name(): string
    {
        return '_24082 Miranda Clarke';
    }

    private function game(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->globals->set(Game::MOVE_DUDE_CARD_ID, 0);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;

        return $game;
    }

    private function putMiranda(
        FrameworkActionsGame $game,
        int $playerId,
        string $location
    ): _24082 {
        $dude = $game->createCardInLocation('24082', $location, $playerId, $playerId);
        Assert::instanceOf(_24082::class, $dude, 'miranda');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    /** @return list<string> log strings from message notifies */
    private function messageLogs(FrameworkActionsGame $game): array
    {
        $logs = [];
        foreach ($game->notifsOfType('message') as $m) {
            $logs[] = (string) ($m['message'] ?? '');
        }

        return $logs;
    }

    private function putDeed(
        FrameworkActionsGame $game,
        int $ownerId,
        string $side = 'left',
        string $code = '24114'
    ): Deed {
        $location = $side === 'right'
            ? $game->getPlayerStreetRightName($ownerId)
            : $game->getPlayerStreetLeftName($ownerId);
        $deed = $game->createCardInLocation($code, $location, $ownerId, $ownerId);
        Assert::instanceOf(Deed::class, $deed, 'deed');
        $order = (int) $game->cards->countCardsInLocation($location);
        $game->moveCard($deed->Id, $location, max(1, $order), $deed);

        return $deed;
    }

    public function tests(): array
    {
        return [
            'Stats match the card art' => function () {
                $game = $this->game();
                $dude = $this->putMiranda($game, 1, Game::LOCATION_TOWN_SQUARE);
                Assert::same(3, $dude->Cost, 'cost');
                Assert::same(0, $dude->Bullets, 'bullets');
                Assert::same(1, $dude->Influence, 'influence');
                Assert::same(1, $dude->Upkeep, 'upkeep');
                Assert::same(0, $dude->Control, 'printed control');
                Assert::same('Stud', $dude->Shooter, 'stud');
                Assert::same(4, $dude->Rank, 'rank');
            },

            'Baseline modified stats with no CP and no bounty' => function () {
                $game = $this->game();
                $dude = $this->putMiranda($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->refreshDudeAttachmentBonuses($dude);
                Assert::same(0, $dude->ModifiedBullets, 'no bullet bonus');
                Assert::same(1, $dude->ModifiedInfluence, 'printed influence only');
                Assert::same(0, $dude->ModifiedControl, 'no control');
            },

            'BonusControl unlocks +1 influence and logs it' => function () {
                $game = $this->game();
                $dude = $this->putMiranda($game, 1, Game::LOCATION_TOWN_SQUARE);
                $dude->BonusControl = 1;
                $game->refreshDudeAttachmentBonuses($dude);

                Assert::same(1, $dude->ModifiedControl, 'has CP');
                Assert::same(2, $dude->ModifiedInfluence, 'printed 1 + ability 1');
                Assert::same(0, $dude->ModifiedBullets, 'bullets unchanged');
                $logs = $this->messageLogs($game);
                Assert::count(1, $logs, 'one influence log');
                Assert::true(str_contains($logs[0], 'gets +1 influence'), 'gain log');
                Assert::true(isset($game->notifsOfType('message')[0]['args']['card_inject_code']), 'inject');
            },

            'TurnControl unlocks +1 influence then clear drops it and logs both edges' => function () {
                $game = $this->game();
                $dude = $this->putMiranda($game, 1, Game::LOCATION_TOWN_SQUARE);
                $dude->TurnControl = 1;
                $dude->TurnControlLocation = Game::LOCATION_TOWN_SQUARE;
                $game->refreshDudeAttachmentBonuses($dude);
                Assert::same(2, $dude->ModifiedInfluence, 'with TurnControl');

                $game->notify->messages = [];
                $dude->clearTurnControl();
                $game->refreshDudeAttachmentBonuses($dude);
                Assert::same(0, $dude->ModifiedControl, 'no CP');
                Assert::same(1, $dude->ModifiedInfluence, 'influence back to printed');
                $logs = $this->messageLogs($game);
                Assert::count(1, $logs, 'loss log');
                Assert::true(str_contains($logs[0], 'no longer gets +1 influence'), 'loss text');
            },

            'One bounty does not grant bullet bonus' => function () {
                $game = $this->game();
                $dude = $this->putMiranda($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->addBountyToDude($dude, 1);
                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same(1, $fresh->Bounty, 'wanted');
                Assert::same(0, $fresh->ModifiedBullets, 'threshold is 2');
            },

            'Two bounty grants +2 bullets via addBountyToDude and logs it' => function () {
                $game = $this->game();
                $dude = $this->putMiranda($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->addBountyToDude($dude, 1);
                Assert::same([], $this->messageLogs($game), 'no bullet log at bounty 1');
                $game->addBountyToDude($dude, 1);
                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same(2, $fresh->Bounty, 'bounty stacked');
                Assert::same(2, $fresh->ModifiedBullets, 'printed 0 + 2');
                $logs = $this->messageLogs($game);
                Assert::count(1, $logs, 'one bullet log');
                Assert::true(str_contains($logs[0], 'gets +2 bullets'), 'gain log');
            },

            'Single add of 2 bounty grants bullets without needing Wanted re-fire' => function () {
                $game = $this->game();
                $dude = $this->putMiranda($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->addBountyToDude($dude, 2);
                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same(2, $fresh->ModifiedBullets, 'threshold met in one call');
                Assert::true(
                    str_contains($this->messageLogs($game)[0] ?? '', 'gets +2 bullets'),
                    'logged'
                );
            },

            'Clearing bounty drops the bullet bonus and logs the loss' => function () {
                $game = $this->game();
                $dude = $this->putMiranda($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->addBountyToDude($dude, 2);
                Assert::same(2, $game->getCardObjectFromDb($dude->Id)->ModifiedBullets, 'pre');

                $game->notify->messages = [];
                // Mirror debug_SetBounty(..., 0) persist path (FrameworkActionsGame has no DebugTrait).
                $dude = $game->getCardObjectFromDb($dude->Id);
                $dude->Bounty = 0;
                $game->refreshDudeAttachmentBonuses($dude);
                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same(0, $fresh->Bounty, 'cleared');
                Assert::same(0, $fresh->ModifiedBullets, 'bonus gone');
                $logs = $this->messageLogs($game);
                Assert::count(1, $logs, 'loss log');
                Assert::true(str_contains($logs[0], 'no longer gets +2 bullets'), 'loss text');
            },

            'Both bonuses stack and each logs once' => function () {
                $game = $this->game();
                $dude = $this->putMiranda($game, 1, Game::LOCATION_TOWN_SQUARE);
                $dude->BonusControl = 1;
                $game->addBountyToDude($dude, 2);
                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same(2, $fresh->ModifiedInfluence, 'CP influence');
                Assert::same(2, $fresh->ModifiedBullets, 'bounty bullets');
                $logs = $this->messageLogs($game);
                Assert::count(2, $logs, 'inf + bullets');
                Assert::true(str_contains($logs[0], 'gets +1 influence'), 'inf first');
                Assert::true(str_contains($logs[1], 'gets +2 bullets'), 'bullets second');
            },

            'Attachment rebuild preserves ability bonuses without re-logging' => function () {
                $game = $this->game();
                $dude = $this->putMiranda($game, 1, Game::LOCATION_TOWN_SQUARE);
                $dude->BonusControl = 1;
                $game->addBountyToDude($dude, 2);
                $game->notify->messages = [];

                $goods = $game->createCardInLocation(
                    '24151',
                    $game->getDudeAttachmentLocationName($dude->Id),
                    1,
                    1
                );
                Assert::instanceOf(Goods::class, $goods, 'goods');
                $game->refreshDudeAttachmentBonuses($game->getCardObjectFromDb($dude->Id));

                $fresh = $game->getCardObjectFromDb($dude->Id);
                // Shotgun (_24151) is +1 bullets; ability +2; printed 0 → 3
                Assert::same(3, $fresh->ModifiedBullets, 'goods + ability bullets');
                Assert::same(2, $fresh->ModifiedInfluence, 'ability influence survives attach');
                Assert::same(1, $fresh->ModifiedControl, 'BonusControl survives');
                Assert::same([], $this->messageLogs($game), 'no edge — no log spam');
            },

            'Leaving a TurnControl deed drops influence via moveCard and logs it' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 2);
                $deedLoc = $game->getDeedLocationName($deed->Id);
                $dude = $this->putMiranda($game, 1, $deedLoc);
                $dude->TurnControl = 1;
                $dude->TurnControlLocation = $deedLoc;
                $game->refreshDudeAttachmentBonuses($dude);
                Assert::same(2, $dude->ModifiedInfluence, 'with CP');

                $game->notify->messages = [];
                $game->moveCard($dude->Id, Game::LOCATION_TOWN_SQUARE, 0, $dude);
                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same(0, $fresh->TurnControl, 'CP gone');
                Assert::same(1, $fresh->ModifiedInfluence, 'influence dropped');

                $cp = $game->notifsOfType('dudeControlChanged');
                Assert::true($cp !== [], 'loss notify');
                Assert::true(isset($cp[0]['args']['influence']), 'influence in notify');
                Assert::same(1, (int) $cp[0]['args']['influence'], 'panel influence');
                $logs = $this->messageLogs($game);
                Assert::count(1, $logs, 'ability loss log');
                Assert::true(str_contains($logs[0], 'no longer gets +1 influence'), 'logged');
            },

            'Nightfall TurnControl end drops Miranda influence' => function () {
                $game = $this->game();
                $dude = $this->putMiranda($game, 1, Game::LOCATION_TOWN_SQUARE);
                $dude->TurnControl = 1;
                $dude->TurnControlLocation = '';
                $game->refreshDudeAttachmentBonuses($dude);
                Assert::same(2, $dude->ModifiedInfluence, 'with CP');

                $game->endTurnControlForPlayer(1);
                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same(0, $fresh->TurnControl, 'cleared');
                Assert::same(1, $fresh->ModifiedInfluence, 'influence dropped');
            },

            'Player influence total includes Miranda CP bonus' => function () {
                $game = $this->game();
                $miranda = $this->putMiranda($game, 1, Game::LOCATION_TOWN_SQUARE);
                Assert::same(1, $game->getTotalInfluenceForPlayer(1), 'baseline');

                $miranda->BonusControl = 1;
                $game->refreshDudeAttachmentBonuses($miranda);
                Assert::same(2, $game->getTotalInfluenceForPlayer(1), 'panel influence');
                Assert::same(1, $game->getTotalControlForPlayer(1), 'panel control');
            },

            'Other dude with bounty does not affect Miranda' => function () {
                $game = $this->game();
                $miranda = $this->putMiranda($game, 1, Game::LOCATION_TOWN_SQUARE);
                $other = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 1, 1);
                $game->world->addCardToWorld($other);
                $game->addBountyToDude($other, 2);

                $fresh = $game->getCardObjectFromDb($miranda->Id);
                Assert::same(0, $fresh->ModifiedBullets, 'Miranda unaffected');
            },

            'getPropertyArray exposes modified stats' => function () {
                $game = $this->game();
                $dude = $this->putMiranda($game, 1, Game::LOCATION_TOWN_SQUARE);
                $dude->BonusControl = 1;
                $game->addBountyToDude($dude, 2);
                $props = $game->getCardObjectFromDb($dude->Id)->getPropertyArray($game);
                Assert::same(2, (int) $props['modifiedInfluence'], 'mod inf');
                Assert::same(2, (int) $props['modifiedBullets'], 'mod bullets');
                Assert::same(1, (int) $props['modifiedControl'], 'mod control');
                Assert::same(2, (int) $props['bounty'], 'bounty');
            },
        ];
    }
}
