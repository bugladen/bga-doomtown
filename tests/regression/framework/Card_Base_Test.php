<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Action;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\Joker;
use Bga\Games\doomtown\cards\Outfit;
use Bga\Games\doomtown\cards\Spell;
use Bga\Games\doomtown\cards\dt2\_24009;
use Bga\Games\doomtown\cards\dt2\_24012;
use Bga\Games\doomtown\cards\dt2\_24073;
use Bga\Games\doomtown\cards\dt2\_24095;
use Bga\Games\doomtown\cards\dt2\_24113;
use Bga\Games\doomtown\cards\dt2\_24151;
use Bga\Games\doomtown\cards\dt2\_24180;
use Bga\Games\doomtown\cards\dt2\_24183;
use Bga\Games\doomtown\cards\dt2\_24196;
use Bga\Games\doomtown\cards\dt2\_24203;
use Bga\Games\doomtown\cards\dt2\_24208;
use Bga\Games\doomtown\cards\dt2\_24230;
use Bga\Games\doomtown\cards\dt2\_24258;
use Bga\Games\doomtown\world\events\EventTableSetup;

class Card_Base_Test extends TestCase
{
    public function name(): string
    {
        return 'Card base types';
    }

    public function tests(): array
    {
        return [
            'Outfit sets type codes and resetCard syncs production' => function () {
                $outfit = new _24012();
                Assert::instanceOf(Outfit::class, $outfit, 'type');
                Assert::same('outfit', $outfit->TypeCode, 'code');
                $outfit->ModifiedProduction = 99;
                $outfit->resetCard();
                Assert::same($outfit->Production, $outfit->ModifiedProduction, 'reset');
                $props = $outfit->getPropertyArray(new Game());
                Assert::true(isset($props['wealth'], $props['production']), 'props');
            },

            'Outfit getPropertyArray ships actions with available flag for hover' => function () {
                $outfit = new _24012();
                $outfit->Id = 12;
                $outfit->ControllerId = 1;
                $outfit->updateActionOwnerIds(12);
                $props = $outfit->getPropertyArray(new Game());
                Assert::same(1, (int) ($props['numberofActions'] ?? 0), 'count');
                Assert::true(is_array($props['actions'] ?? null), 'actions array');
                Assert::same(1, count($props['actions']), 'one action');
                Assert::true(($props['actions'][0]['available'] ?? null) === true, 'available');
                Assert::true(
                    is_string($props['actions'][0]['shortName'] ?? null)
                        && $props['actions'][0]['shortName'] !== '',
                    'shortName'
                );

                $action = $outfit->getActionById($props['actions'][0]['id']);
                Assert::true($action !== null, 'lookup');
                $action->Used = true;
                $propsUsed = $outfit->getPropertyArray(new Game());
                Assert::true(($propsUsed['actions'][0]['available'] ?? true) === false, 'used');
            },

            'Dude resetCard syncs modified bullets influence control upkeep value' => function () {
                $dude = new _24095();
                Assert::instanceOf(Dude::class, $dude, 'type');
                Assert::same($dude->Bullets, $dude->ModifiedBullets, 'bullets after construct');
                Assert::same($dude->Influence, $dude->ModifiedInfluence, 'influence after construct');
                Assert::same($dude->Control, $dude->ModifiedControl, 'control after construct');
                Assert::same($dude->Upkeep, $dude->ModifiedUpkeep, 'upkeep after construct');
                // WHY Rank+KF: Dude::resetCard folds Kung Fu into ModifiedValue (in-play value).
                $expectedValue = (int) $dude->Rank + (int) ($dude->getKeywordRating('Kung Fu') ?? 0);
                Assert::same($expectedValue, $dude->ModifiedValue, 'value after construct');
                $dude->ModifiedBullets = 99;
                $dude->ModifiedInfluence = 99;
                $dude->ModifiedControl = 99;
                $dude->ModifiedUpkeep = 99;
                $dude->ModifiedValue = 99;
                $dude->resetCard();
                Assert::same($dude->Bullets, $dude->ModifiedBullets, 'bullets reset');
                Assert::same($dude->Influence, $dude->ModifiedInfluence, 'influence reset');
                Assert::same($dude->Control, $dude->ModifiedControl, 'control reset');
                Assert::same($dude->Upkeep, $dude->ModifiedUpkeep, 'upkeep reset');
                Assert::same($expectedValue, $dude->ModifiedValue, 'value reset');
            },

            'Dude getPropertyArray exposes bullets influence control upkeep shooter' => function () {
                $dude = new _24095();
                $props = $dude->getPropertyArray(new Game());
                Assert::same('dude', $props['type'], 'type');
                Assert::true(
                    isset(
                        $props['bullets'],
                        $props['modifiedBullets'],
                        $props['influence'],
                        $props['modifiedInfluence'],
                        $props['control'],
                        $props['modifiedControl'],
                        $props['upkeep'],
                        $props['modifiedUpkeep'],
                        $props['shooter'],
                        $props['cost'],
                        $props['booted'],
                        $props['conditions'],
                        $props['rank'],
                        $props['modifiedValue'],
                        $props['inPlayValue']
                    ),
                    'dude props'
                );
                Assert::same(6, $props['modifiedValue'], 'modifiedValue includes Kung Fu');
                Assert::same(0, $props['control'], 'printed control default');
                Assert::same(0, $props['modifiedControl'], 'modified control default');
                Assert::same(false, $props['booted'], 'unbooted by default');
                Assert::same([], $props['conditions'], 'no conditions by default');
                // WHY: Kung Fu 1 on Mahogany → Rank 5 + 1 = 6 (DT2e value while in play).
                Assert::same(6, $props['inPlayValue'], 'Kung Fu adds to value');
            },

            'getKeywordRating parses typed keywords' => function () {
                $dude = new _24095();
                Assert::true($dude->hasKeyword('Kung Fu'), 'has Kung Fu');
                Assert::same(1, $dude->getKeywordRating('Kung Fu'), 'rating 1');
                Assert::same(null, $dude->getKeywordRating('Huckster'), 'missing');
                Assert::same(6, $dude->getInPlayValue(), 'in-play value');
            },

            'Granted keyword counts for hasKeyword and higher rating wins' => function () {
                $dude = new _24095();
                $dude->GrantedKeywords[] = 'Huckster 2';
                Assert::true($dude->hasKeyword('Huckster'), 'granted Huckster');
                Assert::same(2, $dude->getKeywordRating('Huckster'), 'granted rating');
                $dude->GrantedKeywords[] = 'Huckster 1';
                Assert::same(2, $dude->getKeywordRating('Huckster'), 'higher rating kept');
                $dude->resetCard();
                Assert::false($dude->hasKeyword('Huckster'), 'reset drops grant');
                Assert::true($dude->hasKeyword('Kung Fu'), 'printed Kung Fu remains');
            },

            'Kung Fu lives in ModifiedValue; getInPlayValue does not re-add from keyword' => function () {
                $dude = new _24095();
                Assert::same(6, $dude->ModifiedValue, 'Rank 5 + KF 1 at reset');
                // Durable bump — getInPlayValue must not rebuild from Rank+KF and wipe it.
                $dude->ModifiedValue = 9;
                Assert::same(9, $dude->getInPlayValue(), 'respects ModifiedValue');
                Assert::same(9, $dude->ModifiedValue, 'unchanged without location');
                Assert::same(0, $dude->AppliedLocationValueBonus, 'no location folded');
            },

            'getGrit uses ModifiedValue not getInPlayValue path' => function () {
                $dude = new _24095();
                // Rank 5 + KF 1 = 6; bullets 1; influence 1 → grit 8 at construct.
                Assert::same(8, $dude->getGrit(), 'construct grit');
                // Mutate ModifiedValue without touching Rank — grit must follow the durable field.
                $dude->ModifiedValue = 10;
                Assert::same(
                    10 + max(0, $dude->ModifiedBullets) + max(0, $dude->ModifiedInfluence),
                    $dude->getGrit(),
                    'grit follows ModifiedValue'
                );
                // Clamp: ModifiedValue 20 → value contrib 13.
                $dude->ModifiedValue = 20;
                Assert::same(
                    13 + max(0, $dude->ModifiedBullets) + max(0, $dude->ModifiedInfluence),
                    $dude->getGrit(),
                    'value clamp 13'
                );
            },

            'Card Conditions add has remove are idempotent and ship in props' => function () {
                $dude = new _24095();
                $dude->addCondition(Game::SLOANE_GANG_CONDITION);
                Assert::true($dude->hasCondition(Game::SLOANE_GANG_CONDITION), 'has');
                Assert::true($dude->IsUpdated, 'updated on add');
                $dude->IsUpdated = false;
                $dude->addCondition(Game::SLOANE_GANG_CONDITION);
                Assert::false($dude->IsUpdated, 'idempotent add');
                Assert::same(1, count($dude->Conditions), 'single stamp');

                $props = $dude->getPropertyArray(new Game());
                Assert::same(
                    [Game::SLOANE_GANG_CONDITION],
                    $props['conditions'],
                    'props conditions'
                );

                $dude->removeCondition(Game::SLOANE_GANG_CONDITION);
                Assert::false($dude->hasCondition(Game::SLOANE_GANG_CONDITION), 'removed');
                Assert::true($dude->IsUpdated, 'updated on remove');
                $dude->IsUpdated = false;
                $dude->removeCondition(Game::SLOANE_GANG_CONDITION);
                Assert::false($dude->IsUpdated, 'idempotent remove');
            },

            'Dude getPropertyArray reflects Control when set on the card' => function () {
                $dude = new _24095();
                $dude->Control = 2;
                $dude->resetCard();
                $props = $dude->getPropertyArray(new Game());
                Assert::same(2, $props['control'], 'printed control');
                Assert::same(2, $props['modifiedControl'], 'modified control after reset');
                $dude->ModifiedControl = 3;
                $props = $dude->getPropertyArray(new Game());
                Assert::same(2, $props['control'], 'printed unchanged');
                Assert::same(3, $props['modifiedControl'], 'modified raised');
            },

            'Card resetCard clears Booted' => function () {
                $dude = new _24095();
                $dude->Booted = true;
                $dude->resetCard();
                Assert::false($dude->Booted, 'cleared');
            },

            'Card getInjectCode embeds id type title and image' => function () {
                $dude = new _24095();
                $dude->Id = 42;
                $code = $dude->getInjectCode();
                Assert::same(
                    sprintf('[42:dude:%s(%s)]', $dude->Title, $dude->Image),
                    $code,
                    'inject token'
                );
            },

            'Card getInjectCode keeps titles that contain parentheses' => function () {
                $dude = new _24073();
                $dude->Id = 7;
                $code = $dude->getInjectCode();
                Assert::contains('(Exp.1)', $code, 'exp title kept');
                Assert::contains('(24073.jpg)]', $code, 'image is last paren group');
                Assert::same(
                    sprintf('[7:dude:%s(%s)]', $dude->Title, $dude->Image),
                    $code,
                    'full token'
                );
            },

            'Deed resetCard syncs ModifiedControl ModifiedProduction ModifiedValue' => function () {
                $deed = new _24113();
                Assert::same($deed->Control, $deed->ModifiedControl, 'control ctor reset');
                Assert::same($deed->Production, $deed->ModifiedProduction, 'production ctor reset');
                Assert::same((int) $deed->Rank, $deed->ModifiedValue, 'value ctor reset');
                $deed->ModifiedControl = 99;
                $deed->ModifiedProduction = 99;
                $deed->ModifiedValue = 99;
                $deed->resetCard();
                Assert::same($deed->Control, $deed->ModifiedControl, 'control reset');
                Assert::same($deed->Production, $deed->ModifiedProduction, 'production reset');
                Assert::same((int) $deed->Rank, $deed->ModifiedValue, 'value reset');
            },

            'Deed getPropertyArray exposes control and production' => function () {
                $deed = new _24113();
                $props = $deed->getPropertyArray(new Game());
                Assert::same('deed', $props['type'], 'type');
                Assert::true(
                    isset(
                        $props['control'],
                        $props['modifiedControl'],
                        $props['production'],
                        $props['modifiedProduction'],
                        $props['modifiedValue'],
                        $props['cost']
                    ),
                    'deed props'
                );
                Assert::same($deed->Control, $props['modifiedControl'], 'modifiedControl');
                Assert::same($deed->Production, $props['modifiedProduction'], 'modifiedProduction');
                Assert::same((int) $deed->Rank, $props['modifiedValue'], 'modifiedValue');
            },

            'Outfit without Rank resets ModifiedValue to 0' => function () {
                $outfit = new _24012();
                Assert::same(null, $outfit->Rank, 'no rank');
                Assert::same(0, $outfit->ModifiedValue, 'value after construct');
                $outfit->ModifiedValue = 7;
                $outfit->resetCard();
                Assert::same(0, $outfit->ModifiedValue, 'value reset');
            },

            'Goods getPropertyArray exposes bullets influence control shooter' => function () {
                $goods = new _24180();
                $props = $goods->getPropertyArray(new Game());
                Assert::same('goods', $props['type'], 'type');
                Assert::true(
                    array_key_exists('bullets', $props)
                        && array_key_exists('influence', $props)
                        && array_key_exists('control', $props)
                        && array_key_exists('shooter', $props)
                        && array_key_exists('cost', $props),
                    'goods props'
                );
                Assert::same(1, $props['bullets'], 'bullets');
                Assert::same(null, $props['influence'], 'influence');
                Assert::same(null, $props['control'], 'control');
                Assert::same('Bonus', $props['shooter'], 'shooter');
            },

            'Shotgun printed brass bullet is Bonus shooter' => function () {
                $shotgun = new _24151();
                $props = $shotgun->getPropertyArray(new Game());
                Assert::same(1, $props['bullets'], 'bullets');
                Assert::same('Bonus', $props['shooter'], 'shooter');
            },

            'Spell getPropertyArray exposes cost and keywords' => function () {
                $spell = new _24196();
                $props = $spell->getPropertyArray(new Game());
                Assert::same('spell', $props['type'], 'type');
                Assert::true(isset($props['cost'], $props['keywords'], $props['text']), 'spell props');
            },

            'Spell getRequiredSpellcasterSkill maps Hex/Miracle/Spirit; Totem null' => function () {
                Assert::same('Huckster', (new _24183())->getRequiredSpellcasterSkill(), 'hex');
                Assert::same('Blessed', (new _24196())->getRequiredSpellcasterSkill(), 'miracle');
                Assert::same('Shaman', (new _24208())->getRequiredSpellcasterSkill(), 'spirit');
                Assert::same(null, (new _24203())->getRequiredSpellcasterSkill(), 'totem');
            },

            'Action getPropertyArray exposes cost and keywords' => function () {
                $action = new _24230();
                $props = $action->getPropertyArray(new Game());
                Assert::same('action', $props['type'], 'type');
                Assert::true(isset($props['cost'], $props['keywords'], $props['text']), 'action props');
            },

            'Law Dogs outfit is lawdogs gang' => function () {
                $outfit = new _24009();
                Assert::same('lawdogs', $outfit->GangCode, 'gang');
            },

            'Joker getPropertyArray exposes type and text' => function () {
                $joker = new _24258();
                Assert::instanceOf(Joker::class, $joker, 'joker');
                $props = $joker->getPropertyArray(new Game());
                Assert::same('joker', $props['type'], 'code');
                Assert::true(isset($props['text'], $props['title']), 'joker props');
            },

            'getPropertyArray ships illustrator for hover credits on all types' => function () {
                $samples = [
                    new _24012(), // outfit
                    new _24095(), // dude
                    new _24113(), // deed
                    new _24151(), // goods
                    new _24196(), // spell
                    new _24230(), // action
                    new _24258(), // joker
                ];
                foreach ($samples as $card) {
                    $props = $card->getPropertyArray(new Game());
                    Assert::true(array_key_exists('illustrator', $props), $card->TypeCode . ' key');
                    Assert::same($card->Illustrator, $props['illustrator'], $card->TypeCode . ' value');
                }
                Assert::same('Mario Wibisono', (new _24095())->getPropertyArray(new Game())['illustrator'], 'dude credit');
            },

            'getPropertyArray ships flavor for hover on all types' => function () {
                $samples = [
                    new _24012(), // outfit (empty)
                    new _24095(), // dude (non-empty)
                    new _24113(), // deed (non-empty)
                    new _24151(), // goods
                    new _24196(), // spell
                    new _24230(), // action (empty)
                    new _24258(), // joker
                ];
                foreach ($samples as $card) {
                    $props = $card->getPropertyArray(new Game());
                    Assert::true(array_key_exists('flavor', $props), $card->TypeCode . ' key');
                    Assert::same($card->Flavor, $props['flavor'], $card->TypeCode . ' value');
                }
                Assert::same('', (new _24012())->getPropertyArray(new Game())['flavor'], 'empty outfit');
                Assert::true(
                    (new _24113())->getPropertyArray(new Game())['flavor'] !== '',
                    'deed flavor non-empty'
                );
            },

            'default eventCheck and handleEvent are no-ops' => function () {
                $card = new _24012();
                $event = new EventTableSetup();
                $card->eventCheck($event);
                $card->handleEvent($event);
                Assert::true(true, 'no throw');
            },

            'type constructors stamp TypeCode' => function () {
                Assert::same('dude', (new class extends Dude {
                    public function __construct()
                    {
                        parent::__construct();
                    }
                })->TypeCode, 'dude');
                Assert::same('deed', (new class extends Deed {
                    public function __construct()
                    {
                        parent::__construct();
                    }
                })->TypeCode, 'deed');
                Assert::same('goods', (new class extends Goods {
                    public function __construct()
                    {
                        parent::__construct();
                    }
                })->TypeCode, 'goods');
                Assert::same('spell', (new class extends Spell {
                    public function __construct()
                    {
                        parent::__construct();
                    }
                })->TypeCode, 'spell');
                Assert::same('action', (new class extends Action {
                    public function __construct()
                    {
                        parent::__construct();
                    }
                })->TypeCode, 'action');
            },
        ];
    }
}
