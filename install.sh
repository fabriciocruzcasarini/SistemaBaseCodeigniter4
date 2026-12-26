#!/usr/bin/env bash
set -euo pipefail

# Sempre executa a partir da raiz do projeto
PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$PROJECT_ROOT"

# Cores para saída no terminal
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

info()    { echo -e "${BLUE}[INFO]${NC} $*"; }
success() { echo -e "${GREEN}[OK]${NC} $*"; }
warn()    { echo -e "${YELLOW}[AVISO]${NC} $*"; }
error()   { echo -e "${RED}[ERRO]${NC} $*" >&2; exit 1; }

require_cmd() {
    command -v "$1" >/dev/null 2>&1 || error "Comando obrigatório não encontrado: '$1'. Instale-o antes de continuar."
}

echo -e "${BLUE}============================================================${NC}"
echo -e "${BLUE}   Instalador SGE Modular (CodeIgniter 4 + Shield)          ${NC}"
echo -e "${BLUE}============================================================${NC}"
echo

# 1. Pré-requisitos
require_cmd php
require_cmd composer
require_cmd mysql

if [[ ! -f "spark" || ! -f "composer.json" ]]; then
    error "Execute este script a partir da raiz do projeto CodeIgniter 4."
fi

OWNER_USER="${SUDO_USER:-$USER}"
DEFAULT_BASE_URL="http://localhost:8081/"

# 2. Coleta interativa de parâmetros
read -rp "Ambiente (development/production) [development]: " CI_ENV
CI_ENV="${CI_ENV:-development}"
if [[ "$CI_ENV" != "development" && "$CI_ENV" != "production" ]]; then
    error "Ambiente inválido: use 'development' ou 'production'."
fi

read -rp "URL base da aplicação (app.baseURL) [${DEFAULT_BASE_URL}]: " BASE_URL
BASE_URL="${BASE_URL:-$DEFAULT_BASE_URL}"
# Garante barra final exigida pelo CodeIgniter 4
[[ "$BASE_URL" != */ ]] && BASE_URL="${BASE_URL}/"

read -rp "Host do MySQL [localhost]: " DB_HOST
DB_HOST="${DB_HOST:-localhost}"

read -rp "Porta do MySQL [3306]: " DB_PORT
DB_PORT="${DB_PORT:-3306}"
if [[ ! "$DB_PORT" =~ ^[0-9]+$ ]]; then
    error "Porta do MySQL inválida."
fi

read -rp "Nome do banco de dados a criar [sge_db]: " DB_NAME
DB_NAME="${DB_NAME:-sge_db}"
if [[ ! "$DB_NAME" =~ ^[a-zA-Z0-9_]+$ ]]; then
    error "Nome de banco inválido. Use apenas letras, números e underscore (_)."
fi

read -rp "Usuário do MySQL para o .env [root]: " DB_USER
DB_USER="${DB_USER:-root}"

read -rsp "Senha do usuário MySQL '${DB_USER}' (deixe vazio se não houver): " DB_PASS
echo

read -rp "Grupo do servidor web (Apache/Nginx) [www-data]: " WEB_GROUP
WEB_GROUP="${WEB_GROUP:-www-data}"

if ! getent group "$WEB_GROUP" >/dev/null 2>&1; then
    error "Grupo do sistema '${WEB_GROUP}' não encontrado."
fi

echo
info "Resumo da configuração:"
echo "  Diretório : $PROJECT_ROOT"
echo "  Ambiente  : $CI_ENV"
echo "  Base URL  : $BASE_URL"
echo "  Banco     : ${DB_NAME} (${DB_HOST}:${DB_PORT}, usuário: ${DB_USER})"
echo "  Permissão : ${OWNER_USER}:${WEB_GROUP}"
echo
read -rp "Confirmar e iniciar a instalação? [S/n]: " CONFIRM
CONFIRM="${CONFIRM:-S}"
if [[ ! "$CONFIRM" =~ ^[SsYy]$ ]]; then
    warn "Instalação cancelada pelo usuário."
    exit 0
fi

# 3. Instalar dependências Composer (se ainda não existir vendor/)
if [[ ! -f "vendor/autoload.php" ]]; then
    info "Instalando dependências do Composer..."
    if [[ "$CI_ENV" == "production" ]]; then
        composer install --no-dev --optimize-autoloader --no-interaction
    else
        composer install --no-interaction
    fi
    success "Dependências do Composer instaladas."
else
    info "Pasta vendor/ já existe. Pulando composer install."
fi

# 4. Criar diretórios graváveis e ajustar permissões
info "Criando diretórios graváveis e ajustando permissões..."
mkdir -p writable/{cache,logs,session,uploads,debugbar} public/uploads

sudo chown -R "${OWNER_USER}:${WEB_GROUP}" writable public/uploads
sudo chmod -R 775 writable public/uploads
# Define setgid nos diretórios para que arquivos futuros herdem o grupo do servidor web
sudo find writable public/uploads -type d -exec chmod g+s {} +
success "Pastas criadas e permissões ajustadas (${OWNER_USER}:${WEB_GROUP}, 775/g+s)."

# 5. Criar banco de dados MySQL
info "Criando banco de dados '${DB_NAME}' (utf8mb4_unicode_ci)..."
CREATE_DB_SQL="CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

if MYSQL_PWD="$DB_PASS" mysql -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -e "$CREATE_DB_SQL" 2>/dev/null; then
    success "Banco de dados '${DB_NAME}' pronto."
