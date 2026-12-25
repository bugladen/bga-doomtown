<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\dt2\_24045;

/**
 * Bobo (_24045) — bullet bonus equal to the highest Huckster skill rating in play.
 * Keyword Abomination is targeting-only (no rules text), so nothing to test for it beyond display.
 */
class _24045_Test extends TestCase
{
    public function name(): string
    {
        return '_24045 Bobo';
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

    /** Bobo placed directly in play (or wherever $location says). */
    private function putBobo(FrameworkActionsGame $game, int $playerId, string $location): _24045
    {
        $dude = $game->createCardInLocation('24045', $location, $playerId, $playerId);
        Assert::instanceOf(_24045::class, $dude, 'bobo');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    /** A Huckster dude placed in play (or wherever $location says). Codes below are real Huckster dudes. */
    private function putHuckster(FrameworkActionsGame $game, string $code, int $playerId, string $location): object
    {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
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

    /** @return list<array> args of the Bobo bullet-bonus message notifies */
    private function bonusNotifArgs(FrameworkActionsGame $game): array
    {
        $args = [];
        foreach ($game->notifsOfType('message') as $m) {
            if (str_contains((string) ($m['message'] ?? ''), 'bullet bonus')) {
                $args[] = $m['args'] ?? [];
            }
        }

        return $args;
    }

    /** @return list<string> only the Bobo bullet-bonus log lines */
    private function bonusLogs(FrameworkActionsGame $game): array
    {
        return array_values(array_filter(
            $this->messageLogs($game),
            static fn(string $m) => str_contains($m, 'bullet bonus') || str_contains($m, 'no longer gets a bullet bonus')
        ));
    }

    public function tests(): array
    {
        return [
            'Stats match the card art' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                Assert::same(1, $bobo->Cost, 'cost');
                Assert::same(1, $bobo->Bullets, 'bullets');
                Assert::same(1, $bobo->Influence, 'influence');
                Assert::same(3, $bobo->Upkeep, 'upkeep');
                Assert::same(0, $bobo->Control, 'printed control');
                Assert::same('Stud', $bobo->Shooter, 'stud');
                Assert::same(6, $bobo->Rank, 'rank');
                Assert::true($bobo->hasKeyword('Abomination'), 'abomination keyword');
            },

            'No Huckster in play → no bullet bonus' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->refreshDudeAttachmentBonuses($bobo);
                Assert::same(0, $game->getHighestSkillRatingInPlay('Huckster'), 'no skill');
                Assert::same(1, $bobo->ModifiedBullets, 'printed bullets only');
                Assert::same([], $this->bonusLogs($game), 'no log');
            },

            'Opponent Huckster 1 in play gives Bobo +1 bullets and logs it' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putHuckster($game, '24086', 2, $game->getPlayerHomeName(2)); // Dave, Huckster 1
                $game->refreshDudeAttachmentBonuses($bobo);

                $fresh = $game->getCardObjectFromDb($bobo->Id);
                Assert::same(2, $fresh->ModifiedBullets, 'printed 1 + bonus 1');
                Assert::same(1, $fresh->AppliedAbilityBulletBonus, 'applied bonus recorded');
                $logs = $this->bonusLogs($game);
                Assert::count(1, $logs, 'one gain log');
                // Template keeps ${bullets}; the value travels in args.
                $args = $this->bonusNotifArgs($game);
                Assert::same(1, (int) $args[0]['bullets'], 'gain value in args');
                Assert::true(isset($args[0]['card_inject_code']), 'inject code');
            },

            'Bonus is the highest rating, not the sum of ratings' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putHuckster($game, '24086', 2, $game->getPlayerHomeName(2)); // Huckster 1
                $this->putHuckster($game, '24051', 1, Game::LOCATION_TOWN_SQUARE); // Huckster 2
                $this->putHuckster($game, '24102', 1, $game->getPlayerHomeName(1)); // Huckster 3
                $game->refreshDudeAttachmentBonuses($bobo);

                Assert::same(3, $game->getHighestSkillRatingInPlay('Huckster'), 'max is 3');
                Assert::same(4, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'printed 1 + max 3 (not 6)');
            },

            'Bare Huckster (rating 0) in play gives no bonus' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putHuckster($game, '24088', 2, $game->getPlayerHomeName(2)); // Huckster 0
                $game->refreshDudeAttachmentBonuses($bobo);

                Assert::same(0, $game->getHighestSkillRatingInPlay('Huckster'), 'zero rating');
                Assert::same(1, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'no bonus');
                Assert::same([], $this->bonusLogs($game), 'no log');
            },

