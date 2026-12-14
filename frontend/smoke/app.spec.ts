import { expect, test } from '@playwright/test';

test('сайт загружается и показывает типы встреч', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => errors.push(error.message));

    const response = await page.goto('/');
    expect(response?.status()).toBe(200);

    await expect(page.getByRole('heading', { name: 'Выберите тип встречи' })).toBeVisible();
    await expect(page.getByRole('link', { name: /Знакомство/ })).toBeVisible();
    await expect(page.getByRole('link', { name: /Консультация/ })).toBeVisible();
    await expect(page.getByRole('link', { name: /Разбор проекта/ })).toBeVisible();

    expect(errors).toEqual([]);
});

test('клик по типу встречи ведёт на страницу записи', async ({ page }) => {
    await page.goto('/');

    await page.getByRole('link', { name: /Консультация/ }).click();

    await expect(page).toHaveURL(/\/book\/consultation$/);
    await expect(page.getByRole('heading', { name: 'Запись на встречу' })).toBeVisible();
});

test('ссылка «Владелец» ведёт на страницу владельца', async ({ page }) => {
    await page.goto('/');

    await page.getByRole('link', { name: 'Владелец' }).click();

    await expect(page).toHaveURL(/\/owner$/);
    await expect(page.getByRole('heading', { name: 'Страница владельца' })).toBeVisible();
});

test('при ошибке загрузки можно повторить запрос', async ({ page }) => {
    await page.route('**/api/meeting-types', (route) => route.abort());
    await page.goto('/');

    await expect(page.getByText('Не удалось загрузить типы встреч')).toBeVisible();

    await page.unroute('**/api/meeting-types');
    await page.getByRole('button', { name: 'Повторить' }).click();

    await expect(page.getByRole('link', { name: /Знакомство/ })).toBeVisible();
});
