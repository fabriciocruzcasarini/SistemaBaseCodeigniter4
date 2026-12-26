#!/usr/bin/env php
<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Acesso negado. Execute este instalador apenas via terminal (php install.php).');
}

const PROJECT_ROOT = __DIR__;
chdir(PROJECT_ROOT);

// -------------------------------------------------------------------------
// Helpers de terminal e execução
// -------------------------------------------------------------------------
function line(string $message = ''): void
{
    fwrite(STDOUT, $message . PHP_EOL);
}

function info(string $message): void
{
    line("\033[0;34m[INFO]\033[0m {$message}");
}

function success(string $message): void
{
    line("\033[0;32m[OK]\033[0m {$message}");
}

function warn(string $message): void
{
    line("\033[1;33m[AVISO]\033[0m {$message}");
}

function fail(string $message): never
{
    fwrite(STDERR, "\033[0;31m[ERRO]\033[0m {$message}" . PHP_EOL);
    exit(1);
}

function ask(string $prompt, string $default = ''): string
{
    $suffix = $default !== '' ? " [{$default}]" : '';
    fwrite(STDOUT, "{$prompt}{$suffix}: ");
    $input = fgets(STDIN);

    if ($input === false) {
        return $default;
    }

    $trimmed = trim($input);

    return $trimmed !== '' ? $trimmed : $default;
}

function askSecret(string $prompt): string
{
    fwrite(STDOUT, "{$prompt}: ");

    $isWindows = DIRECTORY_SEPARATOR === '\\';
    if (! $isWindows && function_exists('shell_exec')) {
        @shell_exec('stty -echo');
        $input = fgets(STDIN);
        @shell_exec('stty echo');
        fwrite(STDOUT, PHP_EOL);
    } else {
        $input = fgets(STDIN);
    }

    return $input === false ? '' : rtrim($input, "\r\n");
}

function confirm(string $prompt, bool $defaultYes = true): bool
{
    $hint  = $defaultYes ? 'S/n' : 's/N';
    $reply = strtolower(ask("{$prompt} [{$hint}]", $defaultYes ? 's' : 'n'));

    return in_array($reply, ['s', 'sim', 'y', 'yes'], true);
}

function runCommand(string $command, bool $fatalOnError = true): int
{
    $exitCode = 0;
    passthru($command, $exitCode);

    if ($fatalOnError && $exitCode !== 0) {
        fail("Falha ao executar comando (código {$exitCode}): {$command}");
    }

    return $exitCode;
}

function commandExists(string $binary): bool
{
    $check = DIRECTORY_SEPARATOR === '\\' ? 'where ' : 'command -v ';
    $out   = [];
    $code  = 0;
    exec($check . escapeshellarg($binary) . ' 2>&1', $out, $code);

    return $code === 0;
}

function quoteEnvValue(string $value): string
{
    if ($value === '') {
        return "''";
    }

    if (! str_contains($value, "'")) {
        return "'" . $value . "'";
    }

    $escaped = str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value);

    return '"' . $escaped . '"';
}

/**
 * Atualiza ou adiciona chaves no arquivo .env preservando o restante do arquivo.
 *
 * @param array<string, string> $updates
 */
function updateEnvFile(string $envPath, array $updates): void
{
    $content = file_get_contents($envPath);

    if ($content === false) {
        fail("Não foi possível ler o arquivo {$envPath}.");
    }

    foreach ($updates as $key => $value) {
        $pattern     = '/^[ \t]*#?[ \t]*' . preg_quote($key, '/') . '[ \t]*=.*$/m';
        $line        = $key . ' = ' . $value;
        $replacement = str_replace(['\\', '$'], ['\\\\', '\\$'], $line);

        if (preg_match($pattern, $content) === 1) {
            $updated = preg_replace($pattern, $replacement, $content, 1);
            if ($updated !== null) {
                $content = $updated;
            }
        } else {
            $content = rtrim($content) . PHP_EOL . $line . PHP_EOL;
        }
    }

    if (file_put_contents($envPath, $content) === false) {
        fail("Não foi possível gravar as alterações em {$envPath}.");
    }
}

/**
 * Cria as pastas graváveis obrigatórias do CodeIgniter 4 e de uploads.
 *
 * @param list<string> $directories
 */
function ensureWritableDirectories(array $directories): void
{
    foreach ($directories as $dir) {
        $fullPath = PROJECT_ROOT . DIRECTORY_SEPARATOR . $dir;
        if (! is_dir($fullPath) && ! mkdir($fullPath, 0775, true) && ! is_dir($fullPath)) {
            fail("Não foi possível criar o diretório: {$dir}");
        }
    }
}

/**
 * Aplica dono/grupo e permissões 775 + setgid nos diretórios graváveis (Linux/POSIX).
 */
function applyLinuxPermissions(string $ownerUser, string $webGroup): void
{
    if (DIRECTORY_SEPARATOR === '\\') {
        warn('Ambiente Windows detectado: etapa de chown/chmod ignorada.');

        return;
    }

    $paths = escapeshellarg(PROJECT_ROOT . '/writable') . ' ' . escapeshellarg(PROJECT_ROOT . '/public/uploads');
    $owner = escapeshellarg("{$ownerUser}:{$webGroup}");

    $prefix = (function_exists('posix_geteuid') && posix_geteuid() === 0) ? '' : 'sudo ';

    runCommand("{$prefix}chown -R {$owner} {$paths}");
    runCommand("{$prefix}chmod -R 775 {$paths}");
    runCommand("{$prefix}find {$paths} -type d -exec chmod g+s {} +");
}

// -------------------------------------------------------------------------
// Início do Instalador
// -------------------------------------------------------------------------
line("\033[0;34m============================================================\033[0m");
line("\033[0;34m   Instalador SGE Modular (PHP CLI — CI4 + Shield)          \033[0m");
line("\033[0;34m============================================================\033[0m");
line();

// 1. Validar pré-requisitos do projeto e extensões PHP
if (! is_file('spark') || ! is_file('composer.json')) {
    fail('Execute este arquivo na raiz do projeto CodeIgniter 4.');
}

$requiredExtensions = ['mysqli', 'intl', 'mbstring', 'json'];
$missingExtensions  = array_filter(
    $requiredExtensions,
    static fn (string $ext): bool => ! extension_loaded($ext)
);

if ($missingExtensions !== []) {
    fail('Extensões PHP obrigatórias ausentes: ' . implode(', ', $missingExtensions));
}

$ownerUser = getenv('SUDO_USER') ?: (getenv('USER') ?: get_current_user());

// 2. Coleta interativa de dados
$ciEnv = strtolower(ask('Ambiente (development/production)', 'development'));
if (! in_array($ciEnv, ['development', 'production'], true)) {
    fail("Ambiente inválido: use 'development' ou 'production'.");
}

$baseUrl = ask('URL base da aplicação (app.baseURL)', 'http://localhost:8081/');
if (! str_ends_with($baseUrl, '/')) {
    $baseUrl .= '/';
}

$dbHost = ask('Host do MySQL', 'localhost');
$dbPort = ask('Porta do MySQL', '3306');
if (! ctype_digit($dbPort)) {
    fail('Porta do MySQL inválida.');
}

$dbName = ask('Nome do banco de dados a criar', 'sge_db');
if (preg_match('/^[a-zA-Z0-9_]+$/', $dbName) !== 1) {
    fail('Nome do banco inválido. Use apenas letras, números e underscore (_).');
}

$dbUser = ask('Usuário do MySQL para o .env', 'root');
$dbPass = askSecret("Senha do usuário MySQL '{$dbUser}' (deixe vazio se não houver)");

$webGroup = 'www-data';
if (DIRECTORY_SEPARATOR !== '\\') {
    $webGroup = ask('Grupo do servidor web (Apache/Nginx)', 'www-data');
    if (function_exists('posix_getgrnam') && posix_getgrnam($webGroup) === false) {
        fail("Grupo do sistema '{$webGroup}' não encontrado.");
    }
}

line();
info('Resumo da instalação:');
line("  Diretório : " . PROJECT_ROOT);
line("  Ambiente  : {$ciEnv}");
line("  Base URL  : {$baseUrl}");
line("  Banco     : {$dbName} ({$dbHost}:{$dbPort}, usuário: {$dbUser})");
if (DIRECTORY_SEPARATOR !== '\\') {
    line("  Permissão : {$ownerUser}:{$webGroup}");
}
line();

if (! confirm('Confirmar e iniciar a instalação?', true)) {
    warn('Instalação cancelada pelo usuário.');
    exit(0);
}

// 3. Instalar dependências Composer (se vendor/ ainda não existir)
if (! is_file('vendor/autoload.php')) {
    if (! commandExists('composer')) {
        fail("Pasta vendor/ não encontrada e o comando 'composer' não está disponível.");
    }

    info('Instalando dependências do Composer...');
    $composerCmd = $ciEnv === 'production'
        ? 'composer install --no-dev --optimize-autoloader --no-interaction'
        : 'composer install --no-interaction';
    runCommand($composerCmd);
    success('Dependências do Composer instaladas.');
} else {
    info('Pasta vendor/ já existe. Pulando composer install.');
}

// 4. Criar diretórios graváveis e ajustar permissões
info('Criando diretórios graváveis...');
ensureWritableDirectories([
    'writable/cache',
    'writable/logs',
    'writable/session',
    'writable/uploads',
    'writable/debugbar',
    'public/uploads',
]);

info('Ajustando permissões de escrita...');
applyLinuxPermissions($ownerUser, $webGroup);
success('Pastas criadas e permissões ajustadas.');

