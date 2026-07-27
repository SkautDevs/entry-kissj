<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    public function testDistConfigContainsAllKeys(): void
    {
        /** @var array<string,string> $config */
        $config = require __DIR__ . '/../config.dist.php';

        self::assertArrayHasKey('kissj_base_uri', $config);
        self::assertArrayHasKey('adult_cutoff_date', $config);
        self::assertStringEndsWith('/', $config['kissj_base_uri']);
        self::assertNotFalse(strtotime($config['adult_cutoff_date']));
    }
}
