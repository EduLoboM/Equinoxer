<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class HomeIntegrationTest extends WebTestCase
{
    public function testIndex(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Welcome to Equinoxer');
        $this->assertSelectorExists('a[href="/primes"]');
        $this->assertSelectorExists('a[href="/relics"]');
    }

    public function testRunUpdateWithoutTokenIsForbidden(): void
    {
        $client = static::createClient();
        $client->request('GET', '/run-update');

        $this->assertResponseStatusCodeSame(403);
    }
}
