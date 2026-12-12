<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\dt2\_24081;
use Bga\Games\doomtown\cards\dt2\actions\Action_24081;

/**
 * Lawrence Blackwood (_24081) Noon Boot — 1 temporary control point at a deed you do not own,
 * until he leaves that deed or the end of the turn (whichever occurs first).
 */
class _24081_Test extends TestCase
{
    public function name(): string
    {
        return '_24081 Lawrence Blackwood';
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

    private function putLawrence(
        FrameworkActionsGame $game,
        int $playerId,
        string $location
    ): _24081 {
        $dude = $game->createCardInLocation('24081', $location, $playerId, $playerId);
        Assert::instanceOf(_24081::class, $dude, 'lawrence');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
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

    private function actionOf(_24081 $dude): Action_24081
    {
        foreach ($dude->getActions() as $action) {
            if ($action instanceof Action_24081) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24081 missing');
        throw new \RuntimeException('unreachable');
    }

    /** Lawrence at one of Bob's deeds, ready to use the Noon Action. */
    private function atForeignDeed(FrameworkActionsGame $game): array
    {
        $deed = $this->putDeed($game, 2);
        $lawrence = $this->putLawrence($game, 1, $game->getDeedLocationName($deed->Id));

        return [$lawrence, $deed];
    }

    private function resolve(FrameworkActionsGame $game, _24081 $lawrence): _24081
    {
        $this->actionOf($game->getCardObjectFromDb($lawrence->Id))->resolveNoonBoot($game);
        $fresh = $game->getCardObjectFromDb($lawrence->Id);
        Assert::instanceOf(_24081::class, $fresh, 'lawrence after resolve');

        return $fresh;
    }

    public function tests(): array
    {
        return [
            'Stats match the card art' => function () {
                $game = $this->game();
                $dude = $this->putLawrence($game, 1, Game::LOCATION_TOWN_SQUARE);
                Assert::same(3, $dude->Cost, 'cost');
                Assert::same(1, $dude->Bullets, 'bullets');
                Assert::same(1, $dude->Influence, 'influence');
                Assert::same(0, $dude->Upkeep, 'upkeep');
                Assert::same(0, $dude->Control, 'printed control');
                Assert::same('Spades3', $dude->Value, 'poker face');
                Assert::same('Draw', $dude->Shooter, 'shooter');
                Assert::same([], $dude->Keywords, 'no keywords');
            },

            'Action unavailable when Lawrence booted' => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);
                $lawrence->Booted = true;
                $game->updateCardObjectInDb($lawrence);

                Assert::false(
                    $this->actionOf($game->getCardObjectFromDb($lawrence->Id))->isAvailableToPlayer(1, $game),
                    'booted'
                );
                Assert::same([], $game->getAvailableNoonActionsForPlayer(1), 'no actin');
            },

            'Action unavailable at Town Square' => function () {
                $game = $this->game();
                $this->putDeed($game, 2);
                $lawrence = $this->putLawrence($game, 1, Game::LOCATION_TOWN_SQUARE);

                Assert::false($this->actionOf($lawrence)->isAvailableToPlayer(1, $game), 'town square');
            },

            'Action unavailable at home' => function () {
                $game = $this->game();
                $this->putDeed($game, 2);
                $lawrence = $this->putLawrence($game, 1, $game->getPlayerHomeName(1));

                Assert::false($this->actionOf($lawrence)->isAvailableToPlayer(1, $game), 'home');
            },

            'Action unavailable at a deed you own' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $lawrence = $this->putLawrence($game, 1, $game->getDeedLocationName($deed->Id));

                Assert::false($this->actionOf($lawrence)->isAvailableToPlayer(1, $game), 'own deed');
                Assert::same([], $game->getAvailableNoonActionsForPlayer(1), 'no actin');
            },

            'Action unavailable at your own deed even when an opponent controls it' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $deed->ControllerId = 2;
                $game->updateCardObjectInDb($deed);
                $lawrence = $this->putLawrence($game, 1, $game->getDeedLocationName($deed->Id));

                Assert::false(
                    $this->actionOf($lawrence)->isAvailableToPlayer(1, $game),
                    'ownership decides, not control'
                );
            },

            'Action available at an opponent-owned deed' => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);

