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
use Bga\Games\doomtown\cards\dt2\_24095;
use Bga\Games\doomtown\cards\dt2\_24113;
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

            'Dude getPropertyArray exposes bullets influence upkeep shooter' => function () {
                $dude = new _24095();
                $props = $dude->getPropertyArray(new Game());
                Assert::same('dude', $props['type'], 'type');
                Assert::true(
                    isset($props['bullets'], $props['influence'], $props['upkeep'], $props['shooter'], $props['cost']),
                    'dude props'
                );
            },

            'Deed getPropertyArray exposes control and production' => function () {
                $deed = new _24113();
                $props = $deed->getPropertyArray(new Game());
                Assert::same('deed', $props['type'], 'type');
                Assert::true(isset($props['control'], $props['production'], $props['cost']), 'deed props');
            },

            'Law Dogs outfit is lawdogs gang' => function () {
                $outfit = new _24009();
                Assert::same('lawdogs', $outfit->GangCode, 'gang');
            },

            'Joker type code' => function () {
                $joker = new _24258();
                Assert::instanceOf(Joker::class, $joker, 'joker');
                Assert::same('joker', $joker->TypeCode, 'code');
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
