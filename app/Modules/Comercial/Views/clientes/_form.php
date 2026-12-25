<?php
$cliente           = $cliente ?? null;
$prefill           = $prefill ?? [];
$errors            = session('errors') ?? [];
$selectedEmpresaId = old('empresa_id') !== null
    ? (int) old('empresa_id')
    : ($cliente !== null ? $cliente->empresa_id : ($selectedEmpresaId ?? null));

$val = static function (string $field, mixed $default = '') use ($cliente, $prefill): string {
    $old = old($field);
    if ($old !== null) {
        return (string) $old;
    }

    if ($cliente !== null && isset($cliente->{$field})) {
        return (string) $cliente->{$field};
    }

    if (array_key_exists($field, $prefill) && $prefill[$field] !== null && $prefill[$field] !== '') {
        return (string) $prefill[$field];
    }

    return (string) $default;
};

$cnpjValue = old('cnpj') !== null
    ? (string) old('cnpj')
    : ($cliente !== null ? $cliente->getCnpjFormatado() : (string) ($prefill['cnpj'] ?? ''));

$cepValue = old('cep') !== null
    ? (string) old('cep')
    : ($cliente !== null ? $cliente->getCepFormatado() : '');

$isOrgaoPublico = old('is_orgao_publico') !== null
    ? (bool) old('is_orgao_publico')
    : ($cliente !== null ? (bool) $cliente->is_orgao_publico : false);

$logoUrl = $cliente?->getLogoUrl();
?>