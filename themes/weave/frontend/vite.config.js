import { defineConfig } from 'vite';

export default defineConfig({
    input: ['css/main.css', 'css/critical.css'],
    base: './',
    server: {
        host: '127.0.0.1',
        port: 8049,
    },
    build: {
        outDir: '../dist',
        emptyOutDir: false,
        manifest: true,
    },
});
