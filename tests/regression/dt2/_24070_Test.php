<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\Spell;
use Bga\Games\doomtown\cards\dt2\_24070;

/**
 * Erik Samson (_24070) — While Mystical goods → +1 influence;
 * While Melee Weapon → stud. Blessed 0.
 */
class _24070_Test extends TestCase
{
    public function name(): string
    {
        return '_24070 Erik Samson';
    }

    public function tests(): array
    {
        return [
            'Stats match the card art' => fn() => $this->testStatsMatchCardArt(),
            'Baseline is printed Draw with no goods' => fn() => $this->testBaselineNoGoods(),
            'Mystical goods grants +1 influence and logs it' => fn() => $this->testMysticalGoodsGrantsInfluence(),
            'Two Mystical goods still grant only +1 influence' => fn() => $this->testTwoMysticalGoodsGrantOnce(),
            'Non-Mystical attire does not unlock the While' => fn() => $this->testNonMysticalAttireDoesNotGrantAbilityInfluence(),
            'Attached Miracle is not Mystical goods' => fn() => $this->testAttachedMiracleDoesNotGrantInfluence(),
            'Melee Weapon makes Erik a stud on board and in shootout' => fn() => $this->testMeleeWeaponMakesStud(),
            'Non-Melee Weapon does not make Erik a stud' => fn() => $this->testNonMeleeWeaponStaysDraw(),
            'Mystical Melee Weapon grants both clauses' => fn() => $this->testMysticalMeleeWeaponGrantsBoth(),
            'Discarding Mystical goods drops influence via EventHub' => fn() => $this->testDiscardMysticalGoodsDropsInfluence(),
            'Discarding Melee Weapon returns Erik to Draw' => fn() => $this->testDiscardMeleeWeaponReturnsToDraw(),
            'Trading Melee Weapon away returns Erik to Draw' => fn() => $this->testTradeMeleeWeaponAway(),
            'Other dude with Mystical goods does not affect Erik' => fn() => $this->testOtherDudeMysticalDoesNotAffectErik(),
            'All-draw round overrides Melee Stud in shootout only' => fn() => $this->testAllDrawRoundOverridesMeleeStud(),
            'Blessed 0 can attach a Miracle' => fn() => $this->testBlessedZeroCanAttachMiracle(),
            'Off-board Erik ignores attached goods predicates' => fn() => $this->testOffBoardReturnsNoBonus(),
        ];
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
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        $game->players[1]['player_stash'] = 10;
        $game->players[2]['player_stash'] = 10;

        return $game;
    }