                Assert::true($this->actionOf($lawrence)->isAvailableToPlayer(1, $game), 'available');
                $found = $game->getAvailableNoonActionsForPlayer(1);
                Assert::same(1, count($found), 'one action');
                Assert::instanceOf(Action_24081::class, $found[0]['action'], 'type');
                Assert::same($lawrence->Id, $found[0]['card']->Id, 'source dude');
            },

            'Action available at an opponent-owned deed you control' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 2);
                $deed->ControllerId = 1;
                $game->updateCardObjectInDb($deed);
                $lawrence = $this->putLawrence($game, 1, $game->getDeedLocationName($deed->Id));

                Assert::true(
                    $this->actionOf($lawrence)->isAvailableToPlayer(1, $game),
                    'you control it but do not own it'
                );
            },

            'Action available at an opponent-owned Out of Town deed' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 2, 'right');
                $outOfTown = $game->getPlayerOutOfTownName(2);
                $game->moveCard($deed->Id, $outOfTown, 1, $deed);
                $lawrence = $this->putLawrence($game, 1, $game->getDeedLocationName($deed->Id));

                Assert::true($this->actionOf($lawrence)->isAvailableToPlayer(1, $game), 'out of town');
            },

            'HIGH_NOON_24081 state id is unique' => function () {
                Assert::same(4024081, States::HIGH_NOON_24081, 'target id');
                foreach (['HIGH_NOON_24078', 'HIGH_NOON_24079', 'HIGH_NOON_24012', 'HIGH_NOON_24009'] as $other) {
                    Assert::true(
                        States::HIGH_NOON_24081 !== constant(States::class . '::' . $other),
                        "not {$other}"
                    );
                }
            },

            'actHighNoonActinChosen enters highNoon24081' => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);
                $action = $this->actionOf($lawrence);

                $game->actHighNoonActinChosen($action->Id);

                Assert::same(['24081'], $game->gamestate->transitions, 'transition');
                Assert::same($action->Id, (string) $game->globals->get(Game::CHOSEN_ACTION, ''), 'chosen');
            },

            'argHighNoonActinChooseAction lists Lawrence Action' => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);

                $args = $game->argHighNoonActinChooseAction();
                $actions = $args['_private']['active']['actions'] ?? null;
                Assert::true(is_array($actions), 'private actions');
                Assert::same(1, count($actions), 'one action');
                Assert::same($lawrence->Id, (int) $actions[0]['sourceId'], 'source');
                Assert::true($actions[0]['available'] === true, 'available');
            },

            'getArgsFromAction ships the dude id for the confirm state' => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);

                $args = $this->actionOf($lawrence)->getArgsFromAction(
                    $game,
                    States::HIGH_NOON_24081,
                    'highNoon24081'
                );
                Assert::same($lawrence->Id, (int) $args['dudeId'], 'dudeId');
            },

            'Noon resolve boots Lawrence and grants temporary control bound to the deed' => function () {
                $game = $this->game();
                [$lawrence, $deed] = $this->atForeignDeed($game);
                $deedLocation = $game->getDeedLocationName($deed->Id);
                Assert::same(0, $game->getTotalControlForPlayer(1), 'baseline control');

                $fresh = $this->resolve($game, $lawrence);

                Assert::true($fresh->Booted, 'booted');
                Assert::same(0, $fresh->Control, 'printed control unchanged');
                Assert::same(0, $fresh->BonusControl, 'not permanent');
                Assert::same(1, $fresh->TurnControl, 'temporary control');
                Assert::same($deedLocation, $fresh->TurnControlLocation, 'bound to deed');
                Assert::same(1, $fresh->ModifiedControl, 'modified');
                Assert::same(1, $game->getTotalControlForPlayer(1), 'panel control');
                Assert::true($this->actionOf($fresh)->Used, 'used');
                Assert::same(['next'], $game->gamestate->transitions, 'advance noon');

                $cp = $game->notifsOfType('dudeControlChanged');
                Assert::true($cp !== [], 'dudeControlChanged notify');
                $args = $cp[0]['args'] ?? [];
                Assert::same($fresh->Id, (int) ($args['card_id'] ?? 0), 'card_id');
                Assert::same(1, (int) ($args['dude']['turnControl'] ?? -1), 'dude turnControl in notify');
                Assert::same(1, (int) ($args['dude']['modifiedControl'] ?? -1), 'modifiedControl in notify');
                Assert::same(1, (int) ($args['control'] ?? -1), 'panel control in notify');
                Assert::true($game->notifsOfType('actionUsed') !== [], 'actionUsed notify');
            },

            'Used strikethrough: hover shows unavailable after use and Nightfall refresh restores it' => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);
                $fresh = $this->resolve($game, $lawrence);

                $props = $fresh->getPropertyArray($game);
                Assert::false((bool) $props['actions'][0]['available'], 'used → unavailable');

                $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
                $game->world->runEvents(true);

                $after = $game->getCardObjectFromDb($lawrence->Id);
                Assert::false($this->actionOf($after)->Used, 'refreshed');
                $props = $after->getPropertyArray($game);
                Assert::true((bool) $props['actions'][0]['available'], 'available again');
            },

            'Reject resolve at Town Square (no state change)' => function () {
                $game = $this->game();
                $this->putDeed($game, 2);
                $lawrence = $this->putLawrence($game, 1, Game::LOCATION_TOWN_SQUARE);

                Assert::throws(
                    fn() => $this->actionOf($lawrence)->resolveNoonBoot($game),
                    'deed',
                    'not at a deed'
                );
                $fresh = $game->getCardObjectFromDb($lawrence->Id);
                Assert::false($fresh->Booted, 'not booted');
                Assert::same(0, $fresh->TurnControl, 'no cp');
            },

            'Reject resolve at a deed you own' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $lawrence = $this->putLawrence($game, 1, $game->getDeedLocationName($deed->Id));

                Assert::throws(
                    fn() => $this->actionOf($lawrence)->resolveNoonBoot($game),
                    'deed',
                    'own deed'
                );
                $fresh = $game->getCardObjectFromDb($lawrence->Id);
                Assert::false($fresh->Booted, 'not booted');
                Assert::same(0, $fresh->TurnControl, 'no cp');
            },

            'Reject resolve when already booted' => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);
                $lawrence->Booted = true;
                $game->updateCardObjectInDb($lawrence);

                $thrown = false;
                try {
                    $this->actionOf($game->getCardObjectFromDb($lawrence->Id))->resolveNoonBoot($game);
                } catch (\Throwable $e) {
                    $thrown = true;
                }
                Assert::true($thrown, 'rejected');
                Assert::same(0, $game->getCardObjectFromDb($lawrence->Id)->TurnControl, 'no cp');
            },

            'Attachment rebuild preserves temporary control' => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);
                $fresh = $this->resolve($game, $lawrence);

                $game->refreshDudeAttachmentBonuses($fresh);
                Assert::same(1, $fresh->TurnControl, 'kept');
                Assert::same(1, $fresh->ModifiedControl, 'modified kept');
            },

            'Leaving the deed (Noon move) ends the control point' => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);
                $fresh = $this->resolve($game, $lawrence);
                $fresh->Booted = false; // so he may be moved by the Noon move flow
                $game->updateCardObjectInDb($fresh);
                $game->world->addCardToWorld($fresh);
                // The Action passed the turn to Bob; hand it back for Alice's move.
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;
                $game->notify->messages = [];
                $game->gamestate->transitions = [];
                $game->globals->set(Game::MOVE_DUDE_CARD_ID, $fresh->Id);

                $game->actSelectMoveDestination(Game::LOCATION_TOWN_SQUARE);

                $moved = $game->getCardObjectFromDb($lawrence->Id);
                Assert::same(Game::LOCATION_TOWN_SQUARE, $moved->Location, 'moved');
                Assert::same(0, $moved->TurnControl, 'cp gone');
                Assert::same('', $moved->TurnControlLocation, 'binding gone');
                Assert::same(0, $moved->ModifiedControl, 'modified back to 0');
                Assert::same(0, $game->getTotalControlForPlayer(1), 'panel control back');

                $cp = $game->notifsOfType('dudeControlChanged');
                Assert::same(1, count($cp), 'one loss notify');
                Assert::same(0, (int) ($cp[0]['args']['control'] ?? -1), 'notify carries new total');
                Assert::same(0, (int) ($cp[0]['args']['dude']['modifiedControl'] ?? -1), 'dude props refreshed');
            },

            'Moving to a different deed also ends the control point' => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);
                $other = $this->putDeed($game, 2, 'right');
                $this->resolve($game, $lawrence);

                $dude = $game->getCardObjectFromDb($lawrence->Id);
                $game->moveCard($dude->Id, $game->getDeedLocationName($other->Id), $other->Id, $dude);

                $moved = $game->getCardObjectFromDb($lawrence->Id);
                Assert::same(0, $moved->TurnControl, 'cp gone at another deed');
                Assert::same(0, $moved->ModifiedControl, 'modified');
            },

            'A stale World copy cannot resurrect the control point after he leaves' => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);
                $this->resolve($game, $lawrence);

                $dude = $game->getCardObjectFromDb($lawrence->Id);
                $game->moveCard($dude->Id, Game::LOCATION_TOWN_SQUARE, 1, $dude);

                $worldCopy = $game->world->getCardById($lawrence->Id);
                Assert::same(0, $worldCopy->TurnControl, 'World RAM synced');
                Assert::same(0, $worldCopy->ModifiedControl, 'World modified synced');
            },

            'Re-saving the same location does not end the control point' => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);
                $this->resolve($game, $lawrence);

                $dude = $game->getCardObjectFromDb($lawrence->Id);
                $game->moveCard($dude->Id, $dude->Location, 1, $dude);

                Assert::same(1, $game->getCardObjectFromDb($lawrence->Id)->TurnControl, 'still active');
            },

            'Discard from play ends the control point and resets the card' => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);
                $this->resolve($game, $lawrence);

                $game->world->queueEvent(EventFactory::createDudeDiscardedEvent(
                    1,
                    $lawrence->Id,
                    $game->getCardObjectFromDb($lawrence->Id)->Location,
                    0,
                    true
                ));
                $game->world->runEvents(true);

                $gone = $game->getCardObjectFromDb($lawrence->Id);
                Assert::same($game->getPlayerDiscardName(1), $gone->Location, 'in discard');
                Assert::same(0, $gone->TurnControl, 'cp gone');
                Assert::same(0, $gone->ModifiedControl, 'modified');
                Assert::same(0, $game->getTotalControlForPlayer(1), 'panel control');
            },

            'Ace from play ends the control point' => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);
                $this->resolve($game, $lawrence);

                $game->aceDudeFromPlayByEffect($game->getCardObjectFromDb($lawrence->Id), 2, 0);

                $gone = $game->getCardObjectFromDb($lawrence->Id);
                Assert::same($game->getPlayerBootHillName(1), $gone->Location, 'in boot hill');
                Assert::same(0, $gone->TurnControl, 'cp gone');
                Assert::same(0, $game->getTotalControlForPlayer(1), 'panel control');
            },

            'Nightfall refresh ends the control point if he never left' => function () {
                $game = $this->game();
                [$lawrence, $deed] = $this->atForeignDeed($game);
                $this->resolve($game, $lawrence);
                $game->notify->messages = [];

                $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
                $game->world->runEvents(true);

                $after = $game->getCardObjectFromDb($lawrence->Id);
                Assert::same($game->getDeedLocationName($deed->Id), $after->Location, 'still at deed');
                Assert::same(0, $after->TurnControl, 'cp gone');
                Assert::same(0, $after->ModifiedControl, 'modified');
                Assert::same(0, $game->getTotalControlForPlayer(1), 'panel control');
                Assert::same(1, count($game->notifsOfType('dudeControlChanged')), 'loss notify');
            },

            "Another player's Nightfall refresh leaves the control point alone" => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);
                $this->resolve($game, $lawrence);

                $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(2));
                $game->world->runEvents(true);

                Assert::same(1, $game->getCardObjectFromDb($lawrence->Id)->TurnControl, 'still active');
            },

            'Control point can be used again the next turn' => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);
                $this->resolve($game, $lawrence);

                $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
                $game->world->runEvents(true);
                $dude = $game->getCardObjectFromDb($lawrence->Id);
                $dude->Booted = false; // Nightfall unboot
                $game->updateCardObjectInDb($dude);
                $game->world->addCardToWorld($dude);
                // The first use passed the turn to Bob; a new turn starts with Alice again.
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;

                $fresh = $this->resolve($game, $dude);
                Assert::same(1, $fresh->TurnControl, 'fresh grant');
                Assert::same(1, $fresh->ModifiedControl, 'modified');
            },

            'clearTurnControl keeps attached-goods control' => function () {
                $game = $this->game();
                $dude = $this->putLawrence($game, 1, Game::LOCATION_TOWN_SQUARE);
                $dude->ModifiedControl = 3;
                $dude->TurnControl = 1;
                $dude->TurnControlLocation = 'Deed-9';

                Assert::same(1, $dude->clearTurnControl(), 'removed');
                Assert::same(2, $dude->ModifiedControl, 'goods control preserved');
                Assert::same(0, $dude->clearTurnControl(), 'idempotent');
                Assert::same(2, $dude->ModifiedControl, 'unchanged on second clear');
            },

            'getPropertyArray exposes actions for hover' => function () {
                $game = $this->game();
                [$lawrence] = $this->atForeignDeed($game);
                $props = $lawrence->getPropertyArray($game);
                Assert::true(isset($props['actions']), 'actions key');
                Assert::same(1, (int) ($props['numberofActions'] ?? 0), 'count');
                Assert::same(0, (int) $props['turnControl'], 'turnControl key');
            },
        ];
    }
}