            'Off the board (hand) Bobo gets no bonus even with Huckster in play' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, $game->getPlayerHandName(1));
                $this->putHuckster($game, '24102', 2, $game->getPlayerHomeName(2)); // Huckster 3
                Assert::same(0, $bobo->getAbilityBulletBonus($game), 'not in play → 0');
                $game->refreshDudeAttachmentBonuses($bobo);
                Assert::same(1, $bobo->ModifiedBullets, 'printed only');
            },

            'Huckster dude entering play refreshes Bobo through moveCard' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                $dave = $this->putHuckster($game, '24086', 2, $game->getPlayerHandName(2));
                $game->notify->messages = [];

                $game->moveCard($dave->Id, $game->getPlayerHomeName(2), 0, $dave);

                $fresh = $game->getCardObjectFromDb($bobo->Id);
                Assert::same(2, $fresh->ModifiedBullets, 'bonus applied on Huckster arrival');
                Assert::count(1, $this->bonusLogs($game), 'one gain log');
                $bulletNotifs = $game->notifsOfType('dudeBulletsChanged');
                Assert::count(1, $bulletNotifs, 'badge notify');
                Assert::same($bobo->Id, (int) ($bulletNotifs[0]['args']['card_id'] ?? 0), 'notify targets Bobo');
                Assert::same(2, (int) ($bulletNotifs[0]['args']['dude']['modifiedBullets'] ?? -1), 'notify carries bonus');
                Assert::same(1, (int) ($bulletNotifs[0]['args']['dude']['bullets'] ?? -1), 'printed bullets stay printed');
            },

            'Huckster dude leaving play drops Bobo and logs the loss' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                $dave = $this->putHuckster($game, '24086', 2, $game->getPlayerHomeName(2));
                $game->refreshDudeAttachmentBonuses($bobo);
                Assert::same(2, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'pre');
                $game->notify->messages = [];

                $game->moveCard($dave->Id, $game->getPlayerDiscardName(2), 0, $dave);

                $fresh = $game->getCardObjectFromDb($bobo->Id);
                Assert::same(1, $fresh->ModifiedBullets, 'bonus gone');
                Assert::same(0, $fresh->AppliedAbilityBulletBonus, 'applied cleared');
                $logs = $this->bonusLogs($game);
                Assert::count(1, $logs, 'one loss log');
                Assert::true(str_contains($logs[0], 'no longer gets a bullet bonus'), 'loss text');
            },

            'Bobo discarded through EventDudeDiscarded clears his stored bonus' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putHuckster($game, '24086', 2, $game->getPlayerHomeName(2));
                $game->refreshDudeAttachmentBonuses($bobo);
                Assert::same(2, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'pre');

                // Real discard path: resetCard runs in EventHub, so the stored bonus must not survive.
                $game->world->addCardToWorld($game->getCardObjectFromDb($bobo->Id));
                $game->world->queueEvent(EventFactory::createDudeDiscardedEvent(
                    1,
                    $bobo->Id,
                    Game::LOCATION_TOWN_SQUARE
                ));
                $game->world->runEvents(true);

                $fresh = $game->getCardObjectFromDb($bobo->Id);
                Assert::true(str_starts_with($fresh->Location, 'Discard-'), 'in discard');
                Assert::same(0, $fresh->AppliedAbilityBulletBonus, 'applied cleared');
                Assert::same(1, $fresh->ModifiedBullets, 'printed only off the board');
                Assert::same(0, $fresh->getAbilityBulletBonus($game), 'no bonus off the board');
            },

            'Losing the top Huckster falls back to the next highest' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                $top = $this->putHuckster($game, '24102', 2, $game->getPlayerHomeName(2)); // 3
                $this->putHuckster($game, '24051', 1, Game::LOCATION_TOWN_SQUARE); // 2
                $game->refreshDudeAttachmentBonuses($bobo);
                Assert::same(4, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'pre: 1 + 3');
                $game->notify->messages = [];

                $game->moveCard($top->Id, $game->getPlayerDiscardName(2), 0, $top);

                $fresh = $game->getCardObjectFromDb($bobo->Id);
                Assert::same(3, $fresh->ModifiedBullets, 'now 1 + 2');
                $logs = $this->bonusLogs($game);
                Assert::count(1, $logs, 'one change log');
                $args = $this->bonusNotifArgs($game);
                Assert::same(2, (int) $args[0]['bullets'], 'new value in args');
            },

            'Bobo entering play picks up Huckster already in play' => function () {
                $game = $this->game();
                $this->putHuckster($game, '24086', 2, $game->getPlayerHomeName(2)); // Huckster 1
                $bobo = $this->putBobo($game, 1, $game->getPlayerHandName(1));
                $game->notify->messages = [];

                $game->moveCard($bobo->Id, Game::LOCATION_TOWN_SQUARE, 0, $bobo);

                // Caller's object must be current, not just the DB copy (stale-write guard).
                Assert::same(2, $bobo->ModifiedBullets, 'caller object updated');
                Assert::same(2, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'db updated');
                Assert::count(1, $this->bonusLogs($game), 'gain log');
            },

            'Moving a Huckster between play locations is silent' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                $dave = $this->putHuckster($game, '24086', 2, $game->getPlayerHomeName(2));
                $game->refreshDudeAttachmentBonuses($bobo);
                $game->notify->messages = [];

                $game->moveCard($dave->Id, Game::LOCATION_TOWN_SQUARE, 0, $dave);

                Assert::same(2, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'bonus unchanged');
                Assert::same([], $this->bonusLogs($game), 'no spam for in-play → in-play');
            },

            'Second Huckster at the same rating does not re-log' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putHuckster($game, '24086', 2, $game->getPlayerHomeName(2)); // 1
                $game->refreshDudeAttachmentBonuses($bobo);
                $game->notify->messages = [];

                // Enters via moveCard so the in-play edge actually runs the dirty check.
                $second = $this->putHuckster($game, '24096', 1, $game->getPlayerHandName(1)); // also 1
                $game->moveCard($second->Id, Game::LOCATION_TOWN_SQUARE, 0, $second);

                Assert::same(2, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'still +1');
                Assert::same([], $this->bonusLogs($game), 'no edge, no log');
            },

            'Shotgun attach keeps the Huckster bonus' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putHuckster($game, '24102', 2, $game->getPlayerHomeName(2)); // 3
                $game->refreshDudeAttachmentBonuses($bobo);
                $game->notify->messages = [];

                $goods = $game->createCardInLocation(
                    '24151',
                    $game->getDudeAttachmentLocationName($bobo->Id),
                    1,
                    1
                );
                Assert::instanceOf(Goods::class, $goods, 'goods');
                $game->refreshDudeAttachmentBonuses($game->getCardObjectFromDb($bobo->Id));

                // Shotgun (_24151) +1 bullets; Huckster bonus +3; printed 1 → 5
                Assert::same(5, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'goods + bonus');
                Assert::same([], $this->bonusLogs($game), 'no edge, no log');
            },

            'Bobo getPropertyArray exposes the bonused bullets' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->putHuckster($game, '24086', 2, $game->getPlayerHomeName(2));
                $game->refreshDudeAttachmentBonuses($bobo);

                $props = $game->getCardObjectFromDb($bobo->Id)->getPropertyArray($game);
                Assert::same(2, (int) $props['modifiedBullets'], 'modified bullets');
                Assert::same(1, (int) $props['bullets'], 'printed bullets stay printed');
            },

            'Granting Huckster to a non-Huckster updates Bobo only after the event drains' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                // 24078 is a printed non-Huckster dude (Miranda tests use the same code).
                $plain = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 2, 2);
                $game->world->addCardToWorld($plain);
                $game->refreshDudeAttachmentBonuses($bobo);
                Assert::same(1, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'no Huckster yet');

                $game->grantKeywordToDude($plain, 'Huckster 2', $bobo->Id);
                // WHY still printed: Bobo reacts on drain, not inside the grant helper.
                Assert::same(1, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'not yet drained');

                $game->world->runEvents(true);
                $fresh = $game->getCardObjectFromDb($bobo->Id);
                Assert::same(3, $fresh->ModifiedBullets, 'printed 1 + granted 2');
                $bulletNotifs = $game->notifsOfType('dudeBulletsChanged');
                Assert::count(1, $bulletNotifs, 'grant drains a badge notify');
                Assert::same(3, (int) ($bulletNotifs[0]['args']['dude']['modifiedBullets'] ?? -1), 'hover props carry bonus');
                Assert::true(
                    $game->getCardObjectFromDb($plain->Id)->hasKeyword('Huckster'),
                    'grant stuck'
                );
            },

            'Granting a non-Huckster keyword leaves Bobo unchanged' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                $plain = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 2, 2);
                $game->world->addCardToWorld($plain);
                $game->refreshDudeAttachmentBonuses($bobo);
                $game->notify->messages = [];

                $game->grantKeywordToDude($plain, 'Deputy', $bobo->Id);
                $game->world->runEvents(true);

                Assert::same(1, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'Deputy is not Huckster');
                Assert::same([], $this->bonusLogs($game), 'no bullet log');
            },

            'Raising a granted Huckster rating raises Bobo again' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                $plain = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 1, 1);
                $game->world->addCardToWorld($plain);
                $game->grantKeywordToDude($plain, 'Huckster 1');
                $game->world->runEvents(true);
                Assert::same(2, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'after Huckster 1');

                $game->grantKeywordToDude($game->getCardObjectFromDb($plain->Id), 'Huckster 3');
                $game->world->runEvents(true);
                Assert::same(4, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'higher rating wins');
            },

            'Removing a granted Huckster drops Bobo and logs the loss' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                $plain = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 2, 2);
                $game->world->addCardToWorld($plain);
                $game->grantKeywordToDude($plain, 'Huckster 2');
                $game->world->runEvents(true);
                Assert::same(3, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'pre');
                $game->notify->messages = [];

                $game->removeGrantedKeywordFromDude($game->getCardObjectFromDb($plain->Id), 'Huckster');
                $game->world->runEvents(true);

                $fresh = $game->getCardObjectFromDb($bobo->Id);
                Assert::same(1, $fresh->ModifiedBullets, 'bonus gone');
                Assert::false(
                    $game->getCardObjectFromDb($plain->Id)->hasKeyword('Huckster'),
                    'grant removed'
                );
                $logs = $this->bonusLogs($game);
                Assert::count(1, $logs, 'loss log');
                Assert::true(str_contains($logs[0], 'no longer gets a bullet bonus'), 'loss text');
            },

            'Granting Huckster to a dude in hand does not change Bobo' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, Game::LOCATION_TOWN_SQUARE);
                $plain = $game->createCardInLocation('24078', $game->getPlayerHandName(2), 2, 2);
                $game->refreshDudeAttachmentBonuses($bobo);

                $game->grantKeywordToDude($plain, 'Huckster 3');
                $game->world->runEvents(true);

                Assert::same(1, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'hand is not in play');
            },

            'Bobo in hand ignores a Huckster grant' => function () {
                $game = $this->game();
                $bobo = $this->putBobo($game, 1, $game->getPlayerHandName(1));
                $plain = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 2, 2);
                $game->world->addCardToWorld($plain);

                $game->grantKeywordToDude($plain, 'Huckster 2');
                $game->world->runEvents(true);

                Assert::same(1, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'hand Bobo stays printed');
            },

            'Discard clears a granted Huckster so it cannot survive a reset' => function () {
                $game = $this->game();
                $plain = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 1, 1);
                $game->grantKeywordToDude($plain, 'Huckster 2');
                $plain = $game->getCardObjectFromDb($plain->Id);
                Assert::true($plain->hasKeyword('Huckster'), 'granted');

                $plain->resetCard();
                Assert::false($plain->hasKeyword('Huckster'), 'grant cleared');
                Assert::same([], $plain->GrantedKeywords, 'grant list empty');
            },
        ];
    }
}
