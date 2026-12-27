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
use Bga\Games\doomtown\cards\dt2\_24086;
use Bga\Games\doomtown\cards\dt2\_24181;
use Bga\Games\doomtown\cards\dt2\actions\Action_24181;
use Bga\Games\doomtown\cards\dt2\reacts\React_24086;

/**
 * Dave "Slim" Gorman (_24086) — React after casting a Shootout Hex.
 */
class _24086_Test extends TestCase
{
    public function name(): string
    {
        return '_24086 Dave Slim Gorman';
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
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
        $game->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
        $game->globals->set(Game::SHOOTOUT_ABILITY_TARGET_ID, 0);
        $game->globals->set(Game::PULL_CARD_ID, 0);
        $game->globals->set(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0);
        $game->globals->set(Game::SHOOTOUT_HEX_CAST_REACT_HEX_ID, 0);
        $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 0);
        $game->globals->set(Game::CHOSEN_ACTION, '');
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;

        return $game;
    }

    private function putDave(FrameworkActionsGame $game, int $playerId, string $location): _24086
    {
        $dude = $game->createCardInLocation('24086', $location, $playerId, $playerId);
        Assert::instanceOf(_24086::class, $dude, 'dave');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function putOtherHuckster(FrameworkActionsGame $game, int $playerId, string $location): Dude
    {
        // Mongwau — Huckster 1, not Dave (wrong-caster gate).
        $dude = $game->createCardInLocation('24041', $location, $playerId, $playerId);
        Assert::instanceOf(Dude::class, $dude, 'other huckster');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function putOpposing(FrameworkActionsGame $game, int $playerId, string $location): Dude
    {
        $dude = $game->createCardInLocation('24095', $location, $playerId, $playerId);
        Assert::instanceOf(Dude::class, $dude, 'target');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function attachSoulBlast(FrameworkActionsGame $game, Dude $host): _24181
    {
        $loc = $game->getDudeAttachmentLocationName($host->Id);
        $spell = $game->createCardInLocation('24181', $loc, (int) $host->ControllerId, (int) $host->ControllerId);
        Assert::instanceOf(_24181::class, $spell, 'spell');
        $spell->Booted = false;
        $game->updateCardObjectInDb($spell);
        $game->world->addCardToWorld($spell);

        return $spell;
    }

    private function actionOf(_24181 $spell): Action_24181
    {
        foreach ($spell->getActions() as $action) {
            if ($action instanceof Action_24181) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24181 missing');
        throw new \RuntimeException('unreachable');
    }

    private function reactOf(_24086 $dude): React_24086
    {
        foreach ($dude->getReacts() as $react) {
            if ($react instanceof React_24086) {
                return $react;
            }
        }
        Assert::true(false, 'React_24086 missing');
        throw new \RuntimeException('unreachable');
    }

    private function seedPull(FrameworkActionsGame $game, int $playerId, int $rank): void
    {
        $deck = $game->getPlayerDeckName($playerId);
        $card = $game->createCardInLocation('24095', $deck, $playerId, $playerId);
        $card->Rank = $rank;
        $card->Suit = clienttranslate('Hearts');
        $game->updateCardObjectInDb($card);
    }

    private function setupShootout(FrameworkActionsGame $game, Dude $host, Dude $target): void
    {
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$host->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$target->Id]));
        $game->globals->set(Game::SHOOTOUT_LOCATION, Game::LOCATION_TOWN_SQUARE);
    }

    /**
     * Cast Soul Blast to home (not ace); leaves React window open when Dave is host.
     */
    private function castSoulBlastHome(
        FrameworkActionsGame $game,
        Dude $host,
        Dude $target,
        _24181 $spell
    ): void {
        // grit 8; pull 7 + Huckster 1 = 8 → home, not ace.
        $this->seedPull($game, 1, 7);
        $spare = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
        $game->globals->set(
            Game::SHOOTOUT_MARK_POSSE,
            json_encode([$target->Id, $spare->Id])
        );
        $this->actionOf($spell)->resolveConfirmTarget($game, $target->Id);
    }

    public function tests(): array
    {
        return [
            'SHOOTOUT_24086 state id is unique' => function () {
                Assert::same(4024086, States::SHOOTOUT_24086, 'react id');
                Assert::true(
                    States::SHOOTOUT_24086 !== States::SHOOTOUT_24181,
                    'not soul blast'
                );
                Assert::true(
                    States::SHOOTOUT_24086 !== States::SHOOTOUT_RESOLUTION_24085,
                    'not baker'
                );
            },

            'React description uses in-play breadcrumb, not Play Hand' => function () {
                $game = $this->game();
                $dave = $this->putDave($game, 1, Game::LOCATION_TOWN_SQUARE);
                $desc = $this->reactOf($dave)->getReactDescription($game);
                Assert::true(
                    str_starts_with($desc, 'Dave "Slim" Gorman > React:'),
                    'in-play breadcrumb'
                );
                Assert::false(str_contains($desc, 'Play Hand'), 'not from hand');

                $state = new \Bga\Games\doomtown\States\dt2\State_shootout24086($game);
                Assert::true(
                    str_starts_with($state->descriptionMyTurn, 'Dave "Slim" Gorman > React:'),
                    'state bar breadcrumb'
                );
            },

            'React lives on React_24086 composite' => function () {
                $game = $this->game();
                $dave = $this->putDave($game, 1, Game::LOCATION_TOWN_SQUARE);
                $react = $this->reactOf($dave);
                Assert::instanceOf(React_24086::class, $react, 'type');
                Assert::same($dave->Id, $react->OwnerId, 'owner id wired');
                Assert::true(
                    !method_exists($dave, 'resolveReactConfirm'),
                    'resolve not on Dude'
                );
            },

            'Cast by Dave offers React window' => function () {
                $game = $this->game();
                $dave = $this->putDave($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $dave);
                $this->setupShootout($game, $dave, $target);

                $this->castSoulBlastHome($game, $dave, $target, $spell);

                Assert::same(['24086'], $game->gamestate->transitions, 'react');
                Assert::same($dave->Id, (int) $game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0), 'dude');
                Assert::same($spell->Id, (int) $game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_HEX_ID, 0), 'hex');
            },

            'Cast by other Huckster does not offer Dave React' => function () {
                $game = $this->game();
                $host = $this->putOtherHuckster($game, 1, Game::LOCATION_TOWN_SQUARE);
                // Dave is in play but did not cast.
                $this->putDave($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $host);
                $this->setupShootout($game, $host, $target);

                $this->castSoulBlastHome($game, $host, $target, $spell);

                Assert::same(['next'], $game->gamestate->transitions, 'no react');
                Assert::same(0, (int) $game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0), 'cleared');
            },

            'Decline resumes Shootout Plays' => function () {
                $game = $this->game();
                $dave = $this->putDave($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $dave);
                $this->setupShootout($game, $dave, $target);
                $this->castSoulBlastHome($game, $dave, $target, $spell);
                $game->gamestate->transitions = [];

                $dave = $game->getCardObjectFromDb($dave->Id);
                Assert::instanceOf(_24086::class, $dave, 'dave');
                $this->reactOf($dave)->resolveDecline($game);

                Assert::same(['next'], $game->gamestate->transitions, 'advance');
                Assert::same(0, (int) $game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0), 'cleared');
                Assert::same(0, (int) $game->globals->get(Game::SHOOTOUT_ALL_DRAW_ROUND, 0), 'no flag');
                $spell = $game->getCardObjectFromDb($spell->Id);
                Assert::same(
                    $game->getDudeAttachmentLocationName($dave->Id),
                    $spell->Location,
                    'hex stays'
                );
            },

            'Confirm discards Hex and sets all-Draw round' => function () {
                $game = $this->game();
                $dave = $this->putDave($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $dave);
                $this->setupShootout($game, $dave, $target);
                $this->castSoulBlastHome($game, $dave, $target, $spell);
                $game->gamestate->transitions = [];

                $dave = $game->getCardObjectFromDb($dave->Id);
                Assert::instanceOf(_24086::class, $dave, 'dave');
                $game->notify->messages = [];
                $this->reactOf($dave)->resolveConfirm($game);

                $spell = $game->getCardObjectFromDb($spell->Id);
                Assert::same($game->getPlayerDiscardName(1), $spell->Location, 'hex discarded');
                // WHY: Client notif_cardDiscardedFromPlay peels #dt-shootout-attach-{id}
                // off the posse clone — this notif is the contract for that mirror.
                $discardNotifs = $game->notifsOfType('cardDiscardedFromPlay');
                Assert::count(1, $discardNotifs, 'discard notif for panel sync');
                Assert::same((int) $spell->Id, (int) $discardNotifs[0]['args']['card_id'], 'hex id');
                Assert::same(1, (int) $game->globals->get(Game::SHOOTOUT_ALL_DRAW_ROUND, 0), 'flag');
                Assert::same(['next'], $game->gamestate->transitions, 'advance');
                Assert::same(0, (int) $game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0), 'cleared');

                // WHY: Panel Stud/Draw reminders — board seats stay printed.
                // Target was sent home by Soul Blast; spare + Dave remain in posse.
                $panelNotifs = $game->notifsOfType('shootoutPanelBulletTypes');
                Assert::count(1, $panelNotifs, 'panel bullet-type notif');
                Assert::true((bool) $panelNotifs[0]['args']['all_draw_round'], 'all_draw_round');
                $types = $panelNotifs[0]['args']['bullet_types'] ?? [];
                Assert::same('Draw', $types[(string) $dave->Id] ?? null, 'dave panel draw');
                Assert::true(count($types) >= 2, 'both posses in map');
                foreach ($types as $kind) {
                    Assert::same('Draw', $kind, 'every posse dude draw');
                }

                $client = $game->getShootoutClientState();
                Assert::true((bool) $client['allDrawRound'], 'client allDrawRound');
                Assert::same('Draw', $client['panelBulletTypes'][(string) $dave->Id] ?? null, 'client map');

                // WHY: Once-per-turn — Used + actionUsed so hover strikethrough stays in sync.
                $dave = $game->getCardObjectFromDb($dave->Id);
                Assert::instanceOf(_24086::class, $dave, 'dave after');
                Assert::true($this->reactOf($dave)->Used, 'used');
                // WHY: The discarded Hex also emits actionUsed(false) (Used cleared on leaving
                // play), so pick Dave's own notif rather than assuming index 0.
                $usedNotifs = array_values(array_filter(
                    $game->notifsOfType('actionUsed'),
                    static fn(array $n): bool => (int) ($n['args']['ownerId'] ?? 0) === $dave->Id
                ));
                Assert::true($usedNotifs !== [], 'actionUsed notify');
                Assert::true(($usedNotifs[0]['args']['used'] ?? false) === true, 'used flag');
                $reactProps = $dave->getReactsArray($game);
                Assert::true($reactProps !== [], 'react props');
                Assert::false((bool) ($reactProps[0]['available'] ?? true), 'hover unavailable');
            },

            'Decline does not mark React Used' => function () {
                $game = $this->game();
                $dave = $this->putDave($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $dave);
                $this->setupShootout($game, $dave, $target);
                $this->castSoulBlastHome($game, $dave, $target, $spell);

                $dave = $game->getCardObjectFromDb($dave->Id);
                Assert::instanceOf(_24086::class, $dave, 'dave');
                $this->reactOf($dave)->resolveDecline($game);

                $dave = $game->getCardObjectFromDb($dave->Id);
                Assert::instanceOf(_24086::class, $dave, 'dave after');
                Assert::false($this->reactOf($dave)->Used, 'still available');
            },

            'Used React does not offer a second window' => function () {
                $game = $this->game();
                $dave = $this->putDave($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $dave);
                $this->setupShootout($game, $dave, $target);

                $react = $this->reactOf($dave);
                $react->Used = true;
                $game->updateCardObjectInDb($dave);
                $game->world->addCardToWorld($dave);

                $this->castSoulBlastHome($game, $dave, $target, $spell);

                Assert::same(['next'], $game->gamestate->transitions, 'no react');
                Assert::same(0, (int) $game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0), 'cleared');
            },

            'EventNightfallRefresh clears React Used' => function () {
                $game = $this->game();
                $dave = $this->putDave($game, 1, Game::LOCATION_TOWN_SQUARE);
                $react = $this->reactOf($dave);
                $react->Used = true;
                $game->updateCardObjectInDb($dave);
                $game->world->addCardToWorld($dave);

                $game->eventRows = [];
                $game->notify->messages = [];
                $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
                $game->world->runEvents(true);

                $dave = $game->getCardObjectFromDb($dave->Id);
                Assert::instanceOf(_24086::class, $dave, 'dave');
                Assert::false($this->reactOf($dave)->Used, 'refreshed');

                $usedNotifs = $game->notifsOfType('actionUsed');
                Assert::true($usedNotifs !== [], 'actionUsed notify on refresh');
                Assert::true(($usedNotifs[0]['args']['used'] ?? true) === false, 'used cleared');
                $reactProps = $dave->getReactsArray($game);
                Assert::true((bool) ($reactProps[0]['available'] ?? false), 'hover available');
            },

            'All-Draw flag forces Draw bullet type' => function () {
                $game = $this->game();
                $dave = $this->putDave($game, 1, Game::LOCATION_TOWN_SQUARE);
                Assert::same('Stud', $game->getEffectiveBulletType($dave), 'printed stud');

                $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 1);
                Assert::same('Draw', $game->getEffectiveBulletType($dave), 'forced draw');

                $bonuses = $game->calculatePosseBulletBonuses([$dave->Id], $dave->Id);
                Assert::same(0, $bonuses['stud'], 'no stud');
                Assert::same(1, $bonuses['draw'], 'dave bullets as draw');
            },

            'Clearing all-Draw re-notifies empty panel overrides' => function () {
                $game = $this->game();
                $dave = $this->putDave($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$dave->Id]));
                $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 1);
                $game->notify->messages = [];
                $game->notifyShootoutPanelBulletTypes();
                Assert::true(
                    (bool) ($game->notifsOfType('shootoutPanelBulletTypes')[0]['args']['all_draw_round'] ?? false),
                    'active'
                );

                $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 0);
                $game->notify->messages = [];
                $game->notifyShootoutPanelBulletTypes();
                $cleared = $game->notifsOfType('shootoutPanelBulletTypes');
                Assert::count(1, $cleared, 'clear notif');
                Assert::false((bool) ($cleared[0]['args']['all_draw_round'] ?? true), 'inactive');
                Assert::same([], $cleared[0]['args']['bullet_types'] ?? null, 'empty map');
            },

            'Emptying posse skips React and ends shootout' => function () {
                $game = $this->game();
                $dave = $this->putDave($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $dave);
                $this->setupShootout($game, $dave, $target);
                $this->seedPull($game, 1, 7);

                $this->actionOf($spell)->resolveConfirmTarget($game, $target->Id);

                Assert::same(['end'], $game->gamestate->transitions, 'end');
                Assert::same(0, (int) $game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0), 'no react');
            },

            'Failed cast still offers React' => function () {
                $game = $this->game();
                $dave = $this->putDave($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $dave);
                $this->setupShootout($game, $dave, $target);
                // grit 8; pull 1 + 1 = 2 → fail
                $this->seedPull($game, 1, 1);

                $this->actionOf($spell)->resolveConfirmTarget($game, $target->Id);

                Assert::same(['24086'], $game->gamestate->transitions, 'react on fail');
                Assert::same($spell->Id, (int) $game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_HEX_ID, 0), 'hex');
            },
        ];
    }
}
