# AGENTS.md

Учебный проект Хекслета: календарь бронирования звонков (владелец создаёт типы встреч, гости записываются на слоты). Спецификация в `README.md`. Приложение пока каркас: один контроллер `/api/test` и демо-страница `App.tsx` на Vite + Mantine.

Родительский `../AGENTS.md` содержит общие правила для Symfony. Они действуют для `backend/`.

## Структура

- `backend/`: Symfony 8.2, PHP 8.5, пакетов для работы с БД пока нет (Doctrine не установлен). `DATABASE_URL` задан только в `docker-compose.yaml`.
- `frontend/`: React 18, Mantine 7, Vite 8, ESLint 10 (flat-конфиг `eslint.config.ts`). С API пока не связан.
- `docker/`: nginx отдаёт `backend/public` и направляет `/api` в PHP-FPM. Все остальные пути идут на dev-сервер Vite. Приложение доступно на `http://localhost:8080`, Vite напрямую на `:5173`.
- `.github/workflows/hexlet-check.yml` генерируется Хекслетом. Не редактировать и не удалять.

## Команды

- Запуск: `docker compose up -d`. В Dockerfile контейнера `frontend` команда `npm install` закомментирована, а `./frontend` примонтирован как том. Перед первым запуском выполните `npm install` в `frontend/` на хосте или в контейнере.
- Команды бэкенда выполняются в контейнере: `docker compose exec backend php bin/console ...`. Контейнер работает под uid 1000.
- Полная проверка кода бэкенда осуществляется командой `mise run check-php`, в неё входят как линтеры, так и юнит-тесты.
- Полная проверка кода фронтенда осуществляется командой `mise run check-node`, в неё входят как линтеры, так и юнит-тесты. Контейнеры должны быть подняты.
- Смоук-тесты проверяют уже запущенное приложение, поэтому контейнеры должны быть подняты (`docker compose up -d`):
  - `mise run smoke:backend`: PHPUnit с `--group smoke` в контейнере `backend`, запросы по HTTP на `http://nginx` (`backend/tests/Smoke/`). Адрес задаётся `SMOKE_BASE_URL`.
  - `mise run smoke:frontend`: Playwright в headless Chromium на хосте, адрес `http://localhost:8080` (`frontend/smoke/`, `npm run test:smoke`). Браузер ставится один раз: `npx playwright install chromium` в `frontend/`.
- Команда `mise run check` зависит от `check-node` и `check-php` и запускает smoke-тесты и на бэке и на фронте.

## Соглашения

- В конфиге Mago указан `php-version = "8.5"` и интеграция линтера `symfony`. Форматтер сохраняет переносы в списках аргументов, массивах, параметрах и цепочках вызовов, поэтому не схлопывайте существующие многострочные конструкции.
- Исходные файлы начинаются с `declare(strict_types=1);`, классы объявлены как `final`. Контроллеры используют атрибуты `#[Route]` с префиксом `/api`.
- Комментарии, README и сообщения коммитов в репозитории написаны по-русски. 
- Коммиты оформляются в соответствии с правилами conventional commits.

## Agent skills

### Issue tracker

Задачи живут в GitHub Issues репозитория (`gh`). См. `docs/agents/issue-tracker.md`.

### Triage labels

Стандартные метки: `needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`. См. `docs/agents/triage-labels.md`.

### Domain docs

Single-context: `GLOSSARY.md` и `docs/adr/` в корне. См. `docs/agents/domain.md`.
