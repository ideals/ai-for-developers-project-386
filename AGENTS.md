# AGENTS.md

Учебный проект Хекслета: календарь бронирования звонков (владелец создаёт типы встреч, гости записываются на слоты). Спецификация в `README.md`. Приложение пока каркас: один контроллер `/api/test` и демо-страница `App.tsx` на Vite + Mantine.

Родительский `../AGENTS.md` содержит общие правила для Symfony. Они действуют для `backend/`.

## Структура

- `backend/`: Symfony 8.2, PHP 8.5, пакетов для работы с БД пока нет (Doctrine не установлен). `DATABASE_URL` задан только в `docker-compose.yaml`.
- `frontend/`: React 18, Mantine 7, Vite 5, ESLint 10 (flat-конфиг `eslint.config.ts`). С API пока не связан.
- `docker/`: nginx отдаёт `backend/public` и направляет `/api` в PHP-FPM. Все остальные пути идут на dev-сервер Vite. Приложение доступно на `http://localhost:8080`, Vite напрямую на `:5173`.
- `.github/workflows/hexlet-check.yml` генерируется Хекслетом. Не редактировать и не удалять.

## Команды

- Запуск: `docker compose up -d`. В Dockerfile контейнера `frontend` команда `npm install` закомментирована, а `./frontend` примонтирован как том. Перед первым запуском выполните `npm install` в `frontend/` на хосте или в контейнере.
- Команды бэкенда выполняются в контейнере: `docker compose exec backend php bin/console ...`. Контейнер работает под uid 1000.
- Тесты бэкенда: `mise run phpunit`, то есть `docker compose exec backend php bin/phpunit`. Чтобы запустить один тест, добавьте путь или `--filter`. PHPUnit падает на deprecation, notice и warning (`phpunit.dist.xml`).
- Статический анализ PHP, из `backend/`: `mago lint && mago analyze` (`mise run mago`). `mago` также есть на хосте в `/usr/bin/mago`. Mago проверяет только `src/`.
- Rector: `mise run rector:dry`, `mise run rector:fix`. Запускается в контейнере и охватывает `config`, `public` и `src`. Каталог `tests` не охватывает.
- Фронтенд: `npm run lint` и `npm run build` (`tsc && vite build`) в `frontend/`. Скрипта `npm test` нет.
- `mise run analyze` запускает mago, rector в режиме dry-run, phpunit и `npm run lint`. Последняя команда выполняется из корня репозитория, где нет `package.json`, поэтому линтер фронтенда запускайте отдельно в `frontend/`.
- Задачи `check-node` и `check-php` в `mise.toml` запускают `npm test`, `vendor/bin/phpunit` и `npm ci` из корня репозитория. Они не соответствуют структуре (подкаталоги `backend/` и `frontend/`, нет `npm test`). Не полагайтесь на них.
- `backend/phpstan.dist.neon` существует, но phpstan нет в `composer.json`. Используйте mago.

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
