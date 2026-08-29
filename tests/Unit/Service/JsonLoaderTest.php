<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Service\JsonLoader;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

class JsonLoaderTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir().'/json_loader_test_'.uniqid();
        mkdir($this->tempDir, 0777, true);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob("$this->tempDir/*.*") ?: []);
        @rmdir($this->tempDir);
    }

    public function testLoadReadsJsonFileSuccessfully(): void
    {
        $data = [
            ['name' => 'Equinox Prime', 'slug' => 'equinox_prime'],
        ];
        file_put_contents($this->tempDir.'/Primes_Normalized.json', json_encode($data));

        $loader = new JsonLoader($this->tempDir, new NullLogger());
        $result = $loader->load('Primes_Normalized.json');

        $this->assertCount(1, $result);
        $this->assertEquals('Equinox Prime', $result[0]['name']);
    }

    public function testLoadUsesInMemoryCacheOnSubsequentCalls(): void
    {
        $data = [
            ['name' => 'Initial Prime'],
        ];
        file_put_contents($this->tempDir.'/Primes_Normalized.json', json_encode($data));

        $loader = new JsonLoader($this->tempDir, new NullLogger());
        $firstCall = $loader->load('Primes_Normalized.json');

        // Overwrite file with new content
        file_put_contents($this->tempDir.'/Primes_Normalized.json', json_encode([['name' => 'Changed Prime']]));

        $secondCall = $loader->load('Primes_Normalized.json');

        // Should return cached data
        $this->assertEquals($firstCall, $secondCall);
        $this->assertEquals('Initial Prime', $secondCall[0]['name']);
    }

    public function testLoadReturnsEmptyArrayWhenFileNotFound(): void
    {
        $loader = new JsonLoader($this->tempDir, new NullLogger());
        $result = $loader->load('NonExistent.json');

        $this->assertSame([], $result);
    }

    public function testLoadReturnsEmptyArrayOnInvalidJson(): void
    {
        file_put_contents($this->tempDir.'/invalid.json', '{invalid json');

        $loader = new JsonLoader($this->tempDir, new NullLogger());
        $result = $loader->load('invalid.json');

        $this->assertSame([], $result);
    }

    public function testFindRelicsByItemReturnsMatchingRelics(): void
    {
        $relics = [
            [
                'name' => 'Axi E1',
                'slug' => 'axi_e1',
                'rewards' => [
                    ['item' => 'Equinox Prime Neuroptics Blueprint', 'rarity' => 'Rare', 'chance' => 2],
                    ['item' => 'Forma Blueprint', 'rarity' => 'Common', 'chance' => 25.33],
                ],
            ],
            [
                'name' => 'Lith B2',
                'slug' => 'lith_b2',
                'rewards' => [
                    ['item' => 'Braton Prime Stock', 'rarity' => 'Common', 'chance' => 25.33],
                ],
            ],
        ];

        file_put_contents($this->tempDir.'/Relics_Normalized.json', json_encode($relics));

        $loader = new JsonLoader($this->tempDir, new NullLogger());

        $matches = $loader->findRelicsByItem('Equinox Prime Neuroptics');
        $this->assertCount(1, $matches);
        $this->assertEquals('Axi E1', $matches[0]['name']);

        $formaMatches = $loader->findRelicsByItem('forma');
        $this->assertCount(1, $formaMatches);
        $this->assertEquals('Axi E1', $formaMatches[0]['name']);
    }

    public function testFindRelicsByItemReturnsEmptyOnEmptyQueryOrNoMatch(): void
    {
        $relics = [
            [
                'name' => 'Lith B2',
                'rewards' => [
                    ['item' => 'Braton Prime Stock'],
                ],
            ],
        ];
        file_put_contents($this->tempDir.'/Relics_Normalized.json', json_encode($relics));

        $loader = new JsonLoader($this->tempDir, new NullLogger());

        $this->assertSame([], $loader->findRelicsByItem(''));
        $this->assertSame([], $loader->findRelicsByItem('NonExistentItem'));
    }
}
