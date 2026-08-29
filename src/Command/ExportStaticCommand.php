<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\JsonLoader;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\HttpKernelInterface;

#[AsCommand(
    name: 'app:export-static',
    description: 'Renders all Symfony routes to static HTML files for GitHub Pages / Netlify hosting',
)]
class ExportStaticCommand extends Command
{
    public function __construct(
        private HttpKernelInterface $kernel,
        private JsonLoader $jsonLoader,
        private Filesystem $filesystem,
        #[Autowire('%kernel.project_dir%')] private string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'output-dir',
            'o',
            InputOption::VALUE_REQUIRED,
            'Output directory for static site files',
            'dist'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $outputDirOption = (string) $input->getOption('output-dir');
        $outputDir = str_starts_with($outputDirOption, '/')
            ? $outputDirOption
            : $this->projectDir.'/'.$outputDirOption;

        $output->writeln("<info>Exporting static site to:</info> {$outputDir}");

        // Prepare output directory
        if ($this->filesystem->exists($outputDir)) {
            $this->filesystem->remove($outputDir);
        }
        $this->filesystem->mkdir($outputDir);

        // 1. Export static assets from public/
        $this->exportAssets($outputDir, $output);

        // 2. Export Home page
        $this->renderRoute('/', $outputDir.'/index.html', $output);

        // 3. Export Primes list and detail pages
        $this->renderRoute('/primes', $outputDir.'/primes/index.html', $output);

        /** @var array<int, array{slug?: string, name?: string}> $primes */
        $primes = $this->jsonLoader->load('Primes_Normalized.json');
        $primeCount = 0;
        foreach ($primes as $prime) {
            $slug = $prime['slug'] ?? null;
            if ($slug) {
                $this->renderRoute("/primes/{$slug}", $outputDir."/primes/{$slug}/index.html", $output);
                ++$primeCount;
            }
        }
        $output->writeln(" - Exported {$primeCount} Prime detail pages.");

        // 4. Export Relics list and detail pages
        $this->renderRoute('/relics', $outputDir.'/relics/index.html', $output);

        /** @var array<int, array{slug?: string, name?: string}> $relics */
        $relics = $this->jsonLoader->load('Relics_Normalized.json');
        $relicCount = 0;
        foreach ($relics as $relic) {
            $slug = $relic['slug'] ?? null;
            if ($slug) {
                $this->renderRoute("/relics/{$slug}", $outputDir."/relics/{$slug}/index.html", $output);
                ++$relicCount;
            }
        }
        $output->writeln(" - Exported {$relicCount} Relic detail pages.");

        // 5. Add .nojekyll for GitHub Pages compatibility
        $this->filesystem->dumpFile($outputDir.'/.nojekyll', '');

        $output->writeln('<info>Static site export complete!</info>');

        return Command::SUCCESS;
    }

    private function renderRoute(string $uri, string $destinationPath, OutputInterface $output): void
    {
        $request = Request::create($uri);
        $response = $this->kernel->handle($request, HttpKernelInterface::MAIN_REQUEST, false);

        if (200 !== $response->getStatusCode()) {
            $output->writeln("<error>Failed to render {$uri} (Status {$response->getStatusCode()})</error>");

            return;
        }

        $dir = dirname($destinationPath);
        if (!$this->filesystem->exists($dir)) {
            $this->filesystem->mkdir($dir);
        }

        $content = (string) $response->getContent();
        $this->filesystem->dumpFile($destinationPath, $content);
    }

    private function exportAssets(string $outputDir, OutputInterface $output): void
    {
        $publicDir = $this->projectDir.'/public';
        $assets = ['css', 'js', 'screenshots'];

        foreach ($assets as $assetFolder) {
            $src = $publicDir.'/'.$assetFolder;
            if ($this->filesystem->exists($src)) {
                $this->filesystem->mirror($src, $outputDir.'/'.$assetFolder);
                $output->writeln(" - Copied public/{$assetFolder} -> dist/{$assetFolder}");
            }
        }

        if ($this->filesystem->exists($publicDir.'/screenshots/favicon.png')) {
            $this->filesystem->copy(
                $publicDir.'/screenshots/favicon.png',
                $outputDir.'/favicon.png',
                true
            );
        }
    }
}
