<?php

namespace App\Source\Gw2Forge;

use App\Source\SourceUnavailableException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * API de gw2.home (dépôt Heyfara/homelab-gw2) : meilleures promotions du stock
 * d'un profil. Sans authentification : l'appli n'est joignable que sur le
 * réseau local, et la clé GW2 reste chez elle.
 */
final readonly class Gw2ForgeClient
{
    public function __construct(
        private HttpClientInterface $httpClient,
        /** Autorité de certification à approuver (mkcert), sinon celles du système */
        #[Autowire('%env(TLS_CA_FILE)%')]
        private ?string $caFile = null,
    ) {
    }

    public function top(string $baseUrl, string $profile, int $limit): ForgeTop
    {
        // Large : un stock pas lu depuis plus d'un jour est relu pendant l'appel (API GW2 lente).
        $options = ['headers' => ['Accept' => 'application/json'], 'timeout' => 20];
        if (null !== $this->caFile && '' !== $this->caFile) {
            $options['cafile'] = $this->caFile;
        }
        $url = \sprintf('%s/api/profiles/%s/top?limit=%d', rtrim($baseUrl, '/'), rawurlencode($profile), $limit);

        try {
            $response = $this->httpClient->request('GET', $url, $options);
            $status = $response->getStatusCode();
            if (404 === $status) {
                throw new SourceUnavailableException(\sprintf('GW2 Forge : profil « %s » inconnu (GW2_PROFILES du rôle service-gw2)', $profile));
            }
            if (409 === $status) {
                throw new SourceUnavailableException('GW2 Forge : '.($response->toArray(false)['detail'] ?? 'clé GW2 refusée'));
            }
            $data = $response->toArray();
        } catch (ExceptionInterface $e) {
            throw new SourceUnavailableException(\sprintf('GW2 Forge injoignable : %s', $e->getMessage()), previous: $e);
        }

        return new ForgeTop(null !== ($data['fetchedAt'] ?? null), array_map(static function (array $i): ForgeOption {
            $output = [] === ($i['outputs'] ?? []) ? null : $i['outputs'][array_key_last($i['outputs'])];

            return new ForgeOption(
                (string) $i['item']['name'],
                (string) $i['item']['icon'],
                (int) $i['quantity'],
                (string) $i['kind'],
                null === $output ? null : (string) $output['name'],
                null === $output ? null : (string) $output['icon'],
                (int) $i['gain'],
                (string) $i['path'],
            );
        }, array_values($data['items'] ?? [])));
    }
}
