<?php

namespace App\Card\Type;

use App\Card\AsCard;
use App\Card\CardTypeInterface;
use App\Dashboard\Model\CardInstance;
use App\Dashboard\Model\Dashboard;
use App\Dashboard\Model\ServiceDefinition;
use App\Source\Gw2Forge\ForgeOption;
use App\Source\Gw2Forge\Gw2ForgeClient;
use App\Source\SourceUnavailableException;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Forge mystique (gw2.home) : les promotions de mon stock qui rapportent le
 * plus par rapport à « vendre ». Chaque ligne ouvre le détail du matériau.
 * Profil gw2.home = celui où la carte est placée, sauf option `profile`.
 *
 *     - type: gw2-forge
 *       service: gw2
 *       span: 2
 *       rows: 2
 *       refresh: 3600
 */
#[AsCard('gw2-forge')]
final readonly class Gw2ForgeCard implements CardTypeInterface
{
    public function __construct(private Gw2ForgeClient $forge)
    {
    }

    public function configureOptions(OptionsResolver $resolver, Dashboard $dashboard): void
    {
        $withUrl = array_keys(array_filter($dashboard->services, static fn (ServiceDefinition $s): bool => null !== $s->url));

        $resolver
            ->setRequired('service')
            ->setAllowedValues('service', array_map('strval', $withUrl))
            ->setDefault('profile', null)
            ->setAllowedTypes('profile', ['null', 'string'])
            ->setAllowedValues('profile', static fn (?string $p): bool => null === $p || 1 === preg_match('/^[a-z0-9-]+$/', $p))
            ->setInfo('profile', 'profil de gw2.home ; par défaut, celui où la carte est placée')
            ->setDefault('limit', 3)
            ->setAllowedTypes('limit', 'int')
            ->setAllowedValues('limit', static fn (int $n): bool => $n >= 1 && $n <= 10)
            ->setInfo('limit', 'promotions affichées');
    }

    public function describe(CardInstance $card, Dashboard $dashboard): array
    {
        $service = $dashboard->services[$card->options['service']];

        return [
            'title' => $card->title ?? $service->name,
            'service' => $service->name,
            'url' => rtrim((string) $service->url, '/').'/'.($this->profile($card) ?? ''),
            'icon' => $service->icon,
        ];
    }

    public function fetch(CardInstance $card, Dashboard $dashboard): array
    {
        $profile = $this->profile($card) ?? throw new SourceUnavailableException('Carte gw2-forge hors d’un profil : préciser l’option profile');
        $service = $dashboard->services[$card->options['service']];
        $public = rtrim((string) $service->url, '/');
        $top = $this->forge->top($service->check ?? $public, $profile, $card->options['limit']);

        return [
            'stockRead' => $top->stockRead,
            'options' => array_map(static fn (ForgeOption $o): array => [
                'name' => $o->name,
                'icon' => $o->icon,
                'quantity' => $o->quantity,
                'kind' => $o->kind,
                'output' => $o->output,
                'outputIcon' => $o->outputIcon,
                'gain' => $o->gain,
                'link' => $public.$o->path,
            ], $top->options),
        ];
    }

    private function profile(CardInstance $card): ?string
    {
        return $card->options['profile'] ?? $card->profile;
    }
}
