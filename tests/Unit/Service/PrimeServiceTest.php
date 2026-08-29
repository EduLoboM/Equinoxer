<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\DTO\DropEfficiencyResult;
use App\Service\DropEfficiencyCalculator;
use App\Service\JsonLoader;
use App\Service\PrimeService;
use App\Service\WarframeLoot;
use PHPUnit\Framework\TestCase;

class PrimeServiceTest extends TestCase
{
    public function testGetPrimeDetailsReturnsNullWhenNotFound(): void
    {
        $jsonLoader = $this->createStub(JsonLoader::class);
        $warframeLoot = $this->createStub(WarframeLoot::class);
        $calculator = $this->createStub(DropEfficiencyCalculator::class);

        $jsonLoader->method('load')
            ->willReturn([]);

        $primeService = new PrimeService($jsonLoader, $warframeLoot, $calculator);

        $result = $primeService->getPrimeDetails('unknown-slug');

        $this->assertNull($result);
    }

    public function testGetPrimeDetailsReturnsCorrectData(): void
    {
        $slug = 'prime_slug';
        $primeData = [
            'slug' => $slug,
            'name' => 'Test Prime',
            'parts' => ['Part1', 'Part2'],
        ];

        $relicData = [
            ['name' => 'Lith T1', 'link' => 'url'],
        ];

        $missionData = [
            [
                'planet' => 'Void',
                'mission' => 'Capture',
                'gameMode' => 'Capture',
                'rotation' => 'A',
                'chance' => '10.00',
            ],
        ];

        $efficiencyResult = new DropEfficiencyResult(
            1.5,
            100, // time
            1.5 // score
        );

        $jsonLoader = $this->createStub(JsonLoader::class);
        $warframeLoot = $this->createStub(WarframeLoot::class);
        $calculator = $this->createStub(DropEfficiencyCalculator::class);

        $jsonLoader->method('load')
            ->willReturn([$primeData]);
        $jsonLoader->method('findRelicsByItem')
            ->willReturn($relicData);

        $warframeLoot->method('getMissionsForRelic')
            ->willReturn($missionData);

        $calculator->method('calculateFromChanceStrings')
            ->willReturn($efficiencyResult);

        $primeService = new PrimeService($jsonLoader, $warframeLoot, $calculator);

        $result = $primeService->getPrimeDetails($slug);

        $this->assertNotNull($result);
        $this->assertEquals($primeData, $result['prime']);
        $this->assertCount(2, $result['parts']);
        $this->assertEquals('Part1', $result['parts'][0]['name']);
        $relicTry = $result['parts'][0]['relics'][0]['dropsGrouped'][0];
        $this->assertEquals('150%', $relicTry['cycleChance']);
        $this->assertEquals('150%', $relicTry['efficiency']);
        $this->assertEquals('AA', $relicTry['rotationPattern']);
    }
}
