<?php

declare(strict_types=1);

use CodeIgniter\CodeIgniter;

if (! function_exists('format_cep')) {
    /**
     * Formata um CEP brasileiro para o padrão XXXXX-XXX.
     *
     * Remove qualquer caractere não numérico, preenche com zeros à esquerda
     * se necessário (caso venha armazenado como inteiro) e aplica a máscara.
     */
    function format_cep(?string $cep): string
    {
        if ($cep === null || trim($cep) === '') {
            return '';
        }

        $digits = preg_replace('/\D/', '', $cep) ?? '';

        if ($digits === '') {
            return '';
        }

        // Garante 8 dígitos caso o banco tenha removido zeros à esquerda
        if (strlen($digits) < 8) {
            $digits = str_pad($digits, 8, '0', STR_PAD_LEFT);
        }

        // Se não tiver exatamente 8 dígitos após limpeza, retorna o valor original
        if (strlen($digits) !== 8) {
            return esc($cep);
        }

        return substr($digits, 0, 5) . '-' . substr($digits, 5, 3);
    }
}