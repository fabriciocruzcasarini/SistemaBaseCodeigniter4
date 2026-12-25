<?php
$contrato = $contrato ?? null;
$prefill  = $prefill ?? [];
$errors   = session('errors') ?? [];

$val = static function (string $field, mixed $default = '') use ($contrato, $prefill): string {
    $old = old($field);
    if ($old !== null) {
        return (string) $old;
    }

    if ($contrato !== null && isset($contrato->{$field})) {
        return (string) $contrato->{$field};
    }

    if (array_key_exists($field, $prefill) && $prefill[$field] !== null && $prefill[$field] !== '') {
        return (string) $prefill[$field];
    }

    return (string) $default;
};

$moneyVal = static function (string $field) use ($contrato, $prefill): string {
    $old = old($field);
    if ($old !== null) {
        return (string) $old;
    }

    if ($contrato !== null && $contrato->{$field} !== null) {
        return number_format((float) $contrato->{$field}, 2, ',', '.');
    }

    if (array_key_exists($field, $prefill) && $prefill[$field] !== null && $prefill[$field] !== '') {
        return (string) $prefill[$field];
    }

    return '';
};

$renovacaoAuto = old('renovacao_automatica') !== null
    ? (bool) old('renovacao_automatica')
    : ($contrato !== null ? (bool) $contrato->renovacao_automatica : false);
?>