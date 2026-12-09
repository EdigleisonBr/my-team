# Deploy do Meu Time na Hostinger

Roteiro da seção 12 da especificação, na ordem em que as coisas acontecem.

- **Endereço final:** `https://meu-time.brtech.dev.br`
- **Plano:** Premium Web Hosting (SSH e Composer 2, sem root).

> Senhas (banco, e-mail, administrador) só no `.env` do servidor. Nunca no Git, em prints ou em mensagens.

---

## Parte 1 · No hPanel (uma vez)

1. **PHP:** em *Avançado → Configuração do PHP*, escolher **PHP 8.2**. Habilitar as extensões `gd`, `intl`, `mbstring`, `pdo_mysql`, `fileinfo` e `zip`.
2. **Banco:** em *Bancos de dados → MySQL*, criar o banco e o usuário. Anotar os três dados: o nome do banco e o usuário (os dois levam o prefixo da conta, ex.: `u123456789_meutime`) e a senha.
3. **E-mail:** em *E-mails*, criar a caixa `nao-responda@brtech.dev.br` e anotar a senha. O convite principal vai pelo WhatsApp; o e-mail só é usado quando o administrador tem e-mail cadastrado e em "Esqueci a senha".
4. **DNS:** em *Domínios → brtech.dev.br → DNS*, conferir se existem os registros **SPF**, **DKIM** e **DMARC**. Sem eles, os e-mails tendem a cair no spam.
5. **SSH:** em *Avançado → Acesso SSH*, ativar o acesso e anotar o comando de conexão (host, porta e usuário). Para publicar sem digitar senha, cadastrar ali a **chave pública** SSH da máquina que faz o deploy (veja a Parte 4).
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
- [ ] Entrar como administrador da plataforma e cadastrar o **Nonô FC** como primeiro cliente, com o **celular** do responsável (o e-mail é opcional).
- [ ] Na tela do time, o botão **WhatsApp** do administrador abre a conversa com a mensagem do convite. Conferir que o link aparece **clicável** no WhatsApp (sem caracteres estranhos).
- [ ] O link abre a tela "Criar senha", mostra o celular do administrador e, depois de salvar, já entra na área do time.
- [ ] Sair e entrar de novo com o **celular** (qualquer formato: `16991335152` ou `(16) 99133-5152`) e a senha.
- [ ] O mesmo link, aberto de novo, mostra "Este link já foi usado".
- [ ] Gerar um link de **nova senha** para o administrador: a senha antiga continua valendo até a nova ser criada.
- [ ] Se o administrador tiver e-mail, o link também chega por e-mail, fora do spam.- [ ] Fazer o passo a passo do primeiro acesso e enviar o escudo.
- [ ] Na página pública do time, com pelo menos 2 jogos com gol, o botão **▶ Evolução** do card de artilharia abre o replay.
- [ ] Mandar o link do time num grupo do WhatsApp e ver se a prévia mostra o **escudo** e o resumo.
- [ ] Uma URL inexistente mostra "Página não encontrada" em português (nada de tela técnica do Laravel).

## Parte 4 · Atualizações

1. Na sua máquina, rode `vendor/bin/pint` e `php artisan test`. Rode também `npm run build` sempre que mudar CSS ou JS. Faça o commit da pasta `public/build` junto com a mudança e o push.
2. Pelo SSH, rode:

```bash
cd ~/meu-time && bash deploy/update.sh
```

Para publicar direto da sua máquina, sem abrir o terminal do servidor:

- Crie uma chave SSH só para o deploy:
  ```bash
  ssh-keygen -t ed25519 -f ~/.ssh/meu_time_hostinger
  ```
- Cadastre o conteúdo de `~/.ssh/meu_time_hostinger.pub` no hPanel (*Avançado → Acesso SSH → Chaves SSH*).
- Adicione um atalho em `~/.ssh/config`. Use o host, a porta e o usuário da Parte 1, passo 5:

```
Host meu-time-prod
    HostName IP_DO_SERVIDOR
    Port PORTA
    User USUARIO
    IdentityFile ~/.ssh/meu_time_hostinger
```

A partir daí, um comando faz o deploy:

```bash
ssh -o BatchMode=yes meu-time-prod "cd ~/meu-time && bash deploy/update.sh"
```

`BatchMode=yes` faz o comando falhar em vez de ficar esperando uma senha.

Depois de cada deploy, confira:

- se a página inicial e o `/login` respondem;
- se o último commit no servidor é o mesmo da sua máquina:
  ```bash
  ssh meu-time-prod "cd ~/meu-time && git log --oneline -1"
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

## Copiar os dados de produção para a máquina local

Útil para validar mudanças com dados reais. A cópia **só lê** o servidor.

**Atenção:** ela traz dados pessoais (celulares, e-mails, aniversários) e **substitui** o banco local. Antes, faça um backup do banco local com `mysqldump`.

1. **Exportar o banco do servidor.** Na hospedagem o PHP não pode chamar programas (`passthru` e afins estão bloqueados). Por isso o `mysqldump` roda pelo shell, com as credenciais lidas do `.env` sem serem exibidas: `MYSQL_PWD` vem do `config('database.connections.mysql')`. O resultado vai para a saída padrão e é gravado na máquina local, nunca no servidor.
2. **Ajustar a primeira linha do arquivo.** O MariaDB do servidor começa o arquivo com `/*M!999999\- enable the sandbox mode */`, que o cliente MySQL do XAMPP não entende. Apague essa linha antes de importar.
3. **Importar no banco local** e esvaziar `sessions`, `cache` e `cache_locks`.
4. **Baixar os escudos:**
   ```bash
   ssh meu-time-prod "cd ~/meu-time/public/uploads/shields && tar cf - --exclude=.gitkeep ." > shields.tar
   tar --force-local -xf shields.tar -C public/uploads/shields
   ```
   O `--force-local` é necessário no Windows, senão o `tar` confunde `C:` com um servidor.
5. **Apagar os arquivos intermediários** (`.sql` e `.tar`): eles têm dados reais.

O login local passa a ser o mesmo de produção.