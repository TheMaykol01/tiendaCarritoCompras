<?php

namespace App\Catalog;

/**
 * Referencias de solo lectura de las sucursales CodeTechMarket.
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
        ['CodeTechMarket Las Mercedes', 'Av. Principal de Las Mercedes, C.C. CodeTech, Nivel 1, Local 12',
            ['Las Mercedes', 'El Rosal', 'Los Palos Grandes'], '584120000001', 'https://maps.google.com/?q=Las+Mercedes'],
        ['CodeTechMarket La Candelaria', 'Av. Urdaneta, Edificio CodeTech Center, Planta Baja',
            ['Centro', 'Altagracia', 'La Pastora'], '584120000002', 'https://maps.google.com/?q=La+Candelaria'],
        ['CodeTechMarket Millenium', 'C.C. Millenium Mall, Nivel Feria, Local 25',
            ['Los Dos Caminos', 'Petare', 'La California'], '584120000003', 'https://maps.google.com/?q=Millenium+Mall'],
        ['CodeTechMarket Barquisimeto', 'Av. Venezuela entre Av. Argimiro y Av. Los Leones, C.C. Los Próceres',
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
            fn (array $datos): Store => new Store(
                nombre: $datos[0],
                direccion: $datos[1],
                zonas: $datos[2],
                whatsapp: $datos[3],
                mapaUrl: $datos[4],
            ),
            self::STORES,
        );
    }
}
