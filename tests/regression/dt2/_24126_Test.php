<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24126;
use Bga\Games\doomtown\cards\dt2\reacts\React_24126;

/**
 * The Gomorra Gazette (_24126) — Controller React, Boot after opposing bounty increases.
 */
class _24126_Test extends TestCase
{
    public function name(): string
    {
        return '_24126 The Gomorra Gazette';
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
        $game->globals->set(Game::TRANSITION_SOURCE_ID, 0);
        $game->globals->set(Game::TRANSITION_INTERNAL_ID, '');
        $game->globals->set(Game::TRANSITION_CONTEXT_ID, 0);
        $game->globals->set(Game::REACT_RESUME, '');
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->gamestate->jumpedStates = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;

        return $game;
    }

    private function putGazette(FrameworkActionsGame $game, int $playerId): _24126
    {
        $location = $game->getPlayerStreetLeftName($playerId);
        $deed = $game->createCardInLocation('24126', $location, $playerId, $playerId);
        Assert::instanceOf(_24126::class, $deed, 'gazette');
        $deed->Booted = false;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    private function putDude(
        FrameworkActionsGame $game,
        int $playerId,
        string $location,
        int $bounty = 0,
        string $code = '24070'
    ): Dude {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude');
        $dude->Booted = false;
        $dude->Bounty = $bounty;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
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

    private function raiseBounty(FrameworkActionsGame $game, Dude $dude, int $amount = 1): void
    {
        $game->addBountyToDude($dude, $amount, 0);
        $game->world->runEvents(true);
    }

    public function tests(): array
    {
        return [
            'metadata, Private, and hover reacts' => function () {
                $game = $this->game();
                $deed = $this->putGazette($game, 1);
                Assert::true($deed->hasKeyword('Private'), 'private');
                Assert::same(3, $deed->Cost, 'cost');
                Assert::same(1, $deed->Control, 'control');
                Assert::same(1, $deed->Production, 'production');
                Assert::same(8, $deed->Rank, 'rank');
                $props = $deed->getPropertyArray($game);
                Assert::true(isset($props['reacts'][0]), 'hover reacts');
                Assert::true((bool) $props['reacts'][0]['available'], 'available');
            },

            'opposing bounty increase queues a React window; own dude does not' => function () {
                $game = $this->game();
                $this->putGazette($game, 1);
                $own = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);

                $this->raiseBounty($game, $own);
                Assert::false($game->world->hasQueuedReactionTransition(), 'own dude silent');

                $this->raiseBounty($game, $opp);
                Assert::true($game->world->hasQueuedReactionTransition(), 'opposing queues');
                Assert::true(
                    $game->openPendingReactWindow(Game::REACT_RESUME_HIGH_NOON_AFTER_PLAY),
                    'opens hub'
                );
                Assert::same([States::PLAY_REACT_EVENTS], $game->gamestate->jumpedStates, 'jumped');
            },

            'bounty decrease does not queue' => function () {
                $game = $this->game();
                $this->putGazette($game, 1);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 2);
                $game->setBountyOnDude($opp, 1, 0);
                $game->world->runEvents(true);
                Assert::false($game->world->hasQueuedReactionTransition(), 'decrease silent');
            },

            'booted Gazette does not queue' => function () {
                $game = $this->game();
                $deed = $this->putGazette($game, 1);
                $deed->Booted = true;
                $game->updateCardObjectInDb($deed);
                $game->world->addCardToWorld($deed);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->raiseBounty($game, $opp);
                Assert::false($game->world->hasQueuedReactionTransition(), 'booted silent');
            },

            'use boots, gains influence GR, marks Used; pass does neither' => function () {
                $game = $this->game();
                $deed = $this->putGazette($game, 1);
                $opp = $this->putDude($game, 2, 'Home-2');
                $expectedInfluence = max(0, (int) $opp->ModifiedInfluence);

                $this->raiseBounty($game, $opp);
                $game->openPendingReactWindow(Game::REACT_RESUME_HIGH_NOON_AFTER_PLAY);
                $game->stRunEvents();
                Assert::true(in_array('reaction', $game->gamestate->transitions, true), 'reaction state');

                $args = $game->argsForStatePrivate();
                $privateArgs = $args['_private']['active']['args'] ?? [];
                $buttons = $privateArgs['buttons'] ?? [];
                Assert::same(2, count($buttons), 'use + pass');
                $desc = (string) ($privateArgs['descriptionmyturn'] ?? '');
                Assert::true(
                    str_starts_with($desc, 'The Gomorra Gazette > React:'),
                    'in-play breadcrumb'
                );
                Assert::true(
                    str_contains($desc, '${you} may boot to gain ' . $expectedInfluence . ' Ghost Rock:'),
                    'prompt'
                );

                Assert::same($opp->Id, (int) $game->globals->get(Game::TRANSITION_CONTEXT_ID, 0), 'event dude id');

                // WHY reload: live argsForStatePrivate is a new request. RAM pending
                // fields used to hide a 0 Ghost Rock prompt after Gazette was unserialized.
                $freshDeed = $game->getCardObjectFromDb($deed->Id);
                Assert::true($freshDeed instanceof _24126, 'reloaded gazette');
                $freshDesc = $this->reactOf($freshDeed)->getReactDescription($game);
                Assert::true(
                    str_contains($freshDesc, '${you} may boot to gain ' . $expectedInfluence . ' Ghost Rock:'),
                    'reloaded prompt still uses event dude influence'
                );

                $game->actReactionForState('use');
                $live = $game->getCardObjectFromDb($deed->Id);
                Assert::true($live instanceof _24126 && $live->Booted, 'booted');
                Assert::same(5 + $expectedInfluence, (int) $game->players[1]['player_stash'], 'stash + influence');
                $react = $this->reactOf($live);
                Assert::true($react->Used, 'used');
                $props = $live->getPropertyArray($game);
                Assert::false((bool) $props['reacts'][0]['available'], 'hover used');

                $sawBoot = false;
                $sawStash = false;
                foreach ($game->notify->messages as $msg) {
                    if (($msg['type'] ?? '') === 'cardBooted') {
                        $sawBoot = true;
                    }
                    if (($msg['type'] ?? '') === 'stash') {
                        $sawStash = true;
                    }
                }
                Assert::true($sawBoot, 'cardBooted');
                Assert::true($sawStash, 'stash notify');

                $sawUsed = false;
                foreach ($game->notify->messages as $msg) {
                    if (($msg['type'] ?? '') === 'actionUsed') {
                        $sawUsed = true;
                    }
                }
                Assert::true($sawUsed, 'actionUsed');
            },

            'pass leaves Gazette unbooted and available' => function () {
                $game = $this->game();
                $deed = $this->putGazette($game, 1);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->raiseBounty($game, $opp);
                $game->openPendingReactWindow(Game::REACT_RESUME_HIGH_NOON_AFTER_PLAY);
                $game->stRunEvents();
                $game->actReactionForState('pass');

                $live = $game->getCardObjectFromDb($deed->Id);
                Assert::true($live instanceof _24126 && !$live->Booted, 'unbooted');
                Assert::false($this->reactOf($live)->Used, 'not used');
                Assert::same(5, (int) $game->players[1]['player_stash'], 'stash unchanged');
            },

            'Nightfall refresh clears Used' => function () {
                $game = $this->game();
                $deed = $this->putGazette($game, 1);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->raiseBounty($game, $opp);
                $game->openPendingReactWindow(Game::REACT_RESUME_HIGH_NOON_AFTER_PLAY);
                $game->stRunEvents();
                $game->actReactionForState('use');

                $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
                $game->world->runEvents(true);
                $live = $game->getCardObjectFromDb($deed->Id);
                Assert::true($live instanceof _24126, 'reloaded');
                Assert::false($this->reactOf($live)->Used, 'refreshed');
            },

            'Used Gazette ignores a later increase until Nightfall' => function () {
                $game = $this->game();
                $deed = $this->putGazette($game, 1);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->raiseBounty($game, $opp);
                $game->openPendingReactWindow(Game::REACT_RESUME_HIGH_NOON_AFTER_PLAY);
                $game->stRunEvents();
                $game->actReactionForState('use');
                $game->eventRows = [];

                $opp = $game->getCardObjectFromDb($opp->Id);
                Assert::true($opp instanceof Dude, 'opp');
                $this->raiseBounty($game, $opp);
                Assert::false($game->world->hasQueuedReactionTransition(), 'used silent');
                Assert::true($deed->Id > 0, 'gazette still in play');
            },

            'Noon bounty play opens the React hub instead of advancing High Noon' => function () {
                $game = $this->game();
                $this->putGazette($game, 1);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->raiseBounty($game, $opp);
                $game->advanceHighNoonAfterPlay();
                Assert::same([States::PLAY_REACT_EVENTS], $game->gamestate->jumpedStates, 'hub');
                Assert::false(in_array('next', $game->gamestate->transitions, true), 'did not advance yet');
            },

            'reject use when it is not your turn' => function () {
                $game = $this->game();
                $deed = $this->putGazette($game, 1);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->raiseBounty($game, $opp);
                $react = $this->reactOf($game->getCardObjectFromDb($deed->Id));
                $game->currentPlayerId = 2;
                $game->activePlayerId = 1;
                $threw = false;
                try {
                    $react->performReact($game, 0, $react->Id, 'use');
                } catch (UserException) {
                    $threw = true;
                }
                Assert::true($threw, 'rejected');
            },

            'hand copy does not queue' => function () {
                $game = $this->game();
                $deed = $game->createCardInLocation(
                    '24126',
                    $game->getPlayerHandName(1),
                    1,
                    1
                );
                Assert::true($deed instanceof _24126, 'hand gazette');
                $game->world->addCardToWorld($deed);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->raiseBounty($game, $opp);
                Assert::false($game->world->hasQueuedReactionTransition(), 'hand silent');
            },

            'hand React description starts with Play Hand > title' => function () {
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

            'control flip: new controller reacts to the former controller dude' => function () {
                $game = $this->game();
                $deed = $this->putGazette($game, 1);
                $deed->ControllerId = 2;
                $game->updateCardObjectInDb($deed);
                $game->world->addCardToWorld($deed);
                $former = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $this->raiseBounty($game, $former);
                Assert::true($game->world->hasQueuedReactionTransition(), 'new controller queues');
            },

            'pass then a later increase queues again' => function () {
                $game = $this->game();
                $this->putGazette($game, 1);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->raiseBounty($game, $opp);
                $game->openPendingReactWindow(Game::REACT_RESUME_HIGH_NOON_AFTER_PLAY);
                $game->stRunEvents();
                $game->actReactionForState('pass');
                $game->eventRows = [];

                $opp = $game->getCardObjectFromDb($opp->Id);
                Assert::true($opp instanceof Dude, 'opp');
                $this->raiseBounty($game, $opp);
                Assert::true($game->world->hasQueuedReactionTransition(), 'still available after pass');
            },

            'Play React resume returns to High Noon with the next player' => function () {
                $game = $this->game();
                $this->putGazette($game, 1);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->raiseBounty($game, $opp);
                $game->advanceHighNoonAfterPlay();
                $game->stRunEvents();
                $game->actReactionForState('pass');
                $game->stRunEvents();
                $game->gamestate->transitions = [];
                $game->stReactPlayResume();
                Assert::same(['highNoon'], $game->gamestate->transitions, 'resume highNoon');
                Assert::same(2, (int) $game->activePlayerId, 'next player');
            },

            'Miranda influence 1 pays 1 Ghost Rock after DB reload' => function () {
                $game = $this->game();
                $deed = $this->putGazette($game, 1);
                $miranda = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 0, '24082');
                Assert::same(1, (int) $miranda->Influence, 'printed influence');
                Assert::same(1, (int) $miranda->ModifiedInfluence, 'live influence');

                $this->raiseBounty($game, $miranda);
                $game->openPendingReactWindow(Game::REACT_RESUME_HIGH_NOON_AFTER_PLAY);
                $game->stRunEvents();

                Assert::same($miranda->Id, (int) $game->globals->get(Game::TRANSITION_CONTEXT_ID, 0), 'context is Miranda');
                $fresh = $game->getCardObjectFromDb($deed->Id);
                Assert::true($fresh instanceof _24126, 'gazette from db');
                $desc = $this->reactOf($fresh)->getReactDescription($game);
                Assert::true(
                    str_contains($desc, '${you} may boot to gain 1 Ghost Rock:'),
                    'Miranda influence is 1, not 0'
                );

                $game->actReactionForState('use');
                Assert::same(6, (int) $game->players[1]['player_stash'], 'stash +1');
            },

            '3-player: two Gazettes both queue on an opposing increase' => function () {
                $game = $this->game();
                $game->seedPlayers([
                    1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
                    2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
                    3 => ['player_name' => 'Cara', 'player_color' => '00aa00'],
                ]);
                $this->putGazette($game, 1);
                $this->putGazette($game, 3);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->raiseBounty($game, $opp);

                $queued = 0;
                foreach ($game->eventRows as $row) {
                    $json = (string) ($row['event_serialized'] ?? '');
                    if (str_contains($json, 'EventTransition') && str_contains($json, 'reaction')) {
                        $queued++;
                    }
                }
                Assert::same(2, $queued, 'both Gazettes queue');
            },
        ];
    }
}
