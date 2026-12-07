#!/usr/bin/env bash
# Atualiza o Meu Time no servidor (Hostinger, via SSH): bash deploy/update.sh
# Pressupõe o repositório em ~/meu-time e o .env de produção já preenchido.
set -euo pipefail
cd "$(dirname "$0")/.."

echo "==> Baixando a versão nova"
git pull --ff-only

# O CSS/JS compilado (public/build) vem no Git: é gerado na máquina local com "npm run build" e commitado
if [ ! -f public/build/manifest.json ]; then
  echo "ERRO: public/build/manifest.json não existe. Rode 'npm run build' na sua máquina, faça o commit de public/build e o push." >&2
  exit 1
fi

echo "==> Modo manutenção"
php artisan down --retry=30 || true
trap 'php artisan up' EXIT

echo "==> Dependências do PHP"
composer install --no-dev --optimize-autoloader --no-interaction

echo "==> Banco de dados"
php artisan migrate --force

echo "==> Pasta dos escudos"
mkdir -p public/uploads/shields
chmod 775 public/uploads/shields

echo "==> Caches de produção"
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Pronto"
