<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_highNoon24117;
use Bga\Games\doomtown\States\dt2\State_highNoon24117Dude;
use Bga\Games\doomtown\States\dt2\State_highNoon24117Inventor;
use Bga\Games\doomtown\States\dt2\State_highNoon24117Joker;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\dt2\_24117;
use Bga\Games\doomtown\cards\dt2\actions\Action_24117;

/**
 * Long Strides Ranch (_24117):
 * - Continuous +2 production while controlling at least two Horses.
 * - Controller Noon, Boot: Attach a Horse from your hand to your dude,
 *   reducing its cost by 2 (a Gadget still needs to be invented.)
 */
final class _24117_Test extends TestCase
{
    public function name(): string
    {
        return '_24117 Long Strides Ranch';
    }

    private function makeGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            10 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            20 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 10);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->activePlayerId = 10;
        $game->currentPlayerId = 10;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        $game->players[10]['player_stash'] = 5;
        $game->players[20]['player_stash'] = 5;

        return $game;
    }

    private function putDeed(FrameworkActionsGame $game, int $controllerId): _24117
    {
        $oot = $game->getPlayerOutOfTownName($controllerId);
        $deed = $game->createCardInLocation('24117', $oot, $controllerId, $controllerId);
        Assert::true($deed instanceof _24117, 'Long Strides Ranch created');
        $game->moveCard($deed->Id, $oot, 1, $deed);
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    private function putDude(FrameworkActionsGame $game, int $controllerId, string $location, string $code = '24095'): Dude
    {
        $dude = $game->createCardInLocation($code, $location, $controllerId, $controllerId);
        Assert::true($dude instanceof Dude, 'dude created');
        $game->moveCard($dude->Id, $location, 1, $dude);
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function putCardInHand(FrameworkActionsGame $game, int $playerId, string $code): Goods
    {
        $hand = $game->getPlayerHandName($playerId);
        $card = $game->createCardInLocation($code, $hand, $playerId, $playerId);
        Assert::true($card instanceof Goods, 'goods created in hand');
        $game->moveCard($card->Id, $hand, 1, $card);
        $game->updateCardObjectInDb($card);
        $game->world->addCardToWorld($card);

        return $card;
    }

    private function putCardOnTopOfDeck(FrameworkActionsGame $game, int $playerId, string $code): Card
    {
        $deck = $game->getPlayerDeckName($playerId);
        $card = $game->createCardInLocation($code, $deck, $playerId, $playerId);
        $order = (int) $game->cards->countCardsInLocation($deck) + 10;
        $game->moveCard($card->Id, $deck, $order, $card);
        $game->updateCardObjectInDb($card);
        $game->world->addCardToWorld($card);

        return $card;
    }

    public function tests(): array
    {
        return [
            'Printed stats, keywords, and property array' => function () {
                $game = $this->makeGame();
                $deed = $this->putDeed($game, 10);

                Assert::same(3, $deed->Cost, 'Cost 3');
                Assert::same(0, $deed->Control, 'Control 0');
                Assert::same(1, $deed->Production, 'Production 1');
                Assert::same(1, $deed->ModifiedProduction, 'ModifiedProduction 1');
                Assert::true($deed->hasKeyword('Private'), 'Private');
                Assert::true($deed->hasKeyword('Ranch'), 'Ranch');
                Assert::true($deed->hasKeyword('Out of Town'), 'Out of Town');

                $props = $deed->getPropertyArray($game);
                Assert::true(is_array($props['actions'] ?? null) && count($props['actions']) === 1, 'exposes 1 action');
                Assert::true($props['actions'][0]['available'] === true, 'action available');
            },

            'Continuous +2 production at 2+ controlled Horses, controller flip, and leave-play' => function () {
                $game = $this->makeGame();
                $deed = $this->putDeed($game, 10);
                $aliceDude1 = $this->putDude($game, 10, $game->getPlayerHomeName(10));
                $aliceDude2 = $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE);
                $bobDude = $this->putDude($game, 20, $game->getPlayerHomeName(20));

                $h1 = $this->putCardInHand($game, 10, '24155');
                $h2 = $this->putCardInHand($game, 10, '24155');
                $bobHorse = $this->putCardInHand($game, 20, '24155');

                // 1 Horse for Alice + 1 Horse for Bob → still only 1 controlled by Alice.
                $game->attachGoodsToDude($h1, $aliceDude1, 10);
                $game->attachGoodsToDude($bobHorse, $bobDude, 20);
                $deed = $game->getCardObjectFromDb($deed->Id);
                Assert::same(1, $deed->ModifiedProduction, '1 controlled Horse → no bonus');

                // 2nd Horse for Alice → +2 production (1 → 3) + deedProductionChanged notify.
                $game->notify->messages = [];
                $game->attachGoodsToDude($h2, $aliceDude2, 10);
                $deed = $game->getCardObjectFromDb($deed->Id);
                Assert::same(3, $deed->ModifiedProduction, '2 controlled Horses → +2 production');
                $prodNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $n) => $n['type'] === 'deedProductionChanged'
                ));
                Assert::same(1, count($prodNotifs), '1 deedProductionChanged notify on gain');

                // Bob moves a dude with influence onto Long Strides Ranch and flips control → drops to 1.
                $deedSeat = $game->getDeedLocationName($deed->Id);
                $bobContester = $this->putDude($game, 20, $deedSeat);
                $bobContester->ModifiedInfluence = 2;
                $game->updateCardObjectInDb($bobContester);
                $game->notify->messages = [];
                $flipped = $game->applyDeedControlCheck($deed->Id);
                Assert::true($flipped, 'Bob takes control of deed');
                $deed = $game->getCardObjectFromDb($deed->Id);
                Assert::same(20, (int) $deed->ControllerId, 'controller is Bob');
                Assert::same(1, $deed->ModifiedProduction, 'Bob has only 1 Horse → bonus lost on flip');

                // Remove Bob's contester → Alice regains control → bonus returns (3).
                $game->moveCard($bobContester->Id, $game->getPlayerHomeName(20), 1, $bobContester);
                $game->applyDeedControlCheck($deed->Id);
                $deed = $game->getCardObjectFromDb($deed->Id);
                Assert::same(10, (int) $deed->ControllerId, 'Alice regains control');
                Assert::same(3, $deed->ModifiedProduction, 'Alice has 2 Horses → bonus restored');

                // Discard 1 of Alice's Horses from play → drops back to 1.
                $game->notify->messages = [];
                $game->world->queueEvent(
                    EventFactory::createCardDiscardedFromPlayEvent(10, $h2->Id, $h2->Location, 0)
                );
                $game->world->runEvents(true);
                $deed = $game->getCardObjectFromDb($deed->Id);
                Assert::same(1, $deed->ModifiedProduction, 'back to 1 Horse → bonus lost');
                $prodNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $n) => $n['type'] === 'deedProductionChanged'
                ));
                Assert::same(1, count($prodNotifs), '1 deedProductionChanged notify on loss');
            },

            'Availability gates on unbooted, controller, Horse, and Mad Scientist for Gadgets' => function () {
                $game = $this->makeGame();
                $deed = $this->putDeed($game, 10);
                $action = $deed->getActions()[0];
                Assert::true($action instanceof Action_24117, 'Action_24117');

                // No dudes, no Horses → unavailable.
                Assert::false($action->isAvailableToPlayer(10, $game), 'no dude / no horse');

                $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE);
                // Only a Gadget Horse (_24167) in hand, no Mad Scientist → unavailable.
                $this->putCardInHand($game, 10, '24167');
                Assert::false($action->isAvailableToPlayer(10, $game), 'Gadget Horse without Mad Scientist → unavailable');

                // Unbooted Mad Scientist in Town Square (uncontrolled location) → available!
                // DT2e p. 29 (Inventing via Card Effect): inventor can be at any location
                // allowed by the card and does not need to control that location.
                $madSciTown = $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE, '24027');
                Assert::true($action->isAvailableToPlayer(10, $game), 'Gadget Horse with unbooted Mad Scientist in Town Square → available');

                // Boot the Mad Scientist → unavailable again for Gadget Horse.
                $madSciTown->Booted = true;
                $game->updateCardObjectInDb($madSciTown);
                Assert::false($action->isAvailableToPlayer(10, $game), 'Gadget Horse with booted Mad Scientist → unavailable');

                // Add non-Gadget Mustang (_24155, Cost 2) with 0 Ghost Rock → available (2 - 2 = 0).
                $game->players[10]['player_stash'] = 0;
                $this->putCardInHand($game, 10, '24155');
                Assert::true($action->isAvailableToPlayer(10, $game), 'Mustang at 0 GR → available');
                Assert::false($action->isAvailableToPlayer(20, $game), 'wrong controller → unavailable');

                // Booted deed → unavailable.
                $deed->Booted = true;
                $game->updateCardObjectInDb($deed);
                Assert::false($action->isAvailableToPlayer(10, $game), 'booted deed → unavailable');
            },

            'Actin discovery transitions to 24117' => function () {
                $game = $this->makeGame();
                $deed = $this->putDeed($game, 10);
                $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE);
                $this->putCardInHand($game, 10, '24155');

                $action = $deed->getActions()[0];
                $game->actHighNoonActinChosen($action->Id);

                Assert::same('24117', end($game->gamestate->transitions), 'Actin transitions to 24117');
            },

            'Two-step non-Gadget flow: step 1 stashes without booting, Back clears, rejects invalid picks' => function () {
                $game = $this->makeGame();
                $deed = $this->putDeed($game, 10);
                $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE);
                $bobDude = $this->putDude($game, 20, $game->getPlayerHomeName(20));
                $horse = $this->putCardInHand($game, 10, '24155');
                $gadgetHorse = $this->putCardInHand($game, 10, '24167');

                $action = $deed->getActions()[0];

                // Reject Gadget Horse when no Mad Scientist is in play.
                Assert::throws(
                    fn() => $action->resolveSelectHorse($game, $gadgetHorse->Id),
                    'Mad Scientist',
                    'Gadget Horse without Mad Scientist rejected'
                );

                // Step 1 stashes Horse, does NOT boot deed.
                $action->resolveSelectHorse($game, $horse->Id);
                Assert::same('dude', end($game->gamestate->transitions), 'transitions to dude step');
                $reloaded = $game->getCardObjectFromDb($deed->Id);
                Assert::same($horse->Id, $reloaded->SelectedHorseId, 'SelectedHorseId stashed');
                Assert::false($reloaded->Booted, 'not booted on step 1');

                // Reject opponent dude on step 2.
                Assert::throws(
                    fn() => $action->resolveAttachHorse($game, $bobDude->Id),
                    'your Dudes',
                    'opponent dude rejected'
                );

                // Back from step 2 clears stash without booting.
                $action->clearSelectedHorse($game);
                $reloaded = $game->getCardObjectFromDb($deed->Id);
                Assert::same(0, $reloaded->SelectedHorseId, 'SelectedHorseId cleared on Back');
                Assert::false($reloaded->Booted, 'still unbooted after Back');
            },

            'Non-Gadget resolve boots deed, marks Used, attaches Horse at -2 cost, Nightfall refreshes' => function () {
                $game = $this->makeGame();
                $game->players[10]['player_stash'] = 3;
                $deed = $this->putDeed($game, 10);
                // Dude in Town Square (not a controlled location) — still legal for "your dude".
                $dude = $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE);
                $horse = $this->putCardInHand($game, 10, '24155'); // Cost 2 → 0

                $action = $deed->getActions()[0];
                $action->resolveSelectHorse($game, $horse->Id);
                $game->notify->messages = [];
                $action->resolveAttachHorse($game, $dude->Id);

                $reloadedDeed = $game->getCardObjectFromDb($deed->Id);
                $reloadedHorse = $game->getCardObjectFromDb($horse->Id);
                Assert::true($reloadedDeed->Booted, 'deed booted');
                Assert::same($game->getDudeAttachmentLocationName($dude->Id), $reloadedHorse->Location, 'Horse attached to dude');
                Assert::same(3, (int) $game->players[10]['player_stash'], 'Cost 2 - 2 = 0 paid');

                $bootNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $n) => $n['type'] === 'cardBooted'
                ));
                Assert::same(1, count($bootNotifs), 'exactly 1 cardBooted notify');

                $usedNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $n) => $n['type'] === 'actionUsed' && ($n['args']['used'] ?? false) === true
                ));
                Assert::same(1, count($usedNotifs), 'actionUsed notify emitted');

                $attachNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $n) => $n['type'] === 'attachGoods'
                ));
                Assert::same(1, count($attachNotifs), 'attachGoods notify emitted');

                $props = $reloadedDeed->getPropertyArray($game);
                Assert::false($props['actions'][0]['available'], 'hover shows Used');

                // Nightfall refresh clears Used.
                $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(10));
                $game->world->runEvents(true);
                $afterNightfall = $game->getCardObjectFromDb($deed->Id);
                $afterProps = $afterNightfall->getPropertyArray($game);
                Assert::true($afterProps['actions'][0]['available'], 'Nightfall clears Used');
            },

            'Gadget Horse invention: successful skill pull boots deed + Mad Scientist and attaches to chosen dude' => function () {
                $game = $this->makeGame();
                $deed = $this->putDeed($game, 10);
                // Recipient dude at Home, unbooted Mad Scientist in Town Square (uncontrolled location).
                // DT2e p. 29 (Inventing via Card Effect): inventor can be at any location allowed by
                // the card without controlling it, and a Gadget goods need not attach to the inventor.
                $recipient = $this->putDude($game, 10, $game->getPlayerHomeName(10), '24095');
                $madSciTown = $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE, '24027'); // Mad Scientist 1
                $bootedMadSci = $this->putDude($game, 10, $game->getPlayerHomeName(10), '24027');
                $bootedMadSci->Booted = true;
                $game->updateCardObjectInDb($bootedMadSci);
                $gadgetHorse = $this->putCardInHand($game, 10, '24167'); // Gadget 5, Cost 1 → 0
                $pullCard = $this->putCardOnTopOfDeck($game, 10, '24155'); // Rank 5 → 5 + 1 = 6 >= 5

                $action = $deed->getActions()[0];
                $action->resolveSelectHorse($game, $gadgetHorse->Id);
                Assert::same('dude', end($game->gamestate->transitions), 'step 1 → dude');

                $action->resolveAttachHorse($game, $recipient->Id);
                Assert::same('inventor', end($game->gamestate->transitions), 'step 2 → inventor for Gadget');
                Assert::false($game->getCardObjectFromDb($deed->Id)->Booted, 'deed still unbooted before inventor pick');
                Assert::false($game->getCardObjectFromDb($madSciTown->Id)->Booted, 'Mad Scientist still unbooted');

                // Reject non-Mad Scientist and booted Mad Scientist as inventor.
                Assert::throws(
                    fn() => $action->resolveSelectInventor($game, $recipient->Id),
                    'Mad Scientist',
                    'non-Mad Scientist rejected as inventor'
                );
                Assert::throws(
                    fn() => $action->resolveSelectInventor($game, $bootedMadSci->Id),
                    'Mad Scientist',
                    'booted Mad Scientist rejected as inventor'
                );

                // Pick Mad Scientist in Town Square → boots deed + Mad Scientist, pulls Rank 5, succeeds, attaches to recipient.
                $game->notify->messages = [];
                $action->resolveSelectInventor($game, $madSciTown->Id);

                Assert::true($game->getCardObjectFromDb($deed->Id)->Booted, 'deed booted');
                Assert::true($game->getCardObjectFromDb($madSciTown->Id)->Booted, 'Mad Scientist booted');
                Assert::same(
                    $game->getDudeAttachmentLocationName($recipient->Id),
                    $game->getCardObjectFromDb($gadgetHorse->Id)->Location,
                    'Gadget Horse attached to recipient (not inventor)'
                );
                Assert::same(
                    $game->getPlayerDiscardName(10),
                    $game->getCardObjectFromDb($pullCard->Id)->Location,
                    'pulled card discarded'
                );

                $types = array_column($game->notify->messages, 'type');
                Assert::true(in_array('cardPulled', $types, true), 'cardPulled logged');
                Assert::true(in_array('attachGoods', $types, true), 'attachGoods emitted');
                Assert::false($game->getCardObjectFromDb($deed->Id)->getPropertyArray($game)['actions'][0]['available'], 'marked Used');

                $neededIdx = null;
                $pulledIdx = null;
                foreach ($game->notify->messages as $idx => $n) {
                    if ($n['type'] === 'message' && array_key_exists('needed_pull', $n['args'] ?? [])) {
                        $neededIdx = $idx;
                    }
                    if ($n['type'] === 'cardPulled') {
                        $pulledIdx = $idx;
                    }
                }
                Assert::true($neededIdx !== null && $pulledIdx !== null, 'needed_pull and cardPulled both logged');
                Assert::true($neededIdx < $pulledIdx, 'needed_pull logged BEFORE cardPulled');
                Assert::same(4, $game->notify->messages[$neededIdx]['args']['needed_pull'], 'Gadget 5 - Mad Scientist 1 = needed pull 4+');
                Assert::same(5, $game->notify->messages[$neededIdx]['args']['difficulty'], 'difficulty 5');
                Assert::true(
                    str_contains((string) $game->notify->messages[$neededIdx]['message'], '${needed_pull}'),
                    'log message includes needed_pull placeholder'
                );
            },

            'Gadget Horse invention: failed skill pull discards Gadget from hand while keeping costs paid' => function () {
                $game = $this->makeGame();
                $deed = $this->putDeed($game, 10);
                $recipient = $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE, '24095');
                $madSci = $this->putDude($game, 10, $game->getPlayerHomeName(10), '24027'); // Mad Scientist 1
                $gadgetHorse = $this->putCardInHand($game, 10, '24167'); // Gadget 5
                $pullCard = $this->putCardOnTopOfDeck($game, 10, '24216'); // Rank 2 → 2 + 1 = 3 < 5 (fail)

                $action = $deed->getActions()[0];
                $action->resolveSelectHorse($game, $gadgetHorse->Id);
                $action->resolveAttachHorse($game, $recipient->Id);

                $game->notify->messages = [];
                $action->resolveSelectInventor($game, $madSci->Id);

                Assert::true($game->getCardObjectFromDb($deed->Id)->Booted, 'deed booted on fail');
                Assert::true($game->getCardObjectFromDb($madSci->Id)->Booted, 'Mad Scientist booted on fail');
                Assert::same(
                    $game->getPlayerDiscardName(10),
                    $game->getCardObjectFromDb($gadgetHorse->Id)->Location,
                    'failed Gadget discarded from hand'
                );
                Assert::same(
                    $game->getPlayerDiscardName(10),
                    $game->getCardObjectFromDb($pullCard->Id)->Location,
                    'pulled card discarded'
                );

                $types = array_column($game->notify->messages, 'type');
                Assert::true(in_array('cardPulled', $types, true), 'cardPulled logged');
                Assert::true(in_array('cardDiscardedFromHand', $types, true), 'cardDiscardedFromHand emitted');
                Assert::false(in_array('attachGoods', $types, true), 'not attached on failure');
                Assert::false($game->getCardObjectFromDb($deed->Id)->getPropertyArray($game)['actions'][0]['available'], 'still marked Used on failure');
            },

            'Gadget Horse invention: Joker pull transitions to joker state, aces Joker, and attaches on success' => function () {
                $game = $this->makeGame();
                $deed = $this->putDeed($game, 10);
                $recipient = $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE, '24095');
                $madSci = $this->putDude($game, 10, $game->getPlayerHomeName(10), '24027'); // Mad Scientist 1
                $gadgetHorse = $this->putCardInHand($game, 10, '24167'); // Gadget 5
                $joker = $this->putCardOnTopOfDeck($game, 10, '24258'); // Joker

                $action = $deed->getActions()[0];
                $action->resolveSelectHorse($game, $gadgetHorse->Id);
                $action->resolveAttachHorse($game, $recipient->Id);
                $game->notify->messages = [];
                $action->resolveSelectInventor($game, $madSci->Id);

                Assert::same('joker', end($game->gamestate->transitions), 'Joker pull transitions to joker step');
                Assert::same($joker->Id, (int) $game->globals->get(Game::PULL_CARD_ID, 0), 'PULL_CARD_ID stashed');

                // Needed pull value must already be in the game log BEFORE the Joker is pulled/chosen.
                $jokerNeededIdx = null;
                $jokerPulledIdx = null;
                foreach ($game->notify->messages as $idx => $n) {
                    if ($n['type'] === 'message' && array_key_exists('needed_pull', $n['args'] ?? [])) {
                        $jokerNeededIdx = $idx;
                    }
                    if ($n['type'] === 'cardPulled') {
                        $jokerPulledIdx = $idx;
                    }
                }
                Assert::true($jokerNeededIdx !== null && $jokerPulledIdx !== null, 'needed_pull and cardPulled logged before joker choice');
                Assert::true($jokerNeededIdx < $jokerPulledIdx, 'needed_pull logged BEFORE Joker pull');
                Assert::same(4, $game->notify->messages[$jokerNeededIdx]['args']['needed_pull'], 'needed_pull = 4 shown before choosing Joker value');

                // Reload action from DB (just like State_highNoon24117Joker::findAction does).
                $reloadedDeed = $game->getCardObjectFromDb($deed->Id);
                $reloadedAction = $reloadedDeed->getActions()[0];
                $game->notify->messages = [];
                $reloadedAction->resolveJokerValue($game, 6); // 6 + 1 = 7 >= 5

                Assert::same(
                    $game->getPlayerBootHillName(10),
                    $game->getCardObjectFromDb($joker->Id)->Location,
                    'Joker aced to Boot Hill after pull'
                );
                Assert::same(
                    $game->getDudeAttachmentLocationName($recipient->Id),
                    $game->getCardObjectFromDb($gadgetHorse->Id)->Location,
                    'Gadget Horse attached after Joker value chosen'
                );
                Assert::same(0, (int) $game->globals->get(Game::PULL_CARD_ID, 0), 'PULL_CARD_ID cleared');
            },

            'State_highNoon24117* getArgs() returns per-player private hand/horseIds and valid step args' => function () {
                $game = $this->makeGame();
                $deed = $this->putDeed($game, 10);
                $recipient = $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE, '24095');
                $madSci = $this->putDude($game, 10, $game->getPlayerHomeName(10), '24027');
                $aliceHorse = $this->putCardInHand($game, 10, '24167'); // Gadget 5 Horse
                $bobHorse = $this->putCardInHand($game, 20, '24155');
                $action = $deed->getActions()[0];
                $game->globals->set(Game::CHOSEN_ACTION, $action->Id);

                // Step 1: getArgs() must use getCardPropertiesInPlayerHand under _private (no public hand).
                $step1Args = (new State_highNoon24117($game))->getArgs();
                Assert::false(array_key_exists('hand', $step1Args), 'hand is not leaked in public args');
                Assert::same($deed->Id, (int) ($step1Args['deedId'] ?? 0), 'step 1 deedId');
                Assert::same([$aliceHorse->Id], $step1Args['_private'][10]['horseIds'] ?? null, 'active player gets horseIds');
                Assert::same([], $step1Args['_private'][20]['horseIds'] ?? null, 'opponent gets empty horseIds');
                Assert::same(1, count($step1Args['_private'][10]['hand'] ?? []), 'active player gets own hand');
                Assert::same($aliceHorse->Id, (int) ($step1Args['_private'][10]['hand'][0]['id'] ?? 0), 'active player hand card');
                Assert::same(1, count($step1Args['_private'][20]['hand'] ?? []), 'opponent gets own hand');
                Assert::same($bobHorse->Id, (int) ($step1Args['_private'][20]['hand'][0]['id'] ?? 0), 'opponent hand card');

                // Step 2: Dude pick args.
                $action->resolveSelectHorse($game, $aliceHorse->Id);
                $step2Args = (new State_highNoon24117Dude($game))->getArgs();
                Assert::same($aliceHorse->Id, (int) ($step2Args['selectedHorseId'] ?? 0), 'step 2 selectedHorseId');
                Assert::true(in_array($recipient->Id, $step2Args['actinDudeIds'] ?? [], true), 'step 2 includes recipient');

                // Step 3: Inventor pick args.
                $action->resolveAttachHorse($game, $recipient->Id);
                $step3Args = (new State_highNoon24117Inventor($game))->getArgs();
                Assert::same($recipient->Id, (int) ($step3Args['targetDudeId'] ?? 0), 'step 3 targetDudeId');
                Assert::same([$madSci->Id], $step3Args['actinDudeIds'] ?? null, 'step 3 includes Mad Scientist');

                // Step 4: Joker pull args.
                $joker = $this->putCardOnTopOfDeck($game, 10, '24258');
                $action->resolveSelectInventor($game, $madSci->Id);
                $step4Args = (new State_highNoon24117Joker($game))->getArgs();
                Assert::same($joker->Id, (int) ($step4Args['pullCardId'] ?? 0), 'step 4 pullCardId');
                Assert::same(5, (int) ($step4Args['difficulty'] ?? 0), 'step 4 Gadget difficulty');
            },
        ];
    }
}
