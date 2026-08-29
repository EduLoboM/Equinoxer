<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class RelicsIntegrationTest extends WebTestCase
{
    public function testShowRelic(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/relics');
        $this->assertResponseIsSuccessful();

        $links = $crawler->filter('.relics-list a');
        if (0 === $links->count()) {
            $this->markTestSkipped('No relics found in JSON data');
        }

        $relicUrl = $links->first()->attr('href') ?? '';
        $client->request('GET', $relicUrl);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('h1');
    }
}
