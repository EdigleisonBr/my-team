import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// O Vite compila só o código próprio; o Sneat fica em public/assets/sneat já compilado
export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/public.css',
                'resources/css/admin.css',
                'resources/js/admin/app.js',
                'resources/js/public/club.js',
                'resources/js/public/home.js',
                'resources/js/platform/teams.js',
                'resources/js/platform/clubs.js',
                'resources/js/auth.js',
                'resources/js/admin/club-form.js',
                'resources/js/admin/athletes.js',
                'resources/js/admin/competitions.js',
                'resources/js/admin/opponents.js',
                'resources/js/admin/matches.js',
                'resources/js/admin/match-form.js',
                'resources/js/admin/match-goals.js',
            ],
            refresh: true,
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
