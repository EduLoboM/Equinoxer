<?php

declare(strict_types=1);

namespace App\Service;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class JsonLoader
{
    /**
     * In-memory cache for loaded JSON files within the current request/process.
     *
     * @var array<string, array<mixed>>
     */
    private array $cache = [];

    private LoggerInterface $logger;
    private string $dataDir;

    public function __construct(
        #[Autowire('%kernel.project_dir%/data')] string $dataDir,
        ?LoggerInterface $logger = null,
    ) {
        $this->dataDir = rtrim($dataDir, '/');
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * Load and decode a JSON file from the data directory.
     *
     * @return array<mixed>
     */
    public function load(string $filename): array
    {
        if (isset($this->cache[$filename])) {
            return $this->cache[$filename];
        }

        $path = $this->dataDir.'/'.$filename;
        if (!file_exists($path)) {
            $this->logger->error('Data file not found', ['path' => $path]);

            return [];
        }

        $content = file_get_contents($path);
        if (false === $content || '' === trim($content)) {
            return [];
        }

        try {
            $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
            $this->cache[$filename] = is_array($data) ? $data : [];

            return $this->cache[$filename];
        } catch (\JsonException $e) {
            $this->logger->error('JSON decode error', [
                'file' => $filename,
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Find relics containing a specific item reward in Relics_Normalized.json.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findRelicsByItem(string $itemName): array
    {
        $needle = mb_strtolower(trim($itemName));
        if ('' === $needle) {
            return [];
        }

        /** @var array<int, array<string, mixed>> $relics */
        $relics = $this->load('Relics_Normalized.json');
        $matched = [];

        foreach ($relics as $relic) {
            if (!isset($relic['rewards']) || !is_array($relic['rewards'])) {
                continue;
            }

            foreach ($relic['rewards'] as $reward) {
                if (!is_array($reward)) {
                    continue;
                }

                $rewardItem = mb_strtolower((string) ($reward['item'] ?? ''));
                if ('' !== $rewardItem && str_contains($rewardItem, $needle)) {
                    $matched[] = $relic;
                    break;
                }
            }
        }

        return $matched;
    }
}
