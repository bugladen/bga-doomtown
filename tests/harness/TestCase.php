<?php

namespace Bga\Games\doomtown\Tests\Harness;

abstract class TestCase
{
    abstract public function name(): string;

    /** @return array<string|int, callable():void|array{0:string,1:callable():void}> */
    abstract public function tests(): array;

    public function setUp(): void
    {
    }

    public function tearDown(): void
    {
    }
}
