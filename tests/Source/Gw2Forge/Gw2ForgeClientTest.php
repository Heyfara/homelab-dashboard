<?php

namespace App\Tests\Source\Gw2Forge;

use App\Source\Gw2Forge\ForgeOption;
use App\Source\Gw2Forge\Gw2ForgeClient;
use App\Source\SourceUnavailableException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class Gw2ForgeClientTest extends TestCase
{
    /** @var list<string> */
    private array $urls = [];

    private function client(MockResponse $response): Gw2ForgeClient
    {
        return new Gw2ForgeClient(new MockHttpClient(function (string $method, string $url) use ($response) {
            $this->urls[] = $url;

            return $response;
        }));
    }

    public function testTop(): void
    {
        $top = $this->client(new MockResponse((string) file_get_contents(__DIR__.'/../../fixtures/gw2-forge-top.json')))->top('https://gw2.example/', 'alice', 3);

        self::assertSame(['https://gw2.example/api/profiles/alice/top?limit=3'], $this->urls);
        self::assertTrue($top->stockRead);
        self::assertCount(2, $top->options);
        self::assertEquals(new ForgeOption('Fiole de sang absolu', 'https://render.guildwars2.com/file/aa/66949.png', 1250, 'promote', 'Fiole de sang puissant', 'https://render.guildwars2.com/file/bb/66950.png', 82775, '/alice/materiau/24294?quantite=1250'), $top->options[0]);
        // Enchaînement : le produit affiché est le dernier
        self::assertSame(['chain', 'Os très ancien'], [$top->options[1]->kind, $top->options[1]->output]);
    }

    public function testWithoutKey(): void
    {
        $top = $this->client(new JsonMockResponse(['fetchedAt' => null, 'items' => []]))->top('https://gw2.example', 'alice', 3);

        self::assertFalse($top->stockRead);
        self::assertSame([], $top->options);
    }

    public function testRefusedKeyShowsTheAppMessage(): void
    {
        $this->expectException(SourceUnavailableException::class);
        $this->expectExceptionMessage('GW2 Forge : Clé refusée par l’API GW2. Remplace la clé dans Réglages.');

        $this->client(new JsonMockResponse(['detail' => 'Clé refusée par l’API GW2. Remplace la clé dans Réglages.'], ['http_code' => 409]))->top('https://gw2.example', 'alice', 3);
    }

    public function testUnknownProfile(): void
    {
        $this->expectException(SourceUnavailableException::class);
        $this->expectExceptionMessage('GW2 Forge : profil « alice » inconnu (GW2_PROFILES du rôle service-gw2)');

        $this->client(new MockResponse('', ['http_code' => 404]))->top('https://gw2.example', 'alice', 3);
    }

    public function testUnreachable(): void
    {
        $this->expectException(SourceUnavailableException::class);
        $this->expectExceptionMessageMatches('/^GW2 Forge injoignable : /');

        $this->client(new MockResponse('', ['http_code' => 502]))->top('https://gw2.example', 'alice', 3);
    }
}