    private function putErik(FrameworkActionsGame $game, int $playerId, string $location): _24070
    {
        $dude = $game->createCardInLocation('24070', $location, $playerId, $playerId);
        Assert::instanceOf(_24070::class, $dude, 'erik');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function attachGoods(FrameworkActionsGame $game, Dude $host, string $code): Goods
    {
        $goods = $game->createCardInLocation(
            $code,
            $game->getDudeAttachmentLocationName($host->Id),
            (int) $host->ControllerId,
            (int) $host->ControllerId
        );
        Assert::instanceOf(Goods::class, $goods, 'goods ' . $code);
        $game->refreshDudeAttachmentBonuses($host, $goods->Id);
        $game->world->addCardToWorld($goods);

        return $goods;
    }

    /** @return list<string> */
    private function messageLogs(FrameworkActionsGame $game): array
    {
        $logs = [];
        foreach ($game->notifsOfType('message') as $m) {
            $logs[] = (string) ($m['message'] ?? '');
        }

        return $logs;
    }

    private function testStatsMatchCardArt(): void
    {
        $dude = new _24070();
        Assert::same('24070', $dude->Code, 'code');
        Assert::same('Erik Samson', $dude->Title, 'title');
        Assert::same(3, $dude->Cost, 'cost');
        Assert::same(2, $dude->Bullets, 'bullets');
        Assert::same(1, $dude->Influence, 'influence');
        Assert::same(1, $dude->Upkeep, 'upkeep');
        Assert::same('Draw', $dude->Shooter, 'draw');
        Assert::same(6, $dude->Rank, 'rank');
        Assert::same('Spades', $dude->Suit, 'suit');
        Assert::same(0, $dude->getKeywordRating('Blessed'), 'blessed 0');
        Assert::true($dude->hasKeyword('Blessed'), 'blessed keyword');
    }

    private function testBaselineNoGoods(): void
    {
        $game = $this->game();
        $dude = $this->putErik($game, 1, Game::LOCATION_TOWN_SQUARE);
        $game->refreshDudeAttachmentBonuses($dude);

        Assert::same(1, (int) $dude->ModifiedInfluence, 'printed influence');
        Assert::same(2, (int) $dude->ModifiedBullets, 'printed bullets');
        Assert::same('Draw', $game->getDudeAttachmentBulletType($dude), 'printed draw');
        Assert::same('Draw', $dude->getPropertyArray($game)['shooter'], 'board shooter');
        Assert::same('Draw', $game->getEffectiveBulletType($dude), 'shootout type');
    }

    private function testMysticalGoodsGrantsInfluence(): void
    {
        $game = $this->game();
        $dude = $this->putErik($game, 1, Game::LOCATION_TOWN_SQUARE);
        $this->attachGoods($game, $dude, '24178'); // Soul Cage — Mystical, no influence print

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same(2, (int) $fresh->ModifiedInfluence, 'printed 1 + While 1');
        Assert::same('Draw', $fresh->getPropertyArray($game)['shooter'], 'still Draw');
        $logs = $this->messageLogs($game);
        Assert::count(1, $logs, 'one influence log');
        Assert::true(str_contains($logs[0], 'gets +1 influence'), 'gain log');
        Assert::true(isset($game->notifsOfType('message')[0]['args']['card_inject_code']), 'inject');
        Assert::same(2, (int) $fresh->getPropertyArray($game)['modifiedInfluence'], 'hover');
    }

    private function testTwoMysticalGoodsGrantOnce(): void
    {
        $game = $this->game();
        $dude = $this->putErik($game, 1, Game::LOCATION_TOWN_SQUARE);
        $this->attachGoods($game, $dude, '24178');
        $game->notify->messages = [];
        $this->attachGoods($game, $dude, '24145'); // La Quema — Mystical Horse

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same(2, (int) $fresh->ModifiedInfluence, 'still +1 once');
        Assert::same([], $this->messageLogs($game), 'no second gain log');
    }

    private function testNonMysticalAttireDoesNotGrantAbilityInfluence(): void
    {
        $game = $this->game();
        $dude = $this->putErik($game, 1, Game::LOCATION_TOWN_SQUARE);
        $this->attachGoods($game, $dude, '24179'); // Fancy New Hat — Attire +1 influence

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same(2, (int) $fresh->ModifiedInfluence, 'hat +1 only, no While');
        Assert::same([], $this->messageLogs($game), 'no ability log');
    }

    private function testAttachedMiracleDoesNotGrantInfluence(): void
    {
        $game = $this->game();
        $dude = $this->putErik($game, 1, Game::LOCATION_TOWN_SQUARE);
        $spell = $game->createCardInLocation(
            '24195',
            $game->getDudeAttachmentLocationName($dude->Id),
            1,
            1
        );
        Assert::instanceOf(Spell::class, $spell, 'miracle');
        $game->refreshDudeAttachmentBonuses($dude, $spell->Id);

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same(1, (int) $fresh->ModifiedInfluence, 'miracle is not goods');
        Assert::same([], $this->messageLogs($game), 'no ability log');
    }

    private function testMeleeWeaponMakesStud(): void
    {
        $game = $this->game();
        $dude = $this->putErik($game, 1, Game::LOCATION_TOWN_SQUARE);
        $this->attachGoods($game, $dude, '24174'); // Rapier — Melee Weapon, Bonus shooter

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same('Stud', $game->getDudeAttachmentBulletType($fresh), 'board type');
        Assert::same('Stud', $fresh->getPropertyArray($game)['shooter'], 'hover shooter');
        Assert::same('Stud', $game->getEffectiveBulletType($fresh), 'shootout type');
        Assert::same(1, (int) $fresh->ModifiedInfluence, 'rapier is not Mystical');
        Assert::same('Stud', $fresh->ModifiedShooter, 'persisted ModifiedShooter');
    }

    private function testNonMeleeWeaponStaysDraw(): void
    {
        $game = $this->game();
        $dude = $this->putErik($game, 1, Game::LOCATION_TOWN_SQUARE);
        $this->attachGoods($game, $dude, '24151'); // Shotgun — Weapon, not Melee

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same('Draw', $game->getDudeAttachmentBulletType($fresh), 'still Draw');
        Assert::same('Draw', $game->getEffectiveBulletType($fresh), 'shootout Draw');
    }

    private function testMysticalMeleeWeaponGrantsBoth(): void
    {
        $game = $this->game();
        $dude = $this->putErik($game, 1, Game::LOCATION_TOWN_SQUARE);
        $this->attachGoods($game, $dude, '24180'); // Silver-Weaved Staff

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same(2, (int) $fresh->ModifiedInfluence, 'Mystical +1');
        Assert::same('Stud', $game->getEffectiveBulletType($fresh), 'Melee Stud');
    }

    private function testDiscardMysticalGoodsDropsInfluence(): void
    {
        $game = $this->game();
        $dude = $this->putErik($game, 1, Game::LOCATION_TOWN_SQUARE);
        $cage = $this->attachGoods($game, $dude, '24178');
        Assert::same(2, (int) $game->getCardObjectFromDb($dude->Id)->ModifiedInfluence, 'pre');

        $game->notify->messages = [];
        $game->world->queueEvent(EventFactory::createCardDiscardedFromPlayEvent(
            1,
            $cage->Id,
            $cage->Location
        ));
        $game->world->runEvents(true);

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same(1, (int) $fresh->ModifiedInfluence, 'While dropped');
        $logs = $this->messageLogs($game);
        Assert::true(
            (bool) array_filter($logs, static fn(string $l) => str_contains($l, 'no longer gets +1 influence')),
            'loss log'
        );
        $notifs = $game->notifsOfType('cardDiscardedFromPlay');
        Assert::true($notifs !== [], 'discard notif');
        $last = $notifs[count($notifs) - 1];
        Assert::true(isset($last['args']['dude']), 'host dude props');
        Assert::same(1, (int) $last['args']['dude']['modifiedInfluence'], 'client influence');
    }

    private function testDiscardMeleeWeaponReturnsToDraw(): void
    {
        $game = $this->game();
        $dude = $this->putErik($game, 1, Game::LOCATION_TOWN_SQUARE);
        $rapier = $this->attachGoods($game, $dude, '24174');
        Assert::same('Stud', $game->getEffectiveBulletType($game->getCardObjectFromDb($dude->Id)), 'pre stud');

        $game->world->queueEvent(EventFactory::createCardDiscardedFromPlayEvent(
            1,
            $rapier->Id,
            $rapier->Location
        ));
        $game->world->runEvents(true);

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same('Draw', $game->getDudeAttachmentBulletType($fresh), 'back to Draw');
        Assert::same('Draw', $fresh->getPropertyArray($game)['shooter'], 'hover Draw');
        $notifs = $game->notifsOfType('cardDiscardedFromPlay');
        $last = $notifs[count($notifs) - 1];
        Assert::same('Draw', (string) $last['args']['dude']['shooter'], 'client shooter');
    }

    private function testTradeMeleeWeaponAway(): void
    {
        $game = $this->game();
        $erik = $this->putErik($game, 1, Game::LOCATION_TOWN_SQUARE);
        $other = $game->createCardInLocation('24071', Game::LOCATION_TOWN_SQUARE, 1, 1);
        $game->world->addCardToWorld($other);
        $rapier = $this->attachGoods($game, $erik, '24174');
        Assert::same('Stud', $game->getEffectiveBulletType($game->getCardObjectFromDb($erik->Id)), 'pre');

        $game->moveAttachedGoodsToDude($rapier, $other, 1);

        $erikFresh = $game->getCardObjectFromDb($erik->Id);
        $otherFresh = $game->getCardObjectFromDb($other->Id);
        Assert::same('Draw', $game->getDudeAttachmentBulletType($erikFresh), 'Erik Draw');
        Assert::same(
            $otherFresh->Shooter,
            $game->getDudeAttachmentBulletType($otherFresh),
            'other dude keeps printed type'
        );
    }

    private function testOtherDudeMysticalDoesNotAffectErik(): void
    {
        $game = $this->game();
        $erik = $this->putErik($game, 1, Game::LOCATION_TOWN_SQUARE);
        $other = $game->createCardInLocation('24071', Game::LOCATION_TOWN_SQUARE, 1, 1);
        $game->world->addCardToWorld($other);
        $this->attachGoods($game, $other, '24178');
        $game->refreshDudeAttachmentBonuses($erik);

        Assert::same(1, (int) $game->getCardObjectFromDb($erik->Id)->ModifiedInfluence, 'Erik unchanged');
    }

    private function testAllDrawRoundOverridesMeleeStud(): void
    {
        $game = $this->game();
        $dude = $this->putErik($game, 1, Game::LOCATION_TOWN_SQUARE);
        $this->attachGoods($game, $dude, '24174');
        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same('Stud', $fresh->getPropertyArray($game)['shooter'], 'board Stud');

        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$dude->Id]));
        $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 1);
        Assert::same('Draw', $game->getEffectiveBulletType($fresh), 'all-draw round');
        Assert::same('Draw', $fresh->getPropertyArray($game)['shooter'], 'board follows current Draw');
    }

    private function testBlessedZeroCanAttachMiracle(): void
    {
        $game = $this->game();
        $dude = $this->putErik($game, 1, $game->getPlayerHomeName(1));
        $spell = $game->createCardInLocation('24195', $game->getPlayerHandName(1), 1, 1);
        Assert::instanceOf(Spell::class, $spell, 'miracle');
        Assert::true($game->dudeCanAttachSpell($dude, $spell), 'Blessed 0 still attaches');
    }

    private function testOffBoardReturnsNoBonus(): void
    {
        $game = $this->game();
        $dude = $this->putErik($game, 1, $game->getPlayerHandName(1));
        Assert::same(0, $dude->getAbilityInfluenceBonus($game), 'hand influence');
        Assert::same(null, $dude->getAbilityShooterOverride($game), 'hand shooter');
    }
}
