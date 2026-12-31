<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_cheatinResolution24240;
use Bga\Games\doomtown\States\dt2\State_cheatinResolution24240Pay;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\dt2\_24240;
use Bga\Games\doomtown\cards\dt2\actions\Action_24240;

/**
 * This'll Hurt in the Mornin' (_24240) — Cheatin' Resolution: discard 1–2 cards
 * from an opponent's cheatin' hand, replace them, then if the caster's hand is
 * legal the opponent pays 1 Ghost Rock or aces each discarded card.
 */
final class _24240_Test extends TestCase
{
    public function name(): string
    {
        return 'dt2/_24240 (This\'ll Hurt in the Mornin\')';
    }

    public function tests(): array
    {
        return [
            'printed stats match card art' => fn () => $this->testPrintedStats(),
            'listed in both Cheatin Resolution windows' => fn () => $this->testListedInCheatinWindows(),
            'availability requires a cheatin opponent hand' => fn () => $this->testAvailabilityGates(),
            'Gamblin legal caster discards two and opponent pays then aces' => fn () => $this->testGamblinLegalPayAndAce(),
            'Gamblin cheatin caster skips pay-or-ace' => fn () => $this->testGamblinCheatinCasterSkipsPay(),
            'Shootout legal caster discards one and opponent aces' => fn () => $this->testShootoutLegalAce(),
            'zero stash cannot pay' => fn () => $this->testZeroStashCannotPay(),
            'pay and ace choices are explained in the log' => fn () => $this->testChoiceLog(),
            'forced ace at zero stash is explained in the log' => fn () => $this->testForcedAceLog(),
            'shared stash and ace helpers keep their default log' => fn () => $this->testDefaultHelperLogs(),
            'rejects illegal discard counts and cards' => fn () => $this->testRejectsIllegalDiscards(),
            'discard piles refresh after discard and ace' => fn () => $this->testDiscardPileSync(),
            'discard pile sync follows the card owner' => fn () => $this->testDiscardPileSyncFollowsOwner(),
            'reshuffled cards must be paid for and stay in the draw hand' => fn () => $this->testReshuffledMustPay(),
            'reshuffled cards are skipped when the opponent cannot pay' => fn () => $this->testReshuffledCannotPay(),
            'both discards happen before a reshuffle' => fn () => $this->testDiscardsBeforeReshuffle(),
            'reshuffled card settles around a normal choice' => fn () => $this->testReshuffledMixed(),
            'ace is rejected once the card left discard' => fn () => $this->testAceRejectedOutsideDiscard(),
        ];
    }

    private function testChoiceLog(): void
    {
        [$game, $oppHand] = $this->startGamblinWithEmptyDeck(5);
        $this->seedDeckCards($game, 2, 2);
        $source = $game->getCardObjectFromDb(Action_24240::readContext($game)['cardId']);
        (new State_cheatinResolution24240($game))->actConfirm24240($oppHand[0]->Id . ',' . $oppHand[1]->Id);
        $game->notify->messages = [];

        $pay = new State_cheatinResolution24240Pay($game);
        $pay->actPay24240();
        $stash = $game->notifsOfType('stash');
        Assert::same(2, count($stash), 'payer and receiver stash updates');
        Assert::contains('pays ${amount} Ghost Rock to ${player_name2} instead of acing ${card_inject_code}', $stash[0]['message'], 'payment explained');
        Assert::contains('discard pile', $stash[0]['message'], 'card fate logged');
        Assert::same('Bob', $stash[0]['args']['player_name'], 'payer');
        Assert::same('Alice', $stash[0]['args']['player_name2'], 'receiver');
        Assert::same($oppHand[0]->getInjectCode(), $stash[0]['args']['card_inject_code'], 'card paid for');
        Assert::same($source->getInjectCode(), $stash[0]['args']['source_inject_code'], 'source card');
        Assert::same($oppHand[0]->Id, (int) $stash[0]['args']['card']['id'], 'hover props');
        Assert::same(4, $stash[0]['args']['stash'], 'payer stash still synced');
        Assert::false(isset($stash[0]['args']['card_id']), 'no ghost rock flight from the card');
        Assert::same(6, $stash[1]['args']['stash'], 'receiver stash still synced');

        $pay->actAce24240();
        $aced = $game->notifsOfType('cardAced');
        Assert::same(1, count($aced), 'one ace line');
        Assert::contains('instead of paying 1 Ghost Rock to ${player_name2}', $aced[0]['message'], 'ace explained');
        Assert::contains('Boot Hill', $aced[0]['message'], 'destination logged');
        Assert::same('Bob', $aced[0]['args']['player_name'], 'chooser');
        Assert::same('Alice', $aced[0]['args']['player_name2'], 'caster');
        Assert::same($oppHand[1]->getInjectCode(), $aced[0]['args']['card_inject_code'], 'card aced');
        Assert::same($source->getInjectCode(), $aced[0]['args']['source_inject_code'], 'source card');
        Assert::same($source->Id, (int) $aced[0]['args']['source']['id'], 'source hover props');
    }

