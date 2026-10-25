<?php

namespace App\Catalog;

/**
 * Referencias de solo lectura de las sucursales AZUL.
 *
 * Se mantienen como constantes porque no cambian con la operación diaria
 * y no cumplen el rol de datos del negocio.
 */
final class Catalog
{
    /**
     * @var list<Store>
     */
    public const STORES = [
        ['AZUL Las Mercedes', 'Av. Principal de Las Mercedes, C.C. Azul, Nivel 1, Local 12',
            ['Las Mercedes', 'El Rosal', 'Los Palos Grandes'], '584120000001', 'https://maps.google.com/?q=Las+Mercedes'],
        ['AZUL La Candelaria', 'Av. Urdaneta, Edificio Azul Center, Planta Baja',
            ['Centro', 'Altagracia', 'La Pastora'], '584120000002', 'https://maps.google.com/?q=La+Candelaria'],
        ['AZUL Millenium', 'C.C. Millenium Mall, Nivel Feria, Local 25',
            ['Los Dos Caminos', 'Petare', 'La California'], '584120000003', 'https://maps.google.com/?q=Millenium+Mall'],
        ['AZUL Barquisimeto', 'Av. Venezuela entre Av. Argimiro y Av. Los Leones, C.C. Los Próceres',
            ['Zona Centro', 'Zona Este', 'Zona Norte'], '584120000004', 'https://maps.google.com/?q=Barquisimeto'],
    ];

    /**
     * Get every store location.
     *
     * @return list<Store>
     */
    public static function stores(): array
    {
        return array_map(
            fn (array $data): Store => new Store(
                name: $data[0],
                address: $data[1],
                zones: $data[2],
                whatsapp: $data[3],
                mapUrl: $data[4],
            ),
            self::STORES,
        );
    }
}
