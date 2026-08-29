<?php

declare(strict_types=1);

namespace App\Service;

use App\ValueObject\WarframeItemName;

class WarframeLoot
{
    /**
     * In-memory indexed mission map: [slug => list of mission drop info].
     *
     * @var array<string, array<int, array<string, mixed>>>|null
     */
    private ?array $missionMap = null;

    public function __construct(
        private JsonLoader $loader,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getMissionsForRelic(string $relicName): array
    {
        $map = $this->getMissionMap();

        $candidates = [
            $relicName,
            $relicName.' Relic',
            preg_replace('/ (Intact|Exceptional|Flawless|Radiant)$/', '', $relicName).' Relic',
        ];

        foreach ($candidates as $candidate) {
            $slug = (new WarframeItemName($candidate))->getSlug();
            $slug = preg_replace('/[^a-zA-Z0-9_-]/', '_', $slug);

            if (isset($map[$slug]) && !empty($map[$slug])) {
                return $map[$slug];
            }
        }

        return [];
    }

    /**
     * Builds and caches in-memory index from missionRewards.json.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function getMissionMap(): array
    {
        if (null !== $this->missionMap) {
            return $this->missionMap;
        }

        $raw = $this->loader->load('missionRewards.json');
        $data = $raw['missionRewards'] ?? [];
        $map = [];

        if (!is_array($data)) {
            $this->missionMap = [];

            return [];
        }

        foreach ($data as $planet => $missions) {
            if (!is_array($missions)) {
                continue;
            }
            foreach ($missions as $mission => $missionData) {
                if (!is_array($missionData)) {
                    continue;
                }
                $rewards = $missionData['rewards'] ?? [];
                if (!is_array($rewards)) {
                    continue;
                }
                $gameMode = $missionData['gameMode'] ?? 'Unknown';

                foreach ($rewards as $rotation => $items) {
                    if (!is_array($items)) {
                        continue;
                    }
                    foreach ($items as $item) {
                        if (!is_array($item)) {
                            continue;
                        }
                        $itemName = (string) ($item['itemName'] ?? '');
                        if ('' === $itemName) {
                            continue;
                        }

                        $slug = (new WarframeItemName($itemName))->getSlug();
                        $slug = preg_replace('/[^a-zA-Z0-9_-]/', '_', $slug);

                        if (!isset($map[$slug])) {
                            $map[$slug] = [];
                        }

                        $map[$slug][] = [
                            'planet' => $planet,
                            'mission' => $mission,
                            'rotation' => $rotation,
                            'chance' => $item['chance'] ?? 0,
                            'gameMode' => $gameMode,
                        ];
                    }
                }
            }
        }

        $this->missionMap = $map;

        return $map;
    }
}
