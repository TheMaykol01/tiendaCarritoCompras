<?php

namespace App\Enums;

enum MovementType: string
{
    case In = 'in';
    case Out = 'out';

    /**
     * The Spanish label of the movement shown in the inventory screens.
     */
    public function label(): string
    {
        return match ($this) {
            MovementType::In => 'Entrada',
            MovementType::Out => 'Salida',
        };
    }
}
