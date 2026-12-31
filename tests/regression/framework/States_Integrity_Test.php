<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\StatesTraitGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;

class States_Integrity_Test extends TestCase
{
    public function name(): string
    {
        return 'states.inc.php integrity';
    }

    /** @return array<int, array<string, mixed>> */
    private function loadMachineStates(): array
    {
        $machinestates = [];
        require dirname(__DIR__, 3) . '/states.inc.php';
        return $machinestates;
    }

    /**
     * Instantiate every GameState class under modules/php/States/ (same path BGA
     * Studio runs in GamestateMachine->addGameStateClasses) so undefined States::*
     * constants, bad constructor args, or broken transitions fail locally.
     *
     * @return list<\Bga\GameFramework\States\GameState>
     */
    private function instantiateGameStateClasses(): array
    {
        $root = dirname(__DIR__, 3) . '/modules/php/States';
        if (!is_dir($root)) {
            return [];
        }

        $game = new \Bga\Games\doomtown\Game();
        $states = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $relative = substr($file->getPathname(), strlen($root) + 1);
            $relative = str_replace(['/', '\\'], '\\', substr($relative, 0, -4));
            $class = 'Bga\\Games\\doomtown\\States\\' . $relative;
            $instance = new $class($game);
            Assert::true(
                $instance instanceof \Bga\GameFramework\States\GameState,
                "{$class} extends GameState"
            );
            $states[] = $instance;
        }