elif [[ "$DB_HOST" == "localhost" || "$DB_HOST" == "127.0.0.1" ]]; then
    warn "Conexão direta falhou; tentando criar via 'sudo mysql' (unix_socket)..."
    sudo mysql -e "$CREATE_DB_SQL" \
        || error "Não foi possível criar o banco '${DB_NAME}'. Verifique o usuário/senha do MySQL."
    success "Banco de dados '${DB_NAME}' criado via sudo mysql."
else
    error "Não foi possível conectar ao MySQL em ${DB_HOST}:${DB_PORT} com o usuário '${DB_USER}'."
fi

# 6. Preparar e atualizar o arquivo .env
info "Configurando arquivo .env..."
if [[ -f ".env" ]]; then
    BACKUP_ENV=".env.backup.$(date +%Y%m%d_%H%M%S)"
    cp .env "$BACKUP_ENV"
    warn "Arquivo .env existente salvo em ${BACKUP_ENV}."
elif [[ -f "env" ]]; then
    cp env .env
else
    cat << 'ENVEOF' > .env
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
ENVEOF
fi

ENV_CI_ENVIRONMENT="$CI_ENV" \
ENV_BASE_URL="$BASE_URL" \
ENV_DB_HOST="$DB_HOST" \
ENV_DB_PORT="$DB_PORT" \
ENV_DB_NAME="$DB_NAME" \
ENV_DB_USER="$DB_USER" \
ENV_DB_PASS="$DB_PASS" \
php -r '
$file = ".env";
$content = file_get_contents($file);
if ($content === false) {
    fwrite(STDERR, "Falha ao ler .env\n");
    exit(1);
}

$quote = static function (string $val): string {
    if ($val === "") {
        return "'\'''\''";
    }
    if (! str_contains($val, "'\''")) {
        return "'\''" . $val . "'\''";
    }
    $escaped = str_replace(["\\", "\"", "$"], ["\\\\", "\\\"", "\\$"], $val);
    return "\"" . $escaped . "\"";
};

$updates = [
    "CI_ENVIRONMENT"             => getenv("ENV_CI_ENVIRONMENT"),
    "app.baseURL"                => $quote((string) getenv("ENV_BASE_URL")),
    "app.defaultLocale"          => "'\''pt-BR'\''",
    "app.appTimezone"            => "'\''America/Sao_Paulo'\''",
    "database.default.hostname"  => $quote((string) getenv("ENV_DB_HOST")),
    "database.default.port"      => (string) getenv("ENV_DB_PORT"),
    "database.default.database"  => $quote((string) getenv("ENV_DB_NAME")),
    "database.default.username"  => $quote((string) getenv("ENV_DB_USER")),
    "database.default.password"  => $quote((string) getenv("ENV_DB_PASS")),
    "database.default.DBDriver"  => "MySQLi",
];

foreach ($updates as $key => $value) {
    $pattern = "/^[ \t]*#?[ \t]*" . preg_quote($key, "/") . "[ \t]*=.*$/m";
    $line    = $key . " = " . $value;
    if (preg_match($pattern, $content) === 1) {
        $content = preg_replace($pattern, str_replace(["\\", "$"], ["\\\\", "\\$"], $line), $content, 1);
    } else {
        $content = rtrim($content) . "\n" . $line . "\n";
    }
}

file_put_contents($file, $content);
'

chmod 640 .env
sudo chown "${OWNER_USER}:${WEB_GROUP}" .env

# Gera encryption.key se ainda estiver vazia
if ! grep -Eq '^[[:space:]]*encryption\.key[[:space:]]*=[[:space:]]*[^[:space:]]+' .env; then
    info "Gerando chave de criptografia (encryption.key)..."
    php spark key:generate --force
fi
success "Arquivo .env configurado."

# 7. Rodar todas as Migrations
info "Executando migrations em todos os namespaces..."
php spark migrate --all
php spark migrate:status
php spark cache:clear
success "Migrations executadas e cache limpo."

# 8. Opcional: criar usuário Superadmin do Shield
echo
read -rp "Deseja criar agora o usuário inicial Superadmin (Shield)? [S/n]: " CREATE_ADMIN
CREATE_ADMIN="${CREATE_ADMIN:-S}"
if [[ "$CREATE_ADMIN" =~ ^[SsYy]$ ]]; then
    read -rp "Username do Superadmin [admin]: " ADMIN_USER
    ADMIN_USER="${ADMIN_USER:-admin}"

    read -rp "E-mail do Superadmin [admin@exemplo.local]: " ADMIN_EMAIL
    ADMIN_EMAIL="${ADMIN_EMAIL:-admin@exemplo.local}"

    php spark shield:user create -n "$ADMIN_USER" -e "$ADMIN_EMAIL"
    php spark shield:user activate -n "$ADMIN_USER"
    php spark shield:user addgroup -n "$ADMIN_USER" -g superadmin
    success "Superadmin '${ADMIN_USER}' criado, ativado e vinculado ao grupo superadmin."
fi

# Reaplica permissões nos arquivos de log/cache gerados durante o Spark CLI
sudo chown -R "${OWNER_USER}:${WEB_GROUP}" writable public/uploads
sudo chmod -R 775 writable public/uploads

echo
echo -e "${GREEN}============================================================${NC}"
echo -e "${GREEN}   Instalação concluída com sucesso!                        ${NC}"
echo -e "${GREEN}   URL configurada: ${BASE_URL}                             ${NC}"
echo -e "${GREEN}============================================================${NC}"