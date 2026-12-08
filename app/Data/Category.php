<?php

namespace App\Data;

/**
 * Categorias usadas nos filtros da página inicial.
 */
enum Category: string
{
    case Nba = 'nba';
    case Programacao = 'programacao';
    case Series = 'series';

    public function label(): string
    {
        return match ($this) {
            self::Nba => 'NBA',
            self::Programacao => 'Programação',
            self::Series => 'Séries',
        };
    }
}
