<?php

declare(strict_types=1);

namespace Tests\Application;

use EntryKissj\Application\SignList;
use PHPUnit\Framework\TestCase;

class SignListTest extends TestCase
{
    public function testMatchingIsOrderAndCaseInsensitive(): void
    {
        $signList = new SignList(__DIR__ . '/../examples/sign-people.txt');

        // file line is "Nováková    Jana" - reversed order, extra whitespace
        self::assertTrue($signList->isListed('Jana', 'Nováková'));
        self::assertTrue($signList->isListed('PETR', 'malý'));
        self::assertFalse($signList->isListed('Ivo', 'Servisák'));
        // diacritics stay significant
        self::assertFalse($signList->isListed('Jan', 'Nowák'));

        self::assertSame(['Jan Nowak'], $signList->getUnmatchedNames());
        self::assertSame(['jana nováková', 'malý petr', 'jan nowak'], $signList->getNormalizedNames());
    }

    public function testMissingFileMatchesNothing(): void
    {
        $signList = new SignList(__DIR__ . '/../examples/does-not-exist.txt');

        self::assertFalse($signList->isListed('Jana', 'Nováková'));
        self::assertSame([], $signList->getUnmatchedNames());
        self::assertSame([], $signList->getNormalizedNames());
    }
}