    private function testForcedAceLog(): void
    {
        [$game, $oppHand] = $this->startGamblinWithEmptyDeck(0);
        $this->seedDeckCards($game, 2, 1);
        (new State_cheatinResolution24240($game))->actConfirm24240((string) $oppHand[0]->Id);
        $game->notify->messages = [];

        $pay = new State_cheatinResolution24240Pay($game);
        $this->assertThrows(fn () => $pay->actPay24240(), 'pay rejected');
        Assert::same([], $game->notify->messages, 'rejected choice logs nothing');

        $pay->actAce24240();
        $aced = $game->notifsOfType('cardAced')[0];
        Assert::contains('has no Ghost Rock to pay ${player_name2} and must ace ${card_inject_code}', $aced['message'], 'forced ace explained');
        Assert::same('Alice', $aced['args']['player_name2'], 'caster');
        Assert::same($oppHand[0]->getInjectCode(), $aced['args']['card_inject_code'], 'card aced');
    }

    private function testDefaultHelperLogs(): void
    {
        $game = $this->makeGamblinGame();
        $game->removeGhostRockFromPlayerStash(1, 1);
        $stash = $game->notifsOfType('stash')[0];
        Assert::same('${player_name} pays ${amount} Ghost Rock (Stash: ${stash})', $stash['message'], 'default stash log');

        $card = $game->createCardInLocation('24153', Game::LOCATION_TOWN_SQUARE, 1, 1);
        $game->aceCardFromPlay($card, 1);
        Assert::same('${player_name} aces ${card_inject_code}', $game->notifsOfType('cardAced')[0]['message'], 'default ace log');

        $other = $game->createCardInLocation('24153', Game::LOCATION_TOWN_SQUARE, 1, 1);
        $game->aceCardFromPlay($other, 1, 'custom', ['owner_id' => 2]);
        Assert::same(1, $game->notifsOfType('cardAced')[1]['args']['owner_id'], 'extra args cannot override the payload');
    }

    private function testReshuffledMustPay(): void
    {
        [$game, $oppHand] = $this->startGamblinWithEmptyDeck(5);
        $ids = [$oppHand[0]->Id, $oppHand[1]->Id];
        (new State_cheatinResolution24240($game))->actConfirm24240(implode(',', $ids));

        Assert::same(3, $game->getPlayerStash(2), 'paid for both');
        Assert::same(7, $game->getPlayerStash(1), 'caster received both');
        foreach ($ids as $id) {
            Assert::same($game->getPlayerGamblingHandName(2), $game->getCardObjectFromDb($id)->Location, 'redrawn card stays');
        }
        Assert::same([], $game->notifsOfType('cardAced'), 'nothing aced');
        Assert::same('next_gamblin', end($game->gamestate->transitions), 'no choice to offer');
        Assert::same(2, (int) $game->getActivePlayerId(), 'turn order advances from the caster');
    }

    private function testReshuffledCannotPay(): void
    {
        [$game, $oppHand] = $this->startGamblinWithEmptyDeck(1);
        $ids = [$oppHand[0]->Id, $oppHand[1]->Id];
        (new State_cheatinResolution24240($game))->actConfirm24240(implode(',', $ids));

        Assert::same(0, $game->getPlayerStash(2), 'paid the only Ghost Rock');
        Assert::same(6, $game->getPlayerStash(1), 'caster received one');
        Assert::same(5, count($game->getCardPropertiesInGamblingHand(2)), 'hand stays five cards');
        Assert::same([], $game->notifsOfType('cardAced'), 'nothing aced');
        Assert::same('next_gamblin', end($game->gamestate->transitions), 'continues');
    }

