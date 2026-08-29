<?php

declare(strict_types=1);

namespace App\Tests\Api\Command;

use App\Command\UpdateDataCommand;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

#[Group('api')]
class UpdateDataCommandTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir().'/equinoxer_test_'.uniqid();
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0777, true);
        }

        file_put_contents($this->tempDir.'/Relics_Normalized.json', '[]');
        file_put_contents($this->tempDir.'/Primes_Normalized.json', '[]');
        file_put_contents($this->tempDir.'/missionRewards.json', '{"missionRewards":{}}');
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob("$this->tempDir/*.*") ?: []);
        @rmdir($this->tempDir);
    }

    public function testExecuteFailsOnApiError(): void
    {
        $mockResponse = $this->createMock(ResponseInterface::class);
        $mockResponse->method('getStatusCode')->willReturn(502);

        $httpClient = $this->createMock(HttpClientInterface::class);
        $httpClient->method('request')->willReturn($mockResponse);

        $command = new UpdateDataCommand($httpClient, $this->tempDir);

        $application = new Application();
        $application->add($command);
        $command = $application->find('app:update-data');
        $commandTester = new CommandTester($command);

        $commandTester->execute([]);

        $output = $commandTester->getDisplay();

        $this->assertStringContainsString('FAILED', $output);
    }

    public function testExecuteSucceedsAndWritesJsonFiles(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);

        $mockMissionRewardsResponse = $this->createMock(ResponseInterface::class);
        $mockMissionRewardsResponse->method('getStatusCode')->willReturn(200);
        $mockMissionRewardsResponse->method('toArray')->willReturn([
            'missionRewards' => [
                'Void' => [
                    'Hepit' => [
                        'gameMode' => 'Capture',
                        'rewards' => [
                            'A' => [
                                ['itemName' => 'Lith G1 Relic (Intact)', 'chance' => 14.29],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $mockDropsResponse = $this->createMock(ResponseInterface::class);
        $mockDropsResponse->method('getStatusCode')->willReturn(200);
        $mockDropsResponse->method('toArray')->willReturn([
            ['place' => 'Lith G1 Relic (Intact)', 'item' => 'Equinox Prime Blueprint', 'rarity' => 'Rare', 'chance' => 2],
        ]);

        $mockRelicsResponse = $this->createMock(ResponseInterface::class);
        $mockRelicsResponse->method('getStatusCode')->willReturn(200);
        $mockRelicsResponse->method('toArray')->willReturn([
            [
                'name' => 'Lith G1',
                'category' => 'Relics',
                'rewards' => [
                    ['itemName' => 'Equinox Prime Blueprint', 'rarity' => 'Rare', 'chance' => 2],
                ],
            ],
        ]);

        $mockPrimesResponse = $this->createMock(ResponseInterface::class);
        $mockPrimesResponse->method('getStatusCode')->willReturn(200);
        $mockPrimesResponse->method('toArray')->willReturn([
            [
                'name' => 'Equinox Prime',
                'components' => [
                    ['name' => 'Blueprint', 'itemCount' => 1],
                ],
            ],
        ]);

        $httpClient->method('request')->willReturnCallback(function ($method, $url, $options = []) use (
            $mockMissionRewardsResponse,
            $mockDropsResponse,
            $mockRelicsResponse,
            $mockPrimesResponse
        ) {
            if (str_contains($url, 'missionRewards.json')) {
                return $mockMissionRewardsResponse;
            }
            if (str_contains($url, 'drops')) {
                return $mockDropsResponse;
            }
            if (isset($options['query']['category']) && 'Relics' === $options['query']['category']) {
                return $mockRelicsResponse;
            }

            return $mockPrimesResponse;
        });

        $command = new UpdateDataCommand($httpClient, $this->tempDir);

        $application = new Application();
        $application->add($command);
        $command = $application->find('app:update-data');
        $commandTester = new CommandTester($command);

        $exitCode = $commandTester->execute([]);
        $output = $commandTester->getDisplay();

        $this->assertEquals(0, $exitCode);
        $this->assertStringContainsString('Data update complete.', $output);
        $this->assertFileExists($this->tempDir.'/Relics_Normalized.json');
        $this->assertFileExists($this->tempDir.'/Primes_Normalized.json');
        $this->assertFileExists($this->tempDir.'/missionRewards.json');
    }
}
