<?php

declare(strict_types=1);

namespace Modules\Comercial\Validation;

/**
 * Regras de validação específicas do módulo Comercial.
 */
class ComercialRules
{
    /**
     * Valida CPF (11 dígitos) ou CNPJ (14 dígitos) brasileiro.
     * Aceita vazio/nulo para campos opcionais (combine com `required` quando obrigatório).
     */
    public function valid_cpf_or_cnpj(?string $value, ?string &$error = null): bool
    {
        if ($value === null || trim($value) === '') {
            return true;
        }

        $digits = preg_replace('/\D/', '', $value) ?? '';
        $length = strlen($digits);

        if ($length === 11) {
            if (! $this->isValidCpf($digits)) {
                $error = 'O CPF informado é inválido.';

                return false;
            }

            return true;
        }

        if ($length === 14) {
            if (! $this->isValidCnpj($digits)) {
                $error = 'O CNPJ informado é inválido.';

                return false;
            }

            return true;
        }

        $error = 'Informe um CPF (11 dígitos) ou CNPJ (14 dígitos) válido.';

        return false;
    }

    /**
     * Valida matematicamente os dígitos verificadores de um CPF (11 dígitos).
     */
    private function isValidCpf(string $cpf): bool
    {
        if (preg_match('/^(\d)\1{10}$/', $cpf) === 1) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $soma = 0;

            for ($c = 0; $c < $t; $c++) {
                $soma += ((int) $cpf[$c]) * (($t + 1) - $c);
            }

            $digito = ((10 * $soma) % 11) % 10;

            if ((int) $cpf[$t] !== $digito) {
                return false;
            }
        }

        return true;
    }

    /**
     * Valida matematicamente os dígitos verificadores de um CNPJ (14 dígitos).
     */
    private function isValidCnpj(string $cnpj): bool
    {
        if (preg_match('/^(\d)\1{13}$/', $cnpj) === 1) {
            return false;
        }

        $pesos1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $pesos2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

        $soma = 0;
        for ($i = 0; $i < 12; $i++) {
            $soma += ((int) $cnpj[$i]) * $pesos1[$i];
        }

        $resto = $soma % 11;
        $d1    = $resto < 2 ? 0 : 11 - $resto;

        if ((int) $cnpj[12] !== $d1) {
            return false;
        }

        $soma = 0;
        for ($i = 0; $i < 13; $i++) {
            $soma += ((int) $cnpj[$i]) * $pesos2[$i];
        }

        $resto = $soma % 11;
        $d2    = $resto < 2 ? 0 : 11 - $resto;

        return (int) $cnpj[13] === $d2;
    }
}