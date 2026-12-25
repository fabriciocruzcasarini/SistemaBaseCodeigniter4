<?php

declare(strict_types=1);

namespace Modules\Comercial\Config;

use Modules\Comercial\Validation\ClienteRules;
use Modules\Comercial\Validation\ComercialRules;

/**
 * Registra automaticamente os componentes de configuração do módulo Comercial.
 */
class Registrar
{
    /**
     * Injeta as regras de validação do módulo Comercial em Config\Validation::$ruleSets.
     *
     * @return array<string, list<class-string>>
     */
    public static function Validation(): array
    {
        return [
            'ruleSets' => [
                ClienteRules::class,
                ComercialRules::class,
            ],
        ];
    }
}