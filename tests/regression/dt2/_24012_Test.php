<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24012;
use Bga\Games\doomtown\cards\dt2\actions\Action_24012;

/**
 * The Sloane Gang (_24012) Noon Boot + Nightfall reward.
 */
class _24012_Test extends TestCase
{
    public function name(): string
    {
        return '_24012 The Sloane Gang';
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
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;

        return $game;
    }

    private function putOutfit(FrameworkActionsGame $game, int $playerId): _24012
    {
        $home = $game->getPlayerHomeName($playerId);
        $outfit = $game->createCardInLocation('24012', $home, $playerId, $playerId);
        Assert::instanceOf(_24012::class, $outfit, 'outfit');
        $outfit->Booted = false;
        $outfit->PendingDudeId = 0;
        $game->updateCardObjectInDb($outfit);
        $game->world->addCardToWorld($outfit);

        return $outfit;
    }

    private function putDude(
        FrameworkActionsGame $game,
        int $playerId,
        string $location,
        string $code = '24070'
    ): Dude {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude');
        $dude->Booted = false;
        $dude->Control = 0;
        $dude->BonusControl = 0;
        $dude->ModifiedControl = 0;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function actionOf(_24012 $outfit): Action_24012
    {
        foreach ($outfit->getActions() as $action) {
            if ($action instanceof Action_24012) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24012 missing');
        throw new \RuntimeException('unreachable');
    }

    public function tests(): array
    {
        return [
            'Action unavailable when outfit booted' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $outfit->Booted = true;
                $game->updateCardObjectInDb($outfit);

                Assert::false(
                    $this->actionOf($game->getCardObjectFromDb($outfit->Id))->isAvailableToPlayer(1, $game),
                    'booted outfit'
                );
                Assert::same([], $game->getAvailableNoonActionsForPlayer(1), 'no actin');
            },

            'Action unavailable without unbooted Town Square dude' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $dude = $this->putDude($game, 1, $game->getPlayerHomeName(1));

                Assert::false(
                    $this->actionOf($outfit)->isAvailableToPlayer(1, $game),
                    'dude at home'
                );

                $dude->Location = Game::LOCATION_TOWN_SQUARE;
                $dude->Booted = true;
                $game->moveCard($dude->Id, Game::LOCATION_TOWN_SQUARE, 0, $dude);
                $game->updateCardObjectInDb($dude);

                Assert::false(
                    $this->actionOf($game->getCardObjectFromDb($outfit->Id))->isAvailableToPlayer(1, $game),
                    'booted in TS'
                );
            },

            'actActin enters actin choose-action list when legal' => function () {
                $game = $this->game();
                $this->putOutfit($game, 1);
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);

                $game->actActin();

                Assert::same(['actin'], $game->gamestate->transitions, 'transition');
            },

            'argHighNoonActinChooseAction lists Sloane Action' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);

                $args = $game->argHighNoonActinChooseAction();
                $actions = $args['_private']['active']['actions'] ?? null;
                Assert::true(is_array($actions), 'private actions');
                Assert::same(1, count($actions), 'one action');
                Assert::same($outfit->Id, (int) $actions[0]['sourceId'], 'source');
                Assert::true($actions[0]['available'] === true, 'available');
            },

            'HIGH_NOON_ACTIN_CHOOSE_ACTION does not collide with SUNDOWN_BEGIN' => function () {
                Assert::true(
                    States::HIGH_NOON_ACTIN_CHOOSE_ACTION !== States::SUNDOWN_BEGIN,
                    'unique state ids'
                );
            },

            'actHighNoonActinChosen enters highNoon24012' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $action = $this->actionOf($outfit);

                $game->actHighNoonActinChosen($action->Id);

                Assert::same(['24012'], $game->gamestate->transitions, 'transition');
                Assert::same($action->Id, (string) $game->globals->get(Game::CHOSEN_ACTION, ''), 'chosen');
            },

            'Noon resolve boots outfit and dude and sets PendingDudeId' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $dude = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $action = $this->actionOf($outfit);

                $action->resolveNoonBoot($game, $dude->Id);

                $outfit = $game->getCardObjectFromDb($outfit->Id);
                $dude = $game->getCardObjectFromDb($dude->Id);
                Assert::instanceOf(_24012::class, $outfit, 'outfit');
                Assert::true($outfit->Booted, 'outfit booted');
                Assert::true($dude->Booted, 'dude booted');
                Assert::same($dude->Id, $outfit->PendingDudeId, 'pending');
                Assert::true($this->actionOf($outfit)->Used, 'used');
                Assert::same(['next'], $game->gamestate->transitions, 'advance noon');
                Assert::true(
                    $dude->hasCondition(Game::SLOANE_GANG_CONDITION),
                    'condition stamped'
                );

                $usedNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'actionUsed'
                ));
                Assert::true($usedNotifs !== [], 'actionUsed notify');
                $usedArgs = $usedNotifs[0]['args'] ?? [];
                Assert::same($outfit->Id, (int) ($usedArgs['ownerId'] ?? 0), 'ownerId');
                Assert::true(($usedArgs['used'] ?? false) === true, 'used flag');

                $startedNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'sloaneGangConditionStarted'
                ));
                Assert::true($startedNotifs !== [], 'conditionStarted notify');
                Assert::same(
                    $dude->Id,
                    (int) ($startedNotifs[0]['args']['cardId'] ?? 0),
                    'condition cardId'
                );
            },

            'Nightfall clears pending when dude left Town Square' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $dude = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $dude->addCondition(Game::SLOANE_GANG_CONDITION);
                $game->updateCardObjectInDb($dude);
                $outfit->PendingDudeId = $dude->Id;
                $game->updateCardObjectInDb($outfit);
                $game->world->addCardToWorld($outfit);
                $game->world->addCardToWorld($dude);

                $home = $game->getPlayerHomeName(1);
                $game->moveCard($dude->Id, $home, $dude->ControllerId, $dude);
                $game->world->addCardToWorld($dude);

                $game->eventRows = [];
                $game->notify->messages = [];
                $game->gamestate->transitions = [];
                $game->world->queueEvent(EventFactory::createNightfallBeginEvent());
                $game->world->runEvents(true);

                $outfit = $game->getCardObjectFromDb($outfit->Id);
                $dude = $game->getCardObjectFromDb($dude->Id);
                Assert::instanceOf(_24012::class, $outfit, 'final');
                Assert::same(0, $outfit->PendingDudeId, 'cleared');
                Assert::false(
                    $dude->hasCondition(Game::SLOANE_GANG_CONDITION),
                    'condition cleared'
                );
                Assert::same(5, (int) $game->players[1]['player_stash'], 'no gr');

                $endedNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'sloaneGangConditionEnded'
                ));
                Assert::true($endedNotifs !== [], 'conditionEnded notify');
            },

            'Nightfall auto GR when dude already has control' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $dude = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $dude->BonusControl = 1;
                $game->refreshDudeAttachmentBonuses($dude);
                Assert::true($dude->ModifiedControl > 0, 'has cp');

                $outfit->PendingDudeId = $dude->Id;
                $game->updateCardObjectInDb($outfit);
                $game->world->addCardToWorld($outfit);

                $game->eventRows = [];
                $game->gamestate->transitions = [];
                $game->world->queueEvent(EventFactory::createNightfallBeginEvent());
                $game->world->runEvents(true);

                $outfit = $game->getCardObjectFromDb($outfit->Id);
                Assert::instanceOf(_24012::class, $outfit, 'outfit');
                Assert::same(0, $outfit->PendingDudeId, 'cleared');
                Assert::same(6, (int) $game->players[1]['player_stash'], 'gr +1 opponent');
                Assert::same([], $game->gamestate->transitions, 'no choice state');
            },

            'Nightfall choice CP path leaves printed Control unchanged' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $dude = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $printed = $dude->Control;
                $dude->addCondition(Game::SLOANE_GANG_CONDITION);
                $game->updateCardObjectInDb($dude);
                $outfit->PendingDudeId = $dude->Id;
                $game->updateCardObjectInDb($outfit);
                $game->world->addCardToWorld($outfit);
                $game->world->addCardToWorld($dude);

                $game->notify->messages = [];
                $action = $this->actionOf($game->getCardObjectFromDb($outfit->Id));
                $action->resolveControlPointReward($game);

                $dude = $game->getCardObjectFromDb($dude->Id);
                Assert::same($printed, $dude->Control, 'printed');
                Assert::same(1, $dude->BonusControl, 'bonus');
                Assert::same(1, $dude->ModifiedControl, 'modified');
                Assert::false(
                    $dude->hasCondition(Game::SLOANE_GANG_CONDITION),
                    'condition cleared after CP'
                );

                $outfit = $game->getCardObjectFromDb($outfit->Id);
                Assert::instanceOf(_24012::class, $outfit, 'outfit');
                Assert::same(0, $outfit->PendingDudeId, 'cleared');

                $cpNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'dudeControlChanged'
                ));
                Assert::true($cpNotifs !== [], 'dudeControlChanged notify');
                $args = $cpNotifs[0]['args'] ?? [];
                Assert::same($dude->Id, (int) ($args['card_id'] ?? 0), 'card_id');
                Assert::same(
                    1,
                    (int) ($args['dude']['modifiedControl'] ?? -1),
                    'dude modifiedControl in notify'
                );
                Assert::same(
                    1,
                    (int) ($args['dude']['bonusControl'] ?? -1),
                    'dude bonusControl in notify'
                );
                Assert::same(
                    $game->getTotalControlForPlayer(1),
                    (int) ($args['control'] ?? -1),
                    'panel control total'
                );

                $endedNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'sloaneGangConditionEnded'
                ));
                Assert::true($endedNotifs !== [], 'conditionEnded on CP');
            },

            'Nightfall choice GR path bumps stash' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $dude = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $dude->addCondition(Game::SLOANE_GANG_CONDITION);
                $game->updateCardObjectInDb($dude);
                $outfit->PendingDudeId = $dude->Id;
                $game->updateCardObjectInDb($outfit);
                $game->world->addCardToWorld($outfit);
                $game->world->addCardToWorld($dude);

                $game->notify->messages = [];
                $action = $this->actionOf($game->getCardObjectFromDb($outfit->Id));
                $action->resolveGhostRockReward($game);

                Assert::same(6, (int) $game->players[1]['player_stash'], 'stash');
                $outfit = $game->getCardObjectFromDb($outfit->Id);
                $dude = $game->getCardObjectFromDb($dude->Id);
                Assert::instanceOf(_24012::class, $outfit, 'outfit');
                Assert::same(0, $outfit->PendingDudeId, 'cleared');
                Assert::false(
                    $dude->hasCondition(Game::SLOANE_GANG_CONDITION),
                    'condition cleared after GR'
                );

                $stashNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'stash'
                ));
                Assert::true($stashNotifs !== [], 'stash notify');
                $args = $stashNotifs[0]['args'] ?? [];
                Assert::same($outfit->Id, (int) ($args['outfit_id'] ?? 0), 'outfit_id for GR flight');
                Assert::same(1, (int) ($args['amount'] ?? 0), 'amount');
                Assert::same(6, (int) ($args['stash'] ?? 0), 'stash in notify');

                $endedNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'sloaneGangConditionEnded'
                ));
                Assert::true($endedNotifs !== [], 'conditionEnded on GR');
            },

            'Attachment rebuild preserves BonusControl' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $dude->BonusControl = 1;
                $game->refreshDudeAttachmentBonuses($dude);
                Assert::same(0, $dude->Control, 'printed');
                Assert::same(1, $dude->ModifiedControl, 'modified');

                $game->refreshDudeAttachmentBonuses($dude);
                $dude = $game->getCardObjectFromDb($dude->Id);
                Assert::same(1, $dude->BonusControl, 'bonus kept');
                Assert::same(1, $dude->ModifiedControl, 'modified kept');
            },

            'EventNightfallRefresh clears Action Used' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $action = $this->actionOf($outfit);
                $action->Used = true;
                $game->updateCardObjectInDb($outfit);
                $game->world->addCardToWorld($outfit);

                $game->eventRows = [];
                $game->notify->messages = [];
                $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
                $game->world->runEvents(true);

                $outfit = $game->getCardObjectFromDb($outfit->Id);
                Assert::instanceOf(_24012::class, $outfit, 'outfit');
                Assert::false($this->actionOf($outfit)->Used, 'refreshed');

                $usedNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'actionUsed'
                ));
                Assert::true($usedNotifs !== [], 'actionUsed notify on refresh');
                Assert::true(($usedNotifs[0]['args']['used'] ?? true) === false, 'used cleared');
            },

            'Nightfall with no CP queues transition for choice' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $dude = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $outfit->PendingDudeId = $dude->Id;
                $game->updateCardObjectInDb($outfit);
                $game->world->addCardToWorld($outfit);

                $game->eventRows = [];
                $game->gamestate->transitions = [];
                $game->world->queueEvent(EventFactory::createNightfallBeginEvent());
                $game->world->runEvents();

                Assert::same(['24012'], $game->gamestate->transitions, 'choice');
            },

            'argHighNoon canActin when Action available' => function () {
                $game = $this->game();
                $this->putOutfit($game, 1);
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);

                $args = $game->argHighNoon();
                Assert::true($args['canActin'] === true, 'can actin');

                $outfit = $game->getCardObjectFromDb(
                    (int) array_values($game->cards->getCardsInLocation($game->getPlayerHomeName(1)))[0]['id']
                );
                Assert::instanceOf(_24012::class, $outfit, 'outfit');
                $outfit->Booted = true;
                $game->updateCardObjectInDb($outfit);
                $args = $game->argHighNoon();
                Assert::true($args['canActin'] === false, 'cannot actin');
            },

            'canActin survives deck Location ahead of serialized Location' => function () {
                $game = $this->game();
                $this->putOutfit($game, 1);
                $dude = $this->putDude($game, 1, $game->getPlayerHomeName(1));

                // Deck seat is Town Square; blob still says home (pre-sync bug).
                $game->cards->moveCard($dude->Id, Game::LOCATION_TOWN_SQUARE, 1);
                $stale = $game->getCardObjectFromDb($dude->Id);
                // getCardObjectFromDb must heal Location from the deck row.
                Assert::same(Game::LOCATION_TOWN_SQUARE, $stale->Location, 'synced');
                Assert::true($game->argHighNoon()['canActin'] === true, 'can actin');
            },

            'canActin after empty Actions wakeup on outfit' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);

                $ref = new \ReflectionProperty($outfit, 'Actions');
                $ref->setAccessible(true);
                $ref->setValue($outfit, []);
                $game->updateCardObjectInDb($outfit);

                $reloaded = $game->getCardObjectFromDb($outfit->Id);
                Assert::instanceOf(_24012::class, $reloaded, 'outfit');
                Assert::true($reloaded->getActions() !== [], 'actions restored');
                Assert::true($game->argHighNoon()['canActin'] === true, 'can actin');
            },

            'canActin after OwnerId 0 repair' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);

                foreach ($outfit->getActions() as $action) {
                    $action->OwnerId = 0;
                }
                $game->updateCardObjectInDb($outfit);

                Assert::true($game->argHighNoon()['canActin'] === true, 'can actin');
            },
        ];
    }
}
