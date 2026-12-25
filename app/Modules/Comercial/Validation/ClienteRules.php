<?php

declare(strict_types=1);

namespace Modules\Comercial\Validation;

class ClienteRules
{
    /**
     * Valida os dígitos verificadores de um CNPJ brasileiro.
     */
    public function valid_cnpj(?string $value, ?string &$error = null): bool
    {
        if ($value === null || trim($value) === '') {
            return true;
        }

        $cnpj = preg_replace('/\D/', '', $value) ?? '';

        if (strlen($cnpj) !== 14) {
            $error = 'O CNPJ informado deve conter 14 dígitos.';

            return false;
        }

        // Rejeita sequências repetidas (ex.: 11111111111111)
        if (preg_match('/^(\d)\1{13}$/', $cnpj) === 1) {
            $error = 'O CNPJ informado é inválido.';

            return false;
        }

        $pesosPrimeiroDigito = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $pesosSegundoDigito  = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

        $soma = 0;
        for ($i = 0; $i < 12; $i++) {
            $soma += (int) $cnpj[$i] * $pesosPrimeiroDigito[$i];
        }

        $resto          = $soma % 11;
        $primeiroDigito = $resto < 2 ? 0 : 11 - $resto;

        if ((int) $cnpj[12] !== $primeiroDigito) {
            $error = 'O CNPJ informado é inválido.';

            return false;
        }

        $soma = 0;
        for ($i = 0; $i < 13; $i++) {
            $soma += (int) $cnpj[$i] * $pesosSegundoDigito[$i];
        }

        $resto         = $soma % 11;
        $segundoDigito = $resto < 2 ? 0 : 11 - $resto;

        if ((int) $cnpj[13] !== $segundoDigito) {
            $error = 'O CNPJ informado é inválido.';

            return false;
        }

        return true;
    }
}
