import { expect, test } from '@playwright/test';

test('сайт загружается и отображается', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => errors.push(error.message));

    const response = await page.goto('/');
    expect(response?.status()).toBe(200);

    await expect(page.getByRole('heading', { name: 'Vite + Mantine + Docker' })).toBeVisible();
    await expect(page.getByRole('button', { name: /Счетчик кликов: 0/ })).toBeVisible();

    expect(errors).toEqual([]);
});

test('React реагирует на клик', async ({ page }) => {
    await page.goto('/');

    await page.getByRole('button', { name: /Счетчик кликов/ }).click();

    await expect(page.getByRole('button', { name: 'Счетчик кликов: 1' })).toBeVisible();
});