// 5. Criar banco de dados MySQL via mysqli (com fallback para sudo mysql em localhost)
info("Criando banco de dados '{$dbName}' (utf8mb4_unicode_ci)...");
$createDbSql = "CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $mysqli = new mysqli($dbHost, $dbUser, $dbPass, '', (int) $dbPort);
    $mysqli->set_charset('utf8mb4');
    $mysqli->query($createDbSql);
    $mysqli->close();
    success("Banco de dados '{$dbName}' criado/validado via mysqli.");
} catch (mysqli_sql_exception $e) {
    $isLocalhost = in_array($dbHost, ['localhost', '127.0.0.1'], true);

    if ($isLocalhost && DIRECTORY_SEPARATOR !== '\\' && commandExists('mysql')) {
        warn("Conexão direta via mysqli falhou ({$e->getMessage()}); tentando via 'sudo mysql' (unix_socket)...");
        $prefix = (function_exists('posix_geteuid') && posix_geteuid() === 0) ? '' : 'sudo ';
        runCommand($prefix . 'mysql -e ' . escapeshellarg($createDbSql));
        success("Banco de dados '{$dbName}' criado via sudo mysql.");
    } else {
        fail("Não foi possível criar o banco '{$dbName}': {$e->getMessage()}");
    }
}

// 6. Preparar e atualizar arquivo .env
info('Configurando arquivo .env...');
$envPath = PROJECT_ROOT . '/.env';

if (is_file($envPath)) {
    $backupPath = PROJECT_ROOT . '/.env.backup.' . date('Ymd_His');
    copy($envPath, $backupPath);
    warn('Arquivo .env existente salvo em ' . basename($backupPath));
} elseif (is_file(PROJECT_ROOT . '/env')) {
    copy(PROJECT_ROOT . '/env', $envPath);
} else {
    $defaultEnv = <<<'ENV'
CI_ENVIRONMENT = development
app.baseURL = ''
app.defaultLocale = 'pt-BR'
app.appTimezone = 'America/Sao_Paulo'
app.forceGlobalSecureRequests = false
database.default.hostname = localhost
database.default.database =
database.default.username =
database.default.password =
database.default.DBDriver = MySQLi
database.default.DBPrefix =
database.default.port = 3306
encryption.key =
logger.threshold = 4

ENV;
    file_put_contents($envPath, $defaultEnv);
}

updateEnvFile($envPath, [
    'CI_ENVIRONMENT'            => $ciEnv,
    'app.baseURL'               => quoteEnvValue($baseUrl),
    'app.defaultLocale'         => "'pt-BR'",
    'app.appTimezone'           => "'America/Sao_Paulo'",
    'database.default.hostname' => quoteEnvValue($dbHost),
    'database.default.port'     => $dbPort,
    'database.default.database' => quoteEnvValue($dbName),
    'database.default.username' => quoteEnvValue($dbUser),
    'database.default.password' => quoteEnvValue($dbPass),
    'database.default.DBDriver' => 'MySQLi',
]);

if (DIRECTORY_SEPARATOR !== '\\') {
    @chmod($envPath, 0640);
    $prefix = (function_exists('posix_geteuid') && posix_geteuid() === 0) ? '' : 'sudo ';
    runCommand($prefix . 'chown ' . escapeshellarg("{$ownerUser}:{$webGroup}") . ' ' . escapeshellarg($envPath));
}

$phpBin = escapeshellarg(PHP_BINARY);
$envNow = (string) file_get_contents($envPath);

if (preg_match('/^[ \t]*encryption\.key[ \t]*=[ \t]*\S+/m', $envNow) !== 1) {
    info('Gerando chave de criptografia (encryption.key)...');
    runCommand("{$phpBin} spark key:generate --force");
}
success('Arquivo .env configurado.');

// 7. Executar Migrations e limpar cache
info('Executando migrations em todos os namespaces...');
runCommand("{$phpBin} spark migrate --all");
runCommand("{$phpBin} spark migrate:status");
runCommand("{$phpBin} spark cache:clear");
success('Migrations aplicadas e cache limpo.');

// 8. Opcional: criar usuário inicial Superadmin (Shield)
line();
if (confirm('Deseja criar agora o usuário inicial Superadmin (Shield)?', true)) {
    $adminUser  = ask('Username do Superadmin', 'admin');
    $adminEmail = ask('E-mail do Superadmin', 'admin@exemplo.local');

    runCommand(sprintf(
        '%s spark shield:user create -n %s -e %s',
        $phpBin,
        escapeshellarg($adminUser),
        escapeshellarg($adminEmail)
    ));
    runCommand(sprintf('%s spark shield:user activate -n %s', $phpBin, escapeshellarg($adminUser)));
    runCommand(sprintf('%s spark shield:user addgroup -n %s -g superadmin', $phpBin, escapeshellarg($adminUser)));
    success("Superadmin '{$adminUser}' criado, ativado e vinculado ao grupo superadmin.");
}

// Reaplica permissões caso o Spark CLI tenha criado arquivos em writable/logs ou writable/cache
applyLinuxPermissions($ownerUser, $webGroup);

line();
line("\033[0;32m============================================================\033[0m");
line("\033[0;32m   Instalação concluída com sucesso!                        \033[0m");
line("\033[0;32m   URL configurada: {$baseUrl}\033[0m");
line("\033[0;32m============================================================\033[0m");