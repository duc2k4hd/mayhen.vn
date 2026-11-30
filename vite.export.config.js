import { defineConfig } from 'vite';

/**
 * Bộ xuất video client-side (PixiJS + Mediabunny + WebCodecs).
 * Build cục bộ rồi commit/upload kết quả: shared hosting cPanel KHÔNG cần Node.js hay npm.
 *   npm run build:export  →  public/assets/client/js/export/
 */
export default defineConfig({
    publicDir: false,
    base: './',
    build: {
        outDir: 'public/assets/client/js/export',
        emptyOutDir: true,
        target: 'es2022',
        modulePreload: false,
        sourcemap: false,
        rollupOptions: {
            input: 'resources/js/slideshow-export/entry.js',
            preserveEntrySignatures: 'strict',
            output: {
                format: 'es',
                entryFileNames: 'slideshow-export.js',
                chunkFileNames: 'chunks/[name]-[hash].js',
            },
        },
    },
});
