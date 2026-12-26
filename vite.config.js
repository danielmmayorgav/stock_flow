import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

// Dentro de Docker el servidor escucha en todas las interfaces y el navegador
// se conecta por localhost:5173. Las carpetas montadas desde Windows requieren polling.
const inDocker = !!process.env.VITE_IN_DOCKER;

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/main.jsx'],
            refresh: true,
        }),
        react(),
    ],
    server: inDocker
        ? {
            host: '0.0.0.0',
            port: 5173,
            strictPort: true,
            hmr: { host: 'localhost' },
            watch: { usePolling: true, interval: 300 },
        }
        : undefined,
});