    private function testDiscardsBeforeReshuffle(): void
    {
        [$game, $oppHand] = $this->startGamblinWithEmptyDeck(5);
        $this->seedDeckCards($game, 2, 1);
        $ids = [$oppHand[0]->Id, $oppHand[1]->Id];
        (new State_cheatinResolution24240($game))->actConfirm24240(implode(',', $ids));

        foreach ($ids as $id) {
            Assert::true($game->getCardObjectFromDb($id)->Location !== $game->getPlayerDiscardName(2), 'reshuffled');
        }
        Assert::same(3, $game->getPlayerStash(2), 'card left in the deck is paid for too');

        $types = array_column($game->notify->messages, 'type');
        $shuffleAt = array_search('playerDiscardShuffled', $types, true);
        Assert::true($shuffleAt !== false, 'reshuffle logged');
        Assert::same(2, count(array_keys(array_slice($types, 0, $shuffleAt), 'cardsDiscarded', true)), 'discards logged first');
    }

    private function testReshuffledMixed(): void
    {
        foreach ([true, false] as $reshuffledFirst) {
            [$game, $oppHand] = $this->startGamblinWithEmptyDeck(5);
            $this->seedDeckCards($game, 1, 1);
            $kept = $oppHand[0];
            $kept->OwnerId = 1;
            $game->updateCardObjectInDb($kept);
            $lost = $oppHand[1]->Id;

            $ids = $reshuffledFirst ? [$lost, $kept->Id] : [$kept->Id, $lost];
            (new State_cheatinResolution24240($game))->actConfirm24240(implode(',', $ids));

            Assert::same('24240_pay', end($game->gamestate->transitions), 'choice offered for the kept card');
            $pay = new State_cheatinResolution24240Pay($game);
            Assert::same($kept->Id, (int) $pay->getArgs()['card']['id'], 'kept card is offered');
            $pay->actAce24240();

            Assert::same(4, $game->getPlayerStash(2), 'reshuffled card paid for');
            Assert::same($game->getPlayerBootHillName(1), $game->getCardObjectFromDb($kept->Id)->Location, 'kept card aced');
            Assert::same($game->getPlayerGamblingHandName(2), $game->getCardObjectFromDb($lost)->Location, 'redrawn card stays');
            Assert::same('next_gamblin', end($game->gamestate->transitions), 'done');
        }
    }

    private function testAceRejectedOutsideDiscard(): void
    {
        [$game, $oppHand] = $this->startGamblinWithEmptyDeck(5);
        $this->seedDeckCards($game, 2, 1);
        (new State_cheatinResolution24240($game))->actConfirm24240((string) $oppHand[0]->Id);
        $game->moveCard($oppHand[0]->Id, $game->getPlayerDeckName(2), 0);

        $this->assertThrows(fn () => (new State_cheatinResolution24240Pay($game))->actAce24240(), 'ace outside discard');
    }

    private function startGamblinWithEmptyDeck(int $opponentStash): array
    {
        $game = $this->makeGamblinGame();
        $this->seedHandCard($game, 1);
        $this->seedLegalDrawHand($game, 1);
        $oppHand = $this->seedCheatinDrawHand($game, 2);
        $game->players[2]['player_stash'] = $opponentStash;

        $actions = $game->getAvailableGamblinCheatinResolutionActionsForPlayer(1);
        $game->actGamblinCheatinResolutionChosen($actions[0]['action']->Id);

        return [$game, $oppHand];
    }

