<?php

declare(strict_types=1);

namespace Modules\Cliente\Config;

use Modules\Cliente\Validation\ClienteRules;

class Registrar
{
    /**
     * Injeta automaticamente ClienteRules em Config\Validation::$ruleSets.
     *
     * @return array<string, list<class-string>>
     */
    public static function Validation(): array
    {
        return [
            'ruleSets' => [
                ClienteRules::class,
            ],
        ];
    }
}