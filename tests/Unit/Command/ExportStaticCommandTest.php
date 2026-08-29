<?php

declare(strict_types=1);

namespace App\Tests\Unit\Command;

use App\Command\ExportStaticCommand;
use App\Service\JsonLoader;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class ExportStaticCommandTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir().'/export_static_test_'.uniqid();
        mkdir($this->tempDir, 0777, true);
        mkdir($this->tempDir.'/public', 0777, true);
        mkdir($this->tempDir.'/public/css', 0777, true);
        file_put_contents($this->tempDir.'/public/css/main.css', '/* css */');
    }

    protected function tearDown(): void
    {
        $fs = new Filesystem();
        $fs->remove($this->tempDir);
    }

    public function testExecuteExportsStaticSite(): void
    {
        $kernel = $this->createStub(HttpKernelInterface::class);
        $kernel->method('handle')
            ->willReturn(new Response('<html><body>Page Content</body></html>', 200));

        $loader = $this->createStub(JsonLoader::class);
        $loader->method('load')->willReturnCallback(function ($filename) {
            if ('Primes_Normalized.json' === $filename) {
                return [
                    ['name' => 'Equinox Prime', 'slug' => 'equinox_prime'],
                ];
            }
            if ('Relics_Normalized.json' === $filename) {
                return [
                    ['name' => 'Axi A1', 'slug' => 'axi_a1'],
                ];
            }

            return [];
        });

        $filesystem = new Filesystem();
        $command = new ExportStaticCommand($kernel, $loader, $filesystem, $this->tempDir);

        $application = new Application();
        $application->add($command);
        $command = $application->find('app:export-static');
        $commandTester = new CommandTester($command);

        $exitCode = $commandTester->execute([
            '--output-dir' => $this->tempDir.'/dist',
        ]);

        $this->assertEquals(0, $exitCode);
        $this->assertFileExists($this->tempDir.'/dist/index.html');
        $this->assertFileExists($this->tempDir.'/dist/primes/index.html');
        $this->assertFileExists($this->tempDir.'/dist/primes/equinox_prime/index.html');
        $this->assertFileExists($this->tempDir.'/dist/relics/index.html');
        $this->assertFileExists($this->tempDir.'/dist/relics/axi_a1/index.html');
        $this->assertFileExists($this->tempDir.'/dist/.nojekyll');
        $this->assertFileExists($this->tempDir.'/dist/css/main.css');
    }
}