    private function testDiscardPileSync(): void
    {
        $game = $this->makeGamblinGame();
        $this->seedHandCard($game, 1);
        $this->seedLegalDrawHand($game, 1);
        $oppHand = $this->seedCheatinDrawHand($game, 2);
        $this->seedDeckCards($game, 2, 2);

        $actions = $game->getAvailableGamblinCheatinResolutionActionsForPlayer(1);
        $game->actGamblinCheatinResolutionChosen($actions[0]['action']->Id);
        $ids = [$oppHand[0]->Id, $oppHand[1]->Id];
        (new State_cheatinResolution24240($game))->actConfirm24240(implode(',', $ids));

        $replaced = $game->notifsOfType('drawHandCardsReplaced');
        Assert::same(1, count($replaced), 'one replacement notify');
        Assert::same([2], array_keys($replaced[0]['args']['discards']), 'only the affected pile');
        Assert::same($ids, $this->sortedIds($replaced[0]['args']['discards'][2]), 'both discards synced');

        $pay = new State_cheatinResolution24240Pay($game);
        $pay->actAce24240();
        $aced = $game->notifsOfType('cardAced');
        Assert::same([$ids[1]], $this->sortedIds($aced[0]['args']['discard']), 'aced card left the pile');
        $pay->actAce24240();
        $aced = $game->notifsOfType('cardAced');
        Assert::same([], $aced[1]['args']['discard'], 'empty pile still synced');

        $inPlay = $game->createCardInLocation('24153', Game::LOCATION_TOWN_SQUARE, 1, 1);
        $game->aceCardFromPlay($inPlay, 1);
        $aced = $game->notifsOfType('cardAced');
        Assert::false(array_key_exists('discard', $aced[2]['args']), 'ace from play sends no discard pile');
    }

    private function testDiscardPileSyncFollowsOwner(): void
    {
        $game = $this->makeGamblinGame();
        $this->seedHandCard($game, 1);
        $this->seedLegalDrawHand($game, 1);
        $oppHand = $this->seedCheatinDrawHand($game, 2);
        $this->seedDeckCards($game, 1, 1);
        $borrowed = $oppHand[0];
        $borrowed->OwnerId = 1;
        $game->updateCardObjectInDb($borrowed);

        $actions = $game->getAvailableGamblinCheatinResolutionActionsForPlayer(1);
        $game->actGamblinCheatinResolutionChosen($actions[0]['action']->Id);
        (new State_cheatinResolution24240($game))->actConfirm24240((string) $borrowed->Id);

        $discards = $game->notifsOfType('drawHandCardsReplaced')[0]['args']['discards'];
        Assert::same([1], array_keys($discards), 'owner pile synced');
        Assert::true(in_array($borrowed->Id, $this->sortedIds($discards[1]), true), 'card in owner pile');

        (new State_cheatinResolution24240Pay($game))->actAce24240();
        $aced = $game->notifsOfType('cardAced')[0]['args'];
        Assert::same(1, (int) $aced['owner_id'], 'ace names the owner');
        Assert::false(in_array($borrowed->Id, $this->sortedIds($aced['discard']), true), 'card left owner pile');
    }

    /**
     * @return list<int>
     */
    private function sortedIds(array $cards): array
    {
        $ids = array_map(static fn (array $c): int => (int) $c['id'], $cards);
        sort($ids);

        return $ids;
    }

    private function testPrintedStats(): void
    {
        $card = new _24240();
        Assert::same('24240', $card->Code, 'code');
        Assert::same('This\'ll Hurt in the Mornin\'', $card->Title, 'title');
        Assert::same(0, $card->Cost, 'cost');
        Assert::same('Clubs', $card->Suit, 'suit');
        Assert::same(8, $card->Rank, 'rank');
        Assert::same(2, $card->Quantity, 'quantity');
    }

    private function testListedInCheatinWindows(): void
    {
        $game = $this->makeGamblinGame();
        $this->seedHandCard($game, 1);
        $this->seedLegalDrawHand($game, 1);
        $this->seedCheatinDrawHand($game, 2);
        $this->seedDeckCards($game, 2, 2);

        $gamblin = $game->getAvailableGamblinCheatinResolutionActionsForPlayer(1);
        Assert::same(1, count($gamblin), 'listed in Gamblin Cheatin Resolution');
        Assert::instanceOf(Action_24240::class, $gamblin[0]['action'], 'action class');
        Assert::same([], $game->getAvailableNoonActionsForPlayer(1), 'not an Actin play');
        Assert::same([], $game->getAvailableShootoutActionsForPlayer(1), 'not a Shootout play');

        $shootout = $this->makeShootoutGame(true);
        $listed = $shootout->getAvailableResolutionActionsForPlayer(1);
        Assert::same(1, count($listed), 'listed in Shootout Resolution');

        $game->globals->set(Game::GAMBLIN_CHEATIN_PLAYERS, '[]');
        Assert::same([], $game->getAvailableGamblinCheatinResolutionActionsForPlayer(1), 'Gamblin scanner needs cheatin players');
    }

