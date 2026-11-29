<?php

namespace App\Catalog;

use JsonSerializable;

/**
 * Una sucursal física de la tienda.
 */
final readonly class Store implements JsonSerializable
{
    /**
     * @param  string  $nombre  Nombre de la sucursal.
     * @param  string  $direccion  Dirección física.
     * @param  list<string>  $zonas  Zonas donde la sucursal hace delivery.
     * @param  string  $whatsapp  Número de WhatsApp con código de país.
     * @param  string  $mapaUrl  Enlace a la ubicación en el mapa.
     */
    public function __construct(
        public string $nombre,
        public string $direccion,
        public array $zonas,
        public string $whatsapp,
        public string $mapaUrl,
    ) {}

    /**
     * Get the store as a JSON serializable array.
     *
     * @return array{nombre: string, direccion: string, zonas: list<string>, whatsapp: string, mapaUrl: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'nombre' => $this->nombre,
            'direccion' => $this->direccion,
            'zonas' => $this->zonas,
            'whatsapp' => $this->whatsapp,
            'mapaUrl' => $this->mapaUrl,
        ];
    }
}
