<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    public function testDistConfigContainsAllKeys(): void
    {
        /** @var array<string,mixed> $config */
        $config = require __DIR__ . '/../config.dist.php';

        self::assertArrayHasKey('kissj_base_uri', $config);
        self::assertArrayHasKey('adult_cutoff_date', $config);
        self::assertArrayHasKey('sfh_required', $config);
        self::assertIsString($config['kissj_base_uri']);
        self::assertStringEndsWith('/', $config['kissj_base_uri']);
        self::assertIsString($config['adult_cutoff_date']);
        self::assertNotFalse(strtotime($config['adult_cutoff_date']));
        self::assertIsBool($config['sfh_required']);
    }
}
