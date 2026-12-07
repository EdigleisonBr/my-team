# Meu Time

Plataforma de gestão de times de futebol amador, vendida por assinatura.
A especificação completa está em `C:\Develop\Projects\docs\especificacao-meu-time.md`.

## Ambiente local

Requisitos: PHP 8.2 (XAMPP, com `gd`, `intl`, `pdo_mysql`, `pdo_sqlite`), Composer 2, Node 22 e MySQL/MariaDB do XAMPP.

```bash
composer install
npm install
cp .env.example .env        # preencher banco e PLATFORM_ADMIN_*
php artisan key:generate
php artisan migrate --seed  # cria o administrador da plataforma
npm run build               # ou npm run dev durante o desenvolvimento
php artisan serve
```

## Qualidade

```bash
php artisan test      # PHPUnit com SQLite em memória
./vendor/bin/pint     # PSR-12 / preset laravel
```

## Organização

- O tema Sneat (já na cor verde-petróleo `#0f766e`) fica compilado em `public/assets/sneat/` e **não** passa pelo Vite.
- O Vite compila só o código próprio: `resources/css/public.css`, `resources/css/admin.css` e `resources/js/admin/*.js`.
- A fonte Public Sans é servida localmente (`public/assets/sneat/vendor/fonts/public-sans/`, licença OFL).
- Escudos enviados ficam em `public/uploads/shields/` (fora do git).
- Código em inglês; comentários e textos da interface em português (seção 9 da especificação).