        return $states;
    }

    /**
     * Numeric ids declared on GameState classes under modules/php/States/
     * (card-specific states skip states.inc.php bodies — 7s pattern).
     *
     * @return list<int>
     */
    private function loadGameStateClassIds(): array
    {
        $ids = [];
        foreach ($this->instantiateGameStateClasses() as $state) {
            $ids[] = $state->id;
        }

        return array_values(array_unique($ids));
    }

    public function tests(): array
    {
        return [
            'States.php constants that appear as machinestate keys are unique' => function () {
                $machinestates = $this->loadMachineStates();
                $ref = new \ReflectionClass(States::class);
                $byValue = [];
                foreach ($ref->getConstants() as $name => $value) {
                    if (!is_int($value)) {
                        continue;
                    }
                    // Only constants that are intended as primary state ids (used as keys).
                    if (!array_key_exists($value, $machinestates)
                        && !in_array($value, $this->loadGameStateClassIds(), true)
                    ) {
                        continue;
                    }
                    $byValue[$value][] = $name;
                }
                foreach ($byValue as $id => $names) {
                    Assert::same(
                        1,
                        count($names),
                        "state id {$id} claimed by: " . implode(', ', $names)
                    );
                }
                Assert::true(
                    States::HIGH_NOON_ACTIN_CHOOSE_ACTION !== States::SUNDOWN_BEGIN,
                    'Actin choose-action must not reuse SUNDOWN_BEGIN'
                );
            },

            'every transition target and named handler resolves' => function () {
                $machinestates = $this->loadMachineStates();

                Assert::true(isset($machinestates[States::GAME_SETUP]), 'setup');
                Assert::same(
                    States::DECK_ASSIGNMENT,
                    $machinestates[States::GAME_SETUP]['transitions'][''] ?? null,
                    'setup enters deck assignment'
                );
                Assert::true(isset($machinestates[States::DECK_ASSIGNMENT]), 'deck assignment');
                Assert::true(isset($machinestates[States::END_GAME]), 'end');
                Assert::true(
                    isset($machinestates[States::HIGH_NOON_ACTIN_CHOOSE_ACTION]),
                    'actin choose-action state present'
                );
                Assert::same(
                    'highNoonActinChooseAction',
                    $machinestates[States::HIGH_NOON_ACTIN_CHOOSE_ACTION]['name'] ?? null,
                    'actin choose-action name'
                );

                $stateIds = array_merge(
                    array_keys($machinestates),
                    $this->loadGameStateClassIds()
                );
                $statesGame = new StatesTraitGame();
                $actionsGame = new FrameworkActionsGame();

                foreach ($machinestates as $id => $state) {
                    Assert::true(isset($state['name'], $state['type']), "state {$id} shape");

                    foreach ($state['transitions'] ?? [] as $transition => $target) {
                        Assert::true(
                            in_array($target, $stateIds, true),
                            "state {$id} transition '{$transition}' -> {$target}"
                        );
                    }

                    if (isset($state['action'])) {
                        $action = $state['action'];
                        if (in_array($action, ['stGameSetup', 'stGameEnd'], true)) {
                            continue;
                        }
                        Assert::true(
                            method_exists($statesGame, $action),
                            "action {$action} exists"
                        );
                    }

                    if (isset($state['args'])) {
                        $args = $state['args'];
                        if ($args === 'argGameEnd') {
                            continue;
                        }
                        Assert::true(
                            method_exists($actionsGame, $args),
                            "args {$args} exists"
                        );
                    }

                    foreach ($state['possibleactions'] ?? [] as $possible) {
                        Assert::true(
                            method_exists($actionsGame, $possible),
                            "possibleaction {$possible} exists"
                        );
                    }
                }
            },

            'every GameState class instantiates cleanly and has valid transitions' => function () {
                $machinestates = $this->loadMachineStates();
                $gameStates = $this->instantiateGameStateClasses();
                Assert::true(count($gameStates) > 0, 'at least one GameState class loaded');

                $stateIds = array_merge(
                    array_keys($machinestates),
                    array_map(static fn($s) => $s->id, $gameStates)
                );

                $seen = [];
                foreach ($gameStates as $state) {
                    Assert::true($state->name !== '', get_class($state) . ' has non-empty name');
                    Assert::false(
                        isset($seen[$state->id]),
                        "duplicate GameState id {$state->id} on " . get_class($state)
                    );
                    Assert::false(
                        array_key_exists($state->id, $machinestates),
                        "GameState id {$state->id} collides with states.inc.php"
                    );
                    $seen[$state->id] = true;

                    foreach ($state->transitions as $transition => $target) {
                        Assert::true(
                            in_array($target, $stateIds, true),
                            get_class($state) . " transition '{$transition}' -> {$target}"
                        );
                    }
                }
            },

            'every stRunEvents hub has a reaction suite' => function () {
                $machinestates = $this->loadMachineStates();
                $required = ['chooseNext', 'reaction', 'pay', 'endOfEvents', 'endOfGame'];

                foreach ($machinestates as $id => $state) {
                    if (($state['action'] ?? null) !== 'stRunEvents') {
                        continue;
                    }

                    $transitions = $state['transitions'] ?? [];
                    foreach ($required as $key) {
                        Assert::true(
                            array_key_exists($key, $transitions),
                            "events state {$id} missing '{$key}'"
                        );
                    }

                    $reactionsId = $transitions['reaction'];
                    $payId = $transitions['pay'];
                    $chooseId = $transitions['chooseNext'];

                    Assert::same(
                        'playerReaction',
                        $machinestates[$reactionsId]['name'] ?? null,
                        "reaction suite for {$id}"
                    );
                    Assert::same(
                        'playerPayForReaction',
                        $machinestates[$payId]['name'] ?? null,
                        "pay suite for {$id}"
                    );
                    Assert::same(
                        'chooseNextReaction',
                        $machinestates[$chooseId]['name'] ?? null,
                        "chooseNext suite for {$id}"
                    );
                    Assert::same(
                        $id,
                        $machinestates[$reactionsId]['transitions']['done'] ?? null,
                        "reaction returns to {$id}"
                    );
                    Assert::same(
                        $id,
                        $machinestates[$payId]['transitions']['paid'] ?? null,
                        "pay returns to {$id}"
                    );
                    Assert::same(
                        $id,
                        $machinestates[$chooseId]['transitions'][''] ?? null,
                        "chooseNext returns to {$id}"
                    );
                }
            },
        ];
    }
}
