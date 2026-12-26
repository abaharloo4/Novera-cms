import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
    publicDir: false,
    plugins: [
        react({
            jsxRuntime: 'classic',
        }),
    ],
    build: {
        outDir: 'public',
        emptyOutDir: false,
        lib: {
            entry: 'resources/editor/main.tsx',
            name: 'NoveraBuilderPro',
            formats: ['iife'],
            fileName: () => 'editor.js',
        },
        rollupOptions: {
            external: ['react', 'react-dom'],
            output: {
                globals: {
                    react: '__NOVERA_REACT__',
                    'react-dom': '__NOVERA_REACT_DOM__',
                },
            },
        },
    },
});
