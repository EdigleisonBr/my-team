# Deploy do Meu Time na Hostinger

Roteiro da seção 12 da especificação, na ordem em que as coisas acontecem.

- **Endereço final:** `https://meu-time.brtech.dev.br`
- **Plano:** Premium Web Hosting (SSH e Composer 2, sem root).

> Senhas (banco, e-mail, administrador) só no `.env` do servidor. Nunca no Git, em prints ou em mensagens.

---

## Parte 1 · No hPanel (uma vez)

1. **PHP:** em *Avançado → Configuração do PHP*, escolher **PHP 8.2**. Habilitar as extensões `gd`, `intl`, `mbstring`, `pdo_mysql`, `fileinfo` e `zip`.
2. **Banco:** em *Bancos de dados → MySQL*, criar o banco e o usuário. Anotar os três dados: o nome do banco e o usuário (os dois levam o prefixo da conta, ex.: `u123456789_meutime`) e a senha.
3. **E-mail:** em *E-mails*, criar a caixa `nao-responda@brtech.dev.br` e anotar a senha.
4. **DNS:** em *Domínios → brtech.dev.br → DNS*, conferir se existem os registros **SPF**, **DKIM** e **DMARC**. Sem eles, os convites tendem a cair no spam.
5. **SSH:** em *Avançado → Acesso SSH*, ativar o acesso e anotar o comando de conexão (host, porta e usuário).
6. **Subdomínio:** em *Domínios → Subdomínios*, criar `meu-time` em `brtech.dev.br`. Anotar a **pasta** que o hPanel mostra para ele; ela é usada na Parte 2, passo 5.

## Parte 2 · Pelo SSH (primeira instalação)

```bash
# 1. Conferir o PHP da linha de comando (tem de ser 8.2)
php -v
# Se não for 8.2, use o caminho completo, ex.: /opt/alt/php82/usr/bin/php

# 2. Baixar o código FORA da pasta pública
cd ~
git clone https://github.com/EdigleisonBr/my-team.git meu-time
cd meu-time

# 3. Dependências do PHP
composer install --no-dev --optimize-autoloader

# 4. Configuração
cp deploy/env.production.example .env
nano .env        # preencher banco, e-mail, administrador da plataforma e WhatsApp de vendas
php artisan key:generate

# 5. Expor só a pasta public no subdomínio.
#    Troque PASTA_DO_SUBDOMINIO pela pasta anotada na Parte 1, passo 6.
rm -rf PASTA_DO_SUBDOMINIO
ln -s ~/meu-time/public PASTA_DO_SUBDOMINIO

# 6. Banco e administrador da plataforma
php artisan migrate --force
php artisan db:seed --class=PlatformAdminSeeder --force

# 7. O CSS/JS compilado (public/build) já vem no Git: nada a fazer

# 8. Pasta dos escudos e caches de produção
mkdir -p public/uploads/shields && chmod 775 public/uploads/shields
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Depois do passo 6, a senha do administrador da plataforma pode sair do `.env`. Apague o valor de `PLATFORM_ADMIN_PASSWORD` e rode `php artisan config:cache`.

## Parte 3 · Conferência após a instalação

- [ ] `https://meu-time.brtech.dev.br` abre a página inicial com o cadeado (HTTPS). Se não abrir, ativar o SSL do subdomínio no hPanel.
- [ ] Entrar como administrador da plataforma e cadastrar o **Nonô FC** como primeiro cliente.
- [ ] O convite chega por e-mail, fora do spam, e o link define a senha.
- [ ] Fazer o passo a passo do primeiro acesso e enviar o escudo.
- [ ] Mandar o link do time num grupo do WhatsApp e ver se a prévia mostra o **escudo** e o resumo.
- [ ] Uma URL inexistente mostra "Página não encontrada" em português (nada de tela técnica do Laravel).

## Parte 4 · Atualizações

1. Na sua máquina, rode `npm run build` sempre que mudar CSS ou JS. Faça o commit da pasta `public/build` junto com a mudança e o push.
2. Pelo SSH, rode:

```bash
cd ~/meu-time && bash deploy/update.sh
```

O script faz isto:

- `git pull`;
- coloca o site em manutenção (página "Em manutenção");
- `composer install`;
- roda as migrations;
- garante a pasta dos escudos;
- refaz os caches;
- tira o site da manutenção.

Se `public/build` não existir (alguém esqueceu o build no commit), ele para antes de mexer em qualquer coisa.

## Backup (RNF-06)

- O banco entra no backup automático da Hostinger. Recomenda-se exportar o banco também, toda semana (*Bancos de dados → phpMyAdmin → Exportar*).
- Os escudos enviados ficam em `~/meu-time/public/uploads/shields` e **não** estão no Git. Copie essa pasta junto com o banco.
- Os logs ficam em `~/meu-time/storage/logs`, um arquivo por dia, guardados por 14 dias.
