import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/pages/home.js',
                'resources/js/pages/lobby.js',
                'resources/js/pages/play.js',
                'resources/js/pages/result.js',
                'resources/js/pages/admin-dashboard.js',
                'resources/js/pages/admin-questions.js',
                'resources/js/pages/admin-templates.js',
                'resources/js/pages/admin-lobby.js',
                'resources/js/pages/admin-live.js',
                'resources/js/pages/admin-results.js',
                'resources/js/pages/admin-login.js',
                'resources/js/pages/admin-report.js',
                'resources/js/pages/admin-users.js',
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
