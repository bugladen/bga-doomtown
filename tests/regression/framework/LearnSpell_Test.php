<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Spell;

/**
 * DT2e 4.4 Learn a Spell — High Noon play from hand onto a matching spellcaster.
 */
class LearnSpell_Test extends TestCase
{
    public function name(): string
    {
        return 'Learn a Spell (High Noon 4.4)';
    }

    private function highNoonGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->globals->set(Game::LEARN_SPELL_CARD_ID, 0);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];

        return $game;
    }

    private function putDudeAtHome(FrameworkActionsGame $game, int $playerId, string $code): Dude
    {
        $dude = $game->createCardInLocation($code, $game->getPlayerHomeName($playerId), $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude seeded');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);

        return $dude;
    }

    private function putSpellInHand(FrameworkActionsGame $game, int $playerId, string $code): Spell
    {
        $spell = $game->createCardInLocation($code, $game->getPlayerHandName($playerId), $playerId, $playerId);
        Assert::true($spell instanceof Spell, 'spell seeded');

        return $spell;
    }

    public function tests(): array
    {
        return [
            'actLearnSpell enters select-spell when Hex and Huckster are ready' => function () {
                $game = $this->highNoonGame();
                $spell = $this->putSpellInHand($game, 1, '24183');
                $this->putDudeAtHome($game, 1, '24047');
                $game->players[1]['player_stash'] = (int) ($spell->Cost ?? 0);

                $game->actLearnSpell();

                Assert::same(['learnSpell'], $game->gamestate->transitions, 'to choose spell');
            },

            'actLearnSpell rejects when no matching spellcaster' => function () {
                $game = $this->highNoonGame();
                $spell = $this->putSpellInHand($game, 1, '24183');
                // Blessed dude cannot learn a Hex.
                $this->putDudeAtHome($game, 1, '24018');
                $game->players[1]['player_stash'] = 99;
                Assert::throws(
                    fn() => $game->actLearnSpell(),
                    'no spell',
                    'wrong skill'
                );
                unset($spell);
            },

            'actLearnSpell rejects Totem-only hand' => function () {
                $game = $this->highNoonGame();
                $this->putDudeAtHome($game, 1, '24053');
                $totem = $this->putSpellInHand($game, 1, '24203');
                $game->players[1]['player_stash'] = 99;
                Assert::true($totem->hasKeyword('Totem'), 'totem');
                Assert::throws(
                    fn() => $game->actLearnSpell(),
                    'no spell',
                    'totem not learnable'
                );
            },

            'actSelectLearnSpell stages spell and enters select-dude' => function () {
                $game = $this->highNoonGame();
                $spell = $this->putSpellInHand($game, 1, '24183');
                $this->putDudeAtHome($game, 1, '24047');
                $game->players[1]['player_stash'] = (int) ($spell->Cost ?? 0);

                $game->actSelectLearnSpell($spell->Id);

                Assert::same($spell->Id, (int) $game->globals->get(Game::LEARN_SPELL_CARD_ID, 0), 'staged');
                Assert::same(['selectDude'], $game->gamestate->transitions, 'to choose dude');
            },

            'actSelectLearnSpell rejects unaffordable spell' => function () {
                $game = $this->highNoonGame();
                // Spirit cost 1
                $spell = $this->putSpellInHand($game, 1, '24208');
                $this->putDudeAtHome($game, 1, '24053');
                $game->players[1]['player_stash'] = 0;

                Assert::throws(
                    fn() => $game->actSelectLearnSpell($spell->Id),
                    'Ghost Rock',
                    'cannot afford'
                );
            },

            'actAttachLearnSpell pays Ghost Rock and attaches under Dude' => function () {
                $game = $this->highNoonGame();
                $spell = $this->putSpellInHand($game, 1, '24208');
                $dude = $this->putDudeAtHome($game, 1, '24053');
                $cost = (int) ($spell->Cost ?? 0);
                Assert::true($cost > 0, 'has cost');
                $game->players[1]['player_stash'] = $cost + 3;
                $game->globals->set(Game::LEARN_SPELL_CARD_ID, $spell->Id);
                $handBefore = $game->getPlayerHandName(1);

                $game->actAttachLearnSpell($dude->Id);

                $placed = $game->getCardObjectFromDb($spell->Id);
                Assert::same($game->getDudeAttachmentLocationName($dude->Id), $placed->Location, 'on dude');
                Assert::true($placed->Location !== $handBefore, 'left hand');
                Assert::same(1, $placed->OwnerId, 'owner');
                Assert::same(1, $placed->ControllerId, 'controller');
                Assert::false($placed->Booted, 'unbooted');
                Assert::same($cost + 3 - $cost, (int) $game->players[1]['player_stash'], 'paid');
                Assert::same(0, (int) $game->globals->get(Game::PASS_COUNT, 0), 'pass reset');
                Assert::same(0, (int) $game->globals->get(Game::LEARN_SPELL_CARD_ID, 0), 'cleared');
                Assert::same(['next'], $game->gamestate->transitions, 'next player');

                $attachNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'attachSpell'
                ));
                Assert::true($attachNotifs !== [], 'attachSpell notify');
                $notifArgs = $attachNotifs[0]['args'] ?? [];
                Assert::true(isset($notifArgs['spell']), 'spell props');
                Assert::true(isset($notifArgs['dude_id']), 'dude id');
            },

            'actAttachLearnSpell rejects wrong skill Dude' => function () {
                $game = $this->highNoonGame();
                $spell = $this->putSpellInHand($game, 1, '24183');
                $dude = $this->putDudeAtHome($game, 1, '24018');
                $game->players[1]['player_stash'] = 99;
                $game->globals->set(Game::LEARN_SPELL_CARD_ID, $spell->Id);

                Assert::throws(
                    fn() => $game->actAttachLearnSpell($dude->Id),
                    'cannot learn that type',
                    'blessed vs hex'
                );
            },

            'actAttachLearnSpell rejects Dude at Town Square' => function () {
                $game = $this->highNoonGame();
                $spell = $this->putSpellInHand($game, 1, '24183');
                $dude = $game->createCardInLocation(
                    '24047',
                    Game::LOCATION_TOWN_SQUARE,
                    1,
                    1
                );
                Assert::true($dude instanceof Dude, 'dude at TS');
                $dude->Booted = false;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 99;
                $game->globals->set(Game::LEARN_SPELL_CARD_ID, $spell->Id);

                Assert::throws(
                    fn() => $game->actAttachLearnSpell($dude->Id),
                    'location you control',
                    'town square never controlled'
                );
            },

            'actAttachLearnSpell rejects booted Dude' => function () {
                $game = $this->highNoonGame();
                $spell = $this->putSpellInHand($game, 1, '24183');
                $dude = $this->putDudeAtHome($game, 1, '24047');
                $dude->Booted = true;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 99;
                $game->globals->set(Game::LEARN_SPELL_CARD_ID, $spell->Id);

                Assert::throws(
                    fn() => $game->actAttachLearnSpell($dude->Id),
                    'booted',
                    'booted dude'
                );
            },

            'argHighNoon exposes canLearnSpell and learnable ids' => function () {
                $game = $this->highNoonGame();
                $args = $game->argHighNoon();
                Assert::false($args['canLearnSpell'], 'no spell yet');

                $spell = $this->putSpellInHand($game, 1, '24195');
                $this->putDudeAtHome($game, 1, '24018');
                $game->players[1]['player_stash'] = (int) ($spell->Cost ?? 0);
                $args = $game->argHighNoon();
                Assert::true($args['canLearnSpell'], 'ready');
                Assert::true(
                    in_array($spell->Id, $args['_private'][1]['learnableSpellIds'], true),
                    'listed'
                );
            },

            'argHighNoon canLearnSpell false when only Dude is wrong skill' => function () {
                $game = $this->highNoonGame();
                $spell = $this->putSpellInHand($game, 1, '24183');
                $this->putDudeAtHome($game, 1, '24018');
                $game->players[1]['player_stash'] = 99;
                $args = $game->argHighNoon();
                Assert::false($args['canLearnSpell'], 'no matching caster');
                Assert::same([], $args['_private'][1]['learnableSpellIds'], 'not listed');
            },

            'argHighNoonLearnSpellSelectDude lists only matching casters' => function () {
                $game = $this->highNoonGame();
                $spell = $this->putSpellInHand($game, 1, '24183');
                $huckster = $this->putDudeAtHome($game, 1, '24047');
                $blessed = $this->putDudeAtHome($game, 1, '24018');
                $game->players[1]['player_stash'] = 99;
                $game->globals->set(Game::LEARN_SPELL_CARD_ID, $spell->Id);

                $args = $game->argHighNoonLearnSpellSelectDude();
                Assert::same($spell->Id, $args['spellId'], 'spell id');
                Assert::true($args['spell'] !== null, 'spell props');
                Assert::same([$huckster->Id], $args['attachableDudeIds'], 'huckster only');
                Assert::true(!in_array($blessed->Id, $args['attachableDudeIds'], true), 'no blessed');
            },

            'canLearnSpell false for Totems' => function () {
                $game = $this->highNoonGame();
                $totem = $this->putSpellInHand($game, 1, '24203');
                Assert::false($game->canLearnSpell($totem, 1, 99), 'totem');
            },

            'Blessed 0 can still learn a Miracle' => function () {
                $game = $this->highNoonGame();
                $spell = $this->putSpellInHand($game, 1, '24195');
                $dude = $this->putDudeAtHome($game, 1, '24022');
                Assert::same(0, $dude->getKeywordRating('Blessed'), 'blessed 0');
                Assert::true($game->dudeCanAttachSpell($dude, $spell), 'can attach');
                $game->players[1]['player_stash'] = 99;
                $args = $game->argHighNoon();
                Assert::true($args['canLearnSpell'], 'button');
            },
        ];
    }
}
