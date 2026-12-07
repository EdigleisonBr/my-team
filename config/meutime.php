<?php

return [

    // Slugs que não podem ser usados por times clientes (RN-S03)
    'reserved_slugs' => [
        'admin', 'platform', 'login', 'logout', 'password', 'invite', 'api', 'assets',
        'build', 'uploads', 'storage', 'up', 'health', 'sitemap', 'robots',
    ],

    // WhatsApp do botão "Quero assinar" da página inicial (formato wa.me)
    'sales_whatsapp' => env('MEUTIME_SALES_WHATSAPP', ''),

    // Limites de upload de escudo (seção 8.5)
    'shield' => [
        'max_kb' => 2048,
        'size' => 256,
        'directory' => 'uploads/shields', // relativo a public/ (disco "shields")
    ],

    // Administrador da plataforma criado pelo PlatformAdminSeeder
    'platform_admin' => [
        'name' => env('PLATFORM_ADMIN_NAME'),
        'email' => env('PLATFORM_ADMIN_EMAIL'),
        'password' => env('PLATFORM_ADMIN_PASSWORD'),
    ],

    // Cor primária do sistema, usada quando o time não tem cores cadastradas
    'default_colors' => [
        'primary' => '#0f766e',
        'secondary' => '#ffffff',
        'dark' => '#134e4a',
    ],

];
