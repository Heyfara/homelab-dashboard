<?php

namespace App\Tests\Card\Type;

use App\Card\Type\Gw2ForgeCard;
use App\Dashboard\Model\CardInstance;
use App\Dashboard\Model\Dashboard;
use App\Dashboard\Model\ServiceDefinition;
use App\Dashboard\Model\Settings;
use App\Source\Gw2Forge\Gw2ForgeClient;
use App\Source\SourceUnavailableException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\OptionsResolver\Exception\ExceptionInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class Gw2ForgeCardTest extends TestCase
{
    private Dashboard $dashboard;

    /** @var list<string> */
    private array $urls = [];

    protected function setUp(): void
    {
        $this->dashboard = new Dashboard(new Settings(4, 30), [], [
            'gw2' => new ServiceDefinition('gw2', 'GW2 Forge', url: 'https://gw2.example/', icon: 'https://gw2.example/build/favicon.svg'),
            'sans-url' => new ServiceDefinition('sans-url', 'Sans adresse'),
        ], []);
    }

    private function card(?MockResponse $response = null): Gw2ForgeCard
    {
        $response ??= new MockResponse((string) file_get_contents(__DIR__.'/../../fixtures/gw2-forge-top.json'));

        return new Gw2ForgeCard(new Gw2ForgeClient(new MockHttpClient(function (string $method, string $url) use ($response) {
            $this->urls[] = $url;

            return $response;
        })));
    }

    /**
     * @param array<string, mixed> $options
     */
    private function instance(Gw2ForgeCard $card, array $options = [], ?string $profile = 'alice'): CardInstance
    {
        $resolver = new OptionsResolver();
        $card->configureOptions($resolver, $this->dashboard);

        return new CardInstance('f', 'gw2-forge', null, 2, 3600, $resolver->resolve(['service' => 'gw2', ...$options]), 2, $profile);
    }

    public function testOptions(): void
    {
        self::assertEquals(['service' => 'gw2', 'profile' => null, 'limit' => 3], $this->instance($this->card())->options);

        $this->expectException(ExceptionInterface::class);
        $this->instance($this->card(), ['service' => 'sans-url']);
    }

    public function testLimitBounded(): void
    {
        $this->expectException(ExceptionInterface::class);
        $this->instance($this->card(), ['limit' => 11]);
    }

    public function testDescribeLinksToTheProfile(): void
    {
        $card = $this->card();

        self::assertSame(
            ['title' => 'GW2 Forge', 'service' => 'GW2 Forge', 'url' => 'https://gw2.example/alice', 'icon' => 'https://gw2.example/build/favicon.svg'],
            $card->describe($this->instance($card), $this->dashboard),
        );
        // L'option profile l'emporte sur le profil où la carte est placée
        self::assertSame('https://gw2.example/bob', $card->describe($this->instance($card, ['profile' => 'bob']), $this->dashboard)['url']);
    }

    public function testBestOptions(): void
    {
        $card = $this->card();
        $data = $card->fetch($this->instance($card, ['limit' => 2]), $this->dashboard);

        self::assertSame(['https://gw2.example/api/profiles/alice/top?limit=2'], $this->urls);
        self::assertTrue($data['stockRead']);
        self::assertSame([
            'name' => 'Fiole de sang absolu',
            'icon' => 'https://render.guildwars2.com/file/aa/66949.png',
            'quantity' => 1250,
            'kind' => 'promote',
            'output' => 'Fiole de sang puissant',
            'outputIcon' => 'https://render.guildwars2.com/file/bb/66950.png',
            'gain' => 82775,
            'link' => 'https://gw2.example/alice/materiau/24294?quantite=1250',
        ], $data['options'][0]);
        self::assertCount(2, $data['options']);
    }

    public function testWithoutKey(): void
    {
        $card = $this->card(new JsonMockResponse(['fetchedAt' => null, 'items' => []]));

        self::assertSame(['stockRead' => false, 'options' => []], $card->fetch($this->instance($card), $this->dashboard));
    }

    public function testNeedsAProfile(): void
    {
        $card = $this->card();

        $this->expectException(SourceUnavailableException::class);
        $this->expectExceptionMessage('Carte gw2-forge hors d’un profil : préciser l’option profile');
        $card->fetch($this->instance($card, profile: null), $this->dashboard);
    }

    public function testSourceDown(): void
    {
        $card = $this->card(new MockResponse('', ['http_code' => 502]));

        $this->expectException(SourceUnavailableException::class);
        $card->fetch($this->instance($card), $this->dashboard);
    }
}
