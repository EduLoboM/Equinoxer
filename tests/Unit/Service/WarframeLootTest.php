<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Service\JsonLoader;
use App\Service\WarframeLoot;
use PHPUnit\Framework\TestCase;

class WarframeLootTest extends TestCase
{
    public function testGetMissionsForRelicReturnsLocations(): void
    {
        $loader = $this->createMock(JsonLoader::class);
        $loader->method('load')
            ->with('missionRewards.json')
            ->willReturn([
                'missionRewards' => [
                    'Void' => [
                        'Hepit' => [
                            'gameMode' => 'Capture',
                            'rewards' => [
                                'A' => [
                                    [
                                        'itemName' => 'Lith G1 Relic (Intact)',
                                        'chance' => 14.29,
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ]);

        $service = new WarframeLoot($loader);
        $results = $service->getMissionsForRelic('Lith G1');

        $this->assertCount(1, $results);
        $this->assertEquals('Void', $results[0]['planet']);
        $this->assertEquals('Hepit', $results[0]['mission']);
        $this->assertEquals('Capture', $results[0]['gameMode']);
        $this->assertEquals(14.29, $results[0]['chance']);
    }

    public function testGetMissionsForRelicReturnsEmptyOnNotFound(): void
    {
        $loader = $this->createMock(JsonLoader::class);
        $loader->method('load')
            ->with('missionRewards.json')
            ->willReturn([
                'missionRewards' => [],
            ]);

        $service = new WarframeLoot($loader);
        $results = $service->getMissionsForRelic('Nonexistent Z9');

        $this->assertSame([], $results);
    }
}
