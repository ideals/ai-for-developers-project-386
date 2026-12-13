import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: './smoke',
    use: {
        baseURL: process.env.SMOKE_BASE_URL ?? 'http://localhost:8080',
    },
});