    private function testAvailabilityGates(): void
    {
        $game = $this->makeGamblinGame();
        $this->seedHandCard($game, 1);
        $this->seedLegalDrawHand($game, 1);
        $this->seedLegalDrawHand($game, 2);
        $game->globals->set(Game::GAMBLIN_CHEATIN_PLAYERS, '[]');
        Assert::same([], $game->getAvailableGamblinCheatinResolutionActionsForPlayer(1), 'legal opponent is not a target');

        $game->globals->set(Game::GAMBLIN_CHEATIN_PLAYERS, json_encode([2]));
        $this->clearGamblingHand($game, 2);
        $this->seedCheatinDrawHand($game, 2);
        Assert::same(1, count($game->getAvailableGamblinCheatinResolutionActionsForPlayer(1)), 'cheatin opponent is legal');

        $game->markCheatinResolutionUsedAgainst(2);
        Assert::same([], $game->getAvailableGamblinCheatinResolutionActionsForPlayer(1), 'one per cheatin player');
    }

    private function testGamblinLegalPayAndAce(): void
    {
        $game = $this->makeGamblinGame();
        $card = $this->seedHandCard($game, 1);
        $this->seedLegalDrawHand($game, 1);
        $oppHand = $this->seedCheatinDrawHand($game, 2);
        $replacements = $this->seedDeckCards($game, 2, 2);

        $actions = $game->getAvailableGamblinCheatinResolutionActionsForPlayer(1);
        $game->actGamblinCheatinResolutionChosen($actions[0]['action']->Id);

        $fresh = $game->getCardObjectFromDb($card->Id);
        Assert::same($game->getPlayerDiscardName(1), $fresh->Location, 'discarded on announce');
        Assert::true($game->hasCheatinResolutionBeenUsedAgainst(2), 'marked used against p2');
        Assert::same('24240', end($game->gamestate->transitions), 'caster picks cards');
        $usedFlags = array_map(
            fn (array $n) => (bool) ($n['args']['used'] ?? false),
            $game->notifsOfType('actionUsed')
        );
        Assert::same([true, false], $usedFlags, 'actionUsed true then false');

        $state = new State_cheatinResolution24240($game);
        $args = $state->getArgs();
        Assert::same(5, count($args['handCards']), 'revealed cheatin hand');

        $discardIds = [$oppHand[0]->Id, $oppHand[1]->Id];
        $state->actConfirm24240(implode(',', $discardIds));

        Assert::same(5, count($game->getCardPropertiesInGamblingHand(2)), 'hand stays five cards');
        foreach ($discardIds as $id) {
            Assert::same($game->getPlayerDiscardName(2), $game->getCardObjectFromDb($id)->Location, 'discarded from cheatin hand');
        }
        foreach ($replacements as $drawn) {
            Assert::same($game->getPlayerGamblingHandName(2), $game->getCardObjectFromDb($drawn->Id)->Location, 'replacement drawn');
        }
        Assert::same(2, (int) $game->getActivePlayerId(), 'legal caster: opponent chooses');
        Assert::same('24240_pay', end($game->gamestate->transitions), 'pay-or-ace state');

        $pay = new State_cheatinResolution24240Pay($game);
        $payArgs = $pay->getArgs();
        Assert::true((bool) $payArgs['canPay'], 'stash can pay');
        Assert::same(2, (int) $payArgs['remaining'], 'two cards pending');
        $pay->actPay24240();

        Assert::same(4, $game->getPlayerStash(2), 'opponent paid 1');
        Assert::same(6, $game->getPlayerStash(1), 'caster received 1');
        Assert::same($game->getPlayerDiscardName(2), $game->getCardObjectFromDb($discardIds[0])->Location, 'paid card stays discarded');
        Assert::same('stay', end($game->gamestate->transitions), 'second card still pending');

        $pay->actAce24240();
        Assert::same($game->getPlayerBootHillName(2), $game->getCardObjectFromDb($discardIds[1])->Location, 'second card aced');
        Assert::same('next_gamblin', end($game->gamestate->transitions), 'returns to Gamblin window');
        Assert::same(2, (int) $game->getActivePlayerId(), 'turn order advances from the caster');
    }

