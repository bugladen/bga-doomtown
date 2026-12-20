<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_shootout24145;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24145;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\world\events\EventNightfallRefresh;

class _24145_Test extends TestCase
{
    public function name(): string
    {
        return 'DT2 _24145 La Quema';
    }

    public function tests(): array
    {
        return [
            'metadata & passive +3 value bonus' => fn() => $this->testMetadataAndPassiveValueBonus(),
            'availability gates' => fn() => $this->testAvailabilityGates(),
            'join from outside and boot opposing dude' => fn() => $this->testJoinFromOutsideAndBootOpposingDude(),
            'join from outside without booting opposing dude' => fn() => $this->testJoinFromOutsideWithoutBootingOpposingDude(),
            'already in posse requires valid target & Nightfall refreshes' => fn() => $this->testAlreadyInPosseRequiresValidUnbootedTargetAndNightfallRefreshes(),
            'two copies resolve exact CHOSEN_ACTION' => fn() => $this->testTwoCopiesResolveExactChosenAction(),
        ];
    }

    private function makeGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Leader', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Mark', 'player_color' => '0000aa'],
        ]);
        $game->activePlayerId = 1;
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
        $game->globals->set(Game::SHOOTOUT_LOCATION, Game::LOCATION_TOWN_SQUARE);
        $game->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
        $game->globals->set(Game::CHOSEN_ACTION, '');

        return $game;
    }

    private function addDude(FrameworkActionsGame $game, string $code, int $playerId, string $location): Dude
    {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'created card is a Dude');
        /** @var Dude $dude */
        $dude->ControllerId = $playerId;
        $game->updateCardObjectInDb($dude);

        return $dude;
    }

    private function attachLaQuema(FrameworkActionsGame $game, Dude $host, int $playerId): _24145
    {
        $attachLoc = $game->getDudeAttachmentLocationName($host->Id);
        $horse = $game->createCardInLocation('24145', $attachLoc, $playerId, $host->Id);
        Assert::true($horse instanceof _24145, 'created card is La Quema');
        /** @var _24145 $horse */
        $horse->ControllerId = $playerId;
        $game->updateCardObjectInDb($horse);
        $game->refreshDudeAttachmentBonuses($host, $horse->Id);

        return $horse;
    }

    public function testMetadataAndPassiveValueBonus(): void
    {
        $game = $this->makeGame();
        $host = $this->addDude($game, '24041', 1, Game::LOCATION_TOWN_SQUARE);
        $baseValue = $host->ModifiedValue;
        $baseBullets = $host->ModifiedBullets;

        $horse = $this->attachLaQuema($game, $host, 1);

        Assert::same('24145', $horse->Code, 'Code is 24145');
        Assert::same('La Quema', $horse->Title, 'Title is La Quema');
        Assert::same('Hearts1', $horse->Value, 'Value is Hearts1');
        Assert::same(3, $horse->Cost, 'Cost is 3');
        Assert::same(1, $horse->Bullets, 'Bullets is 1');
        Assert::same('Bonus', $horse->Shooter, 'Shooter is Bonus');
        Assert::same(3, $horse->getHostValueBonus(), 'Host value bonus is 3');
        Assert::true($horse->hasKeyword('Mystical'), 'has Mystical keyword');
        Assert::true($horse->hasKeyword('Horse'), 'has Horse keyword');

        $hostAfter = $game->getCardObjectFromDb($host->Id);
        Assert::same($baseValue + 3, $hostAfter->ModifiedValue, 'La Quema grants +3 Value to host Dude');
        Assert::same($baseBullets + 1, $hostAfter->ModifiedBullets, 'La Quema grants +1 Bullet to host Dude');

        $valueNotifs = $game->notifsOfType('cardValueChanged');
        Assert::count(1, $valueNotifs, 'Equipping La Quema sends cardValueChanged notification');
        Assert::same($host->Id, $valueNotifs[0]['args']['card_id'] ?? null, 'cardValueChanged targets host Dude');
        Assert::same($baseValue, $valueNotifs[0]['args']['previous_value'] ?? null, 'previous_value matches base value');
        Assert::same($baseValue + 3, $valueNotifs[0]['args']['value'] ?? null, 'value includes +3 bonus');
        Assert::same($baseValue + 3, $valueNotifs[0]['args']['card']['modifiedValue'] ?? null, 'card payload carries updated modifiedValue');
        Assert::same($horse->Id, $valueNotifs[0]['args']['source_id'] ?? null, 'source_id credits La Quema');
        Assert::true(
            str_contains((string) ($valueNotifs[0]['message'] ?? ''), 'gets +${delta} value from'),
            'log message credits Goods with "from"'
        );

        // Detach / discard La Quema and refresh: +3 value bonus clears cleanly
        $horse->Location = 'Discard-1';
        $game->moveCard($horse->Id, $horse->Location, 1, $horse);
        $game->refreshDudeAttachmentBonuses($hostAfter, $horse->Id);

        $hostFinal = $game->getCardObjectFromDb($host->Id);
        Assert::same($baseValue, $hostFinal->ModifiedValue, 'Removing La Quema restores host ModifiedValue');
        Assert::same($baseBullets, $hostFinal->ModifiedBullets, 'Removing La Quema restores host ModifiedBullets');

        $valueNotifsAfter = $game->notifsOfType('cardValueChanged');
        Assert::count(2, $valueNotifsAfter, 'Removing La Quema sends second cardValueChanged notification');
        Assert::same($baseValue, $valueNotifsAfter[1]['args']['value'] ?? null, 'second notify restores base value');
        Assert::true(
            str_contains((string) ($valueNotifsAfter[1]['message'] ?? ''), 'no longer gets +${delta} value from'),
            'detach log message reports losing +value from La Quema'
        );
    }

    public function testAvailabilityGates(): void
    {
        $game = $this->makeGame();
        $leader = $this->addDude($game, '24041', 1, Game::LOCATION_TOWN_SQUARE);
        $outside = $this->addDude($game, '24042', 1, 'Home-1');
        $mark = $this->addDude($game, '24043', 2, Game::LOCATION_TOWN_SQUARE);

        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$leader->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$mark->Id]));

        // In hand: never available
        $handLoc = 'Hand-1';
        $inHand = $game->createCardInLocation('24145', $handLoc, 1, 1);
        $inHand->ControllerId = 1;
        $game->updateCardObjectInDb($inHand);
        Assert::false($inHand->getActions()[0]->isAvailableToPlayer(1, $game), 'not available in hand');

        // On dude outside shootout: available even when all opposing dudes are booted
        $horseOutside = $this->attachLaQuema($game, $outside, 1);
        $mark->Booted = true;
        $game->updateCardObjectInDb($mark);
        Assert::true($horseOutside->getActions()[0]->isAvailableToPlayer(1, $game), 'available outside shootout');

        // Booted La Quema: not available
        $horseOutside->Booted = true;
        $game->updateCardObjectInDb($horseOutside);
        Assert::false($horseOutside->getActions()[0]->isAvailableToPlayer(1, $game), 'not available when booted');

        // On dude already in posse: NOT available when all opposing dudes are booted
        $horseInPosse = $this->attachLaQuema($game, $leader, 1);
        Assert::false($horseInPosse->getActions()[0]->isAvailableToPlayer(1, $game), 'not available in posse with no unbooted targets');

        // Unboot opposing dude: now available
        $mark->Booted = false;
        $game->updateCardObjectInDb($mark);
        Assert::true($horseInPosse->getActions()[0]->isAvailableToPlayer(1, $game), 'available in posse with unbooted target');
    }

    public function testJoinFromOutsideAndBootOpposingDude(): void
    {
        $game = $this->makeGame();
        $leader = $this->addDude($game, '24041', 1, Game::LOCATION_TOWN_SQUARE);
        $outside = $this->addDude($game, '24042', 1, 'Home-1');
        $mark = $this->addDude($game, '24043', 2, Game::LOCATION_TOWN_SQUARE);
        $horse = $this->attachLaQuema($game, $outside, 1);

        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$leader->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$mark->Id]));

        $action = $horse->getActions()[0];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);

        $state = new State_shootout24145($game);
        $args = $state->getArgs();
        Assert::false($args['hostAlreadyInPosse'], 'host not yet in posse');
        Assert::true($args['canSkipBoot'], 'can skip boot when joining posse');
        Assert::same([$mark->Id], $args['opposingDudeIds'], 'opposing dude ids');

        $state->actConfirm24145($mark->Id);

        $horseAfter = $game->getCardObjectFromDb($horse->Id);
        $outsideAfter = $game->getCardObjectFromDb($outside->Id);
        $markAfter = $game->getCardObjectFromDb($mark->Id);

        Assert::true($horseAfter->Booted, 'La Quema is booted');
        Assert::same(Game::LOCATION_TOWN_SQUARE, $outsideAfter->Location, 'Host moved to shootout location');
        Assert::true($game->isDudeInPlayerPosse($outside->Id, 1), 'Host joined leader posse');
        Assert::true($markAfter->Booted, 'Opposing dude is booted');
        Assert::true($horseAfter->getActions()[0]->Used, 'Action marked Used');
        Assert::false($horseAfter->getActionsArray($game)[0]['available'], 'Hover shows Used');

        $actionUsedNotifs = array_filter(
            $game->notify->messages,
            fn(array $m): bool => $m['type'] === 'actionUsed' && ($m['args']['used'] ?? false) === true
        );
        Assert::true(count($actionUsedNotifs) >= 1, 'actionUsed notify sent');
    }

    public function testJoinFromOutsideWithoutBootingOpposingDude(): void
    {
        $game = $this->makeGame();
        $leader = $this->addDude($game, '24041', 1, Game::LOCATION_TOWN_SQUARE);
        $outside = $this->addDude($game, '24042', 1, 'Home-1');
        $mark = $this->addDude($game, '24043', 2, Game::LOCATION_TOWN_SQUARE);
        $horse = $this->attachLaQuema($game, $outside, 1);

        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$leader->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$mark->Id]));
        $game->globals->set(Game::CHOSEN_ACTION, $horse->getActions()[0]->Id);

        $state = new State_shootout24145($game);
        $state->actConfirm24145(0);

        Assert::true($game->isDudeInPlayerPosse($outside->Id, 1), 'Host joined posse');
        Assert::false($game->getCardObjectFromDb($mark->Id)->Booted, 'Opposing dude remains unbooted');
        Assert::true($game->getCardObjectFromDb($horse->Id)->getActions()[0]->Used, 'Action marked Used');
    }

    public function testAlreadyInPosseRequiresValidUnbootedTargetAndNightfallRefreshes(): void
    {
        $game = $this->makeGame();
        $leader = $this->addDude($game, '24041', 1, Game::LOCATION_TOWN_SQUARE);
        $mark = $this->addDude($game, '24043', 2, Game::LOCATION_TOWN_SQUARE);
        $bystander = $this->addDude($game, '24042', 2, 'Home-2');
        $horse = $this->attachLaQuema($game, $leader, 1);

        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$leader->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$mark->Id]));
        $game->globals->set(Game::CHOSEN_ACTION, $horse->getActions()[0]->Id);

        $state = new State_shootout24145($game);
        $args = $state->getArgs();
        Assert::true($args['hostAlreadyInPosse'], 'host already in posse');
        Assert::false($args['canSkipBoot'], 'cannot skip boot when already in posse');

        // Skipping boot when already in posse is rejected
        Assert::throws(fn() => $state->actConfirm24145(0), 'opposing Dude', 'skipping boot when already in posse');
        // Dude outside opposing posse is rejected
        Assert::throws(fn() => $state->actConfirm24145($bystander->Id), 'not a valid target', 'dude outside opposing posse');

        // Valid opposing posse target succeeds
        $state->actConfirm24145($mark->Id);
        Assert::true($game->getCardObjectFromDb($mark->Id)->Booted, 'Opposing dude booted');
        Assert::true($game->getCardObjectFromDb($horse->Id)->getActions()[0]->Used, 'Action marked Used');

        // Nightfall refreshes Used
        $game->world->buildWorld();
        $game->world->addCardToWorld($game->getCardObjectFromDb($horse->Id));
        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $refreshed = $game->getCardObjectFromDb($horse->Id);
        Assert::false($refreshed->getActions()[0]->Used, 'Nightfall clears Used');
        Assert::true($refreshed->getActionsArray($game)[0]['available'], 'Hover shows available after Nightfall');
    }

    public function testTwoCopiesResolveExactChosenAction(): void
    {
        $game = $this->makeGame();
        $leader = $this->addDude($game, '24041', 1, Game::LOCATION_TOWN_SQUARE);
        $outside1 = $this->addDude($game, '24042', 1, 'Home-1');
        $outside2 = $this->addDude($game, '24043', 1, 'Home-1');
        $mark = $this->addDude($game, '24043', 2, Game::LOCATION_TOWN_SQUARE);

        $horse1 = $this->attachLaQuema($game, $outside1, 1);
        $horse2 = $this->attachLaQuema($game, $outside2, 1);

        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$leader->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$mark->Id]));

        // Choose second copy explicitly
        $game->globals->set(Game::CHOSEN_ACTION, $horse2->getActions()[0]->Id);
        $state = new State_shootout24145($game);
        $state->actConfirm24145(0);

        Assert::false($game->getCardObjectFromDb($horse1->Id)->Booted, 'First copy untouched');
        Assert::true($game->getCardObjectFromDb($horse2->Id)->Booted, 'Second copy booted');
        Assert::false($game->isDudeInPlayerPosse($outside1->Id, 1), 'First host did not join');
        Assert::true($game->isDudeInPlayerPosse($outside2->Id, 1), 'Second host joined');
    }
}
