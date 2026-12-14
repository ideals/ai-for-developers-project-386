-- Пользователю приложения нужны права на тестовую БД app_db_test (суффикс _test добавляет Doctrine при APP_ENV=test).
-- Скрипт выполняется только при первой инициализации тома db_data.
GRANT ALL PRIVILEGES ON `app_db_test`.* TO 'app'@'%';