    private function testGamblinCheatinCasterSkipsPay(): void
    {
        $game = $this->makeGamblinGame();
        $this->seedHandCard($game, 1);
        $this->seedCheatinDrawHand($game, 1);
        $oppHand = $this->seedCheatinDrawHand($game, 2);
        $this->seedDeckCards($game, 2, 1);
        $game->globals->set(Game::GAMBLIN_CHEATIN_PLAYERS, json_encode([1, 2]));

        $actions = $game->getAvailableGamblinCheatinResolutionActionsForPlayer(1);
        Assert::same(1, count($actions), 'cheatin caster can still play');
        $game->actGamblinCheatinResolutionChosen($actions[0]['action']->Id);

        $state = new State_cheatinResolution24240($game);
        $state->actConfirm24240((string) $oppHand[0]->Id);

        Assert::same('next_gamblin', end($game->gamestate->transitions), 'returns without pay-or-ace');
        Assert::same(2, (int) $game->getActivePlayerId(), 'turn order advances from the caster');
        Assert::same(5, $game->getPlayerStash(2), 'no Ghost Rock paid');
    }

    private function testShootoutLegalAce(): void
    {
        $game = $this->makeShootoutGame(true);
        $oppHand = $game->getCardPropertiesInGamblingHand(2);
        $discardId = (int) $oppHand[0]['id'];

        $actions = $game->getAvailableResolutionActionsForPlayer(1);
        $game->actShootoutResolutionChosen($actions[0]['action']->Id);
        Assert::same('24240', end($game->gamestate->transitions), 'shootout caster picks');

        $state = new State_cheatinResolution24240($game);
        Assert::same('shootout', $state->getArgs()['mode'], 'shootout mode');
        $state->actConfirm24240((string) $discardId);

        Assert::same(2, (int) $game->getActivePlayerId(), 'opponent chooses');
        $pay = new State_cheatinResolution24240Pay($game);
        $pay->actAce24240();

        Assert::same($game->getPlayerBootHillName(2), $game->getCardObjectFromDb($discardId)->Location, 'discarded card aced');
        Assert::same('next', end($game->gamestate->transitions), 'returns to Shootout Resolution');
        Assert::same(2, (int) $game->getActivePlayerId(), 'turn order advances from the caster');
    }

    private function testZeroStashCannotPay(): void
    {
        $game = $this->makeGamblinGame();
        $this->seedHandCard($game, 1);
        $this->seedLegalDrawHand($game, 1);
        $oppHand = $this->seedCheatinDrawHand($game, 2);
        $this->seedDeckCards($game, 2, 1);
        $game->players[2]['player_stash'] = 0;

        $actions = $game->getAvailableGamblinCheatinResolutionActionsForPlayer(1);
        $game->actGamblinCheatinResolutionChosen($actions[0]['action']->Id);
        (new State_cheatinResolution24240($game))->actConfirm24240((string) $oppHand[0]->Id);

        $pay = new State_cheatinResolution24240Pay($game);
        Assert::false((bool) $pay->getArgs()['canPay'], '0 stash cannot pay');

        $threw = false;
        try {
            $pay->actPay24240();
        } catch (UserException $e) {
            $threw = true;
        }
        Assert::true($threw, 'pay rejected at 0 stash');

        $pay->actAce24240();
        Assert::same($game->getPlayerBootHillName(2), $game->getCardObjectFromDb($oppHand[0]->Id)->Location, 'must ace');
    }

    private function testRejectsIllegalDiscards(): void
    {
        $game = $this->makeGamblinGame();
        $this->seedHandCard($game, 1);
        $ownHand = $this->seedLegalDrawHand($game, 1);
        $oppHand = $this->seedCheatinDrawHand($game, 2);
        $this->seedDeckCards($game, 2, 3);

        $actions = $game->getAvailableGamblinCheatinResolutionActionsForPlayer(1);
        $game->actGamblinCheatinResolutionChosen($actions[0]['action']->Id);
        $state = new State_cheatinResolution24240($game);

        $this->assertThrows(fn () => $state->actConfirm24240(''), 'empty pick');
        $this->assertThrows(
            fn () => $state->actConfirm24240(implode(',', [$oppHand[0]->Id, $oppHand[1]->Id, $oppHand[2]->Id])),
            'three cards'
        );
        $this->assertThrows(fn () => $state->actConfirm24240((string) $ownHand[0]->Id), 'own hand card');
    }

