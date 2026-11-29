<?php

namespace App\Source\Gw2Forge;

final readonly class ForgeTop
{
    /**
     * @param list<ForgeOption> $options meilleur gain d'abord
     */
    public function __construct(
        /** false : le profil n'a pas de clé GW2 dans gw2.home, stock inconnu */
        public bool $stockRead,
        public array $options,
    ) {
    }
}
