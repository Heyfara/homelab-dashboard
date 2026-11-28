<?php

namespace App\Source\Gw2Forge;

/** Une option de mon stock qui rapporte plus que vendre, telle que la résume gw2.home. */
final readonly class ForgeOption
{
    public function __construct(
        /** Matériau de départ */
        public string $name,
        public string $icon,
        /** Quantité possédée */
        public int $quantity,
        /** promote ou chain */
        public string $kind,
        /** Produit final (le dernier d'un enchaînement) */
        public ?string $output,
        public ?string $outputIcon,
        /** Gain médian par rapport à « vendre », en pièces de cuivre */
        public int $gain,
        /** Page du matériau dans gw2.home (« /<profil>/materiau/<id>?quantite=N ») */
        public string $path,
    ) {
    }
}