    private function makeGamblinGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::SHOOTOUT_LOCATION, '');
        $game->globals->set(Game::GAMBLIN_CHEATIN_PLAYERS, json_encode([2]));
        $game->globals->set(Game::CHEATIN_RESOLUTION_CONTEXT, '');
        $game->clearShootoutCheatinResolutions();
        $game->gamestate->transitions = [];
        $game->notify->messages = [];

        return $game;
    }

    private function makeShootoutGame(bool $casterLegal): FrameworkActionsGame
    {
        $game = $this->makeGamblinGame();
        $this->seedHandCard($game, 1);
        if ($casterLegal) {
            $this->seedLegalDrawHand($game, 1);
        } else {
            $this->seedCheatinDrawHand($game, 1);
        }
        $this->seedCheatinDrawHand($game, 2);
        $this->seedDeckCards($game, 2, 2);
        $p1Dude = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 1, 1);
        $p2Dude = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 2, 2);
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LOCATION, Game::LOCATION_TOWN_SQUARE);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$p1Dude->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$p2Dude->Id]));
        $game->globals->set(Game::GAMBLIN_CHEATIN_PLAYERS, '[]');

        return $game;
    }

    private function seedHandCard(FrameworkActionsGame $game, int $ownerId): _24240
    {
        $card = $game->createCardInLocation('24240', $game->getPlayerHandName($ownerId), $ownerId, $ownerId);
        Assert::instanceOf(_24240::class, $card, 'hand card');

        return $card;
    }

    /**
     * @return list<\Bga\Games\doomtown\cards\Card>
     */
    private function seedLegalDrawHand(FrameworkActionsGame $game, int $playerId): array
    {
        $loc = $game->getPlayerGamblingHandName($playerId);
        $ranks = [2, 3, 4, 5, 7];
        $suits = ['Spades', 'Hearts', 'Diamonds', 'Clubs', 'Spades'];
        $cards = [];
        foreach ($ranks as $i => $rank) {
            $c = $game->createCardInLocation('24078', $loc, $playerId, $playerId);
            $c->Rank = $rank;
            $c->Suit = $suits[$i];
            $c->Value = $suits[$i] . $rank;
            $game->updateCardObjectInDb($c);
            $cards[] = $c;
        }

        return $cards;
    }

    /**
     * @return list<\Bga\Games\doomtown\cards\Card>
     */
    private function seedCheatinDrawHand(FrameworkActionsGame $game, int $playerId): array
    {
        $loc = $game->getPlayerGamblingHandName($playerId);
        $ranks = [5, 5, 4, 7, 9];
        $suits = ['Spades', 'Spades', 'Diamonds', 'Clubs', 'Hearts'];
        $cards = [];
        foreach ($ranks as $i => $rank) {
            $c = $game->createCardInLocation('24078', $loc, $playerId, $playerId);
            $c->Rank = $rank;
            $c->Suit = $suits[$i];
            $c->Value = $suits[$i] . $rank;
            $game->updateCardObjectInDb($c);
            $cards[] = $c;
        }

        return $cards;
    }

    /**
     * @return list<\Bga\Games\doomtown\cards\Card>
     */
    private function seedDeckCards(FrameworkActionsGame $game, int $playerId, int $count): array
    {
        $cards = [];
        for ($i = 0; $i < $count; $i++) {
            $c = $game->createCardInLocation('24078', $game->getPlayerDeckName($playerId), $playerId, $playerId);
            $c->Rank = 10 + $i;
            $c->Suit = 'Hearts';
            $c->Value = 'Hearts' . (10 + $i);
            $game->updateCardObjectInDb($c);
            $game->cards->insertCardOnExtremePosition($c->Id, $game->getPlayerDeckName($playerId), true);
            $cards[] = $c;
        }

        return $cards;
    }

    private function clearGamblingHand(FrameworkActionsGame $game, int $playerId): void
    {
        foreach ($game->getCardPropertiesInGamblingHand($playerId) as $props) {
            $game->moveCard((int) $props['id'], $game->getPlayerDiscardName($playerId), $playerId);
        }
    }

    private function assertThrows(callable $fn, string $label): void
    {
        $threw = false;
        try {
            $fn();
        } catch (UserException $e) {
            $threw = true;
        }
        Assert::true($threw, $label);
    }
}
