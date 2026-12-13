import { configDefaults, defineConfig } from 'vitest/config';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [react()],
    server: {
        host: true, // Прослушивание на 0.0.0.0 (доступ извне контейнера)
        port: 5173,
        strictPort: true,
        watch: {
            usePolling: true, // Гарантирует работу Hot Reload в Docker
            interval: 100,
        },
    },
    test: {
        // Каталог smoke содержит тесты Playwright, их запускает `npm run test:smoke`.
        exclude: [...configDefaults.exclude, 'smoke/**'],
        passWithNoTests: true,
    },
});
