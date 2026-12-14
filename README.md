# SkillGive

SkillGive — Telegram Mini App для размещения услуг и поиска исполнителей. Пользователи ищут услуги в каталоге, отправляют свои услуги на модерацию, оставляют отклики и переписываются с исполнителями в чате. В панели администратора можно рассматривать заявки, управлять категориями и настраивать приветствие Telegram-бота.

## Технологии

- **Бэкенд** — PHP 8.5, Laravel 13, Laravel Sanctum, PostgreSQL 17 и Filament 5.
- **Фронтенд** — Vue 3, Vite 8 и Tailwind CSS 4. Сборка выполняется на Node.js 22.
- **Telegram и чат** — Telegram Mini Apps SDK, Nutgram, Laravel Reverb и Laravel Echo. Фоновые уведомления обрабатывает Laravel Queue.
- **Локальное окружение** — Docker Compose и Caddy.

## Локальный запуск

Понадобится Docker с Compose. Все команды выполняются из корня репозитория.

1. Создайте `.env` из шаблона.

   ```bash
   cp .env.example .env
   ```

   Обновите существующие параметры и добавьте настройки Reverb. Замените `change-me` и `replace-with-a-random-secret` своими значениями.

   ```dotenv
   APP_NAME=SkillGive
   APP_URL=http://localhost:8080
   DB_PASSWORD=change-me
   BROADCAST_CONNECTION=reverb
   REVERB_HOST=reverb
   REVERB_PORT=8080
   REVERB_SCHEME=http
   REVERB_APP_ID=skillgive-local
   REVERB_APP_KEY=skillgive-local-key
   REVERB_APP_SECRET=replace-with-a-random-secret
   VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
   ```

2. Запустите PHP и PostgreSQL, установите зависимости и подготовьте базу и хранилище.

   ```bash
   docker compose up -d --build app
   docker compose exec app composer install
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate
   docker compose exec app php artisan storage:link
   ```

3. Соберите фронтенд и запустите веб-сервер, воркер очереди и Reverb.

   ```bash
   docker compose run --rm --no-deps node sh -c 'npm ci && npm run build'
   docker compose up -d --build caddy job reverb
   ```

4. Создайте первую учётную запись для панели и выберите роль «Администратор».

   ```bash
   docker compose exec app php artisan make:filament-user --panel=admin
   ```

Панель доступна на [localhost:8080/admin](http://localhost:8080/admin). Для просмотра интерфейса Mini App с демонстрационными данными откройте [localhost:8080/?preview=1](http://localhost:8080/?preview=1). Работа с реальными данными Mini App проверяется из Telegram.

## Проверка в Telegram

Для запуска из Telegram нужен [публичный HTTPS-адрес](https://core.telegram.org/bots/api#webappinfo). После локального запуска откройте туннель к порту Caddy, например через [ngrok](https://ngrok.com/docs/start).

```bash
ngrok http 8080
```

Укажите полученный адрес и токен тестового бота в `.env`.

```dotenv
APP_URL=https://example.ngrok.app
ASSET_URL=https://example.ngrok.app
APP_DEBUG=false
TELEGRAM_TOKEN=your-bot-token
TELEGRAM_WEBAPP_URL=https://example.ngrok.app
```

Очистите кеш конфигурации, перезапустите воркер и зарегистрируйте вебхук, подставив адрес своего туннеля.

```bash
docker compose exec app php artisan config:clear
docker compose restart job
docker compose exec app php artisan nutgram:hook:set https://example.ngrok.app/api/webhook
```

Отправьте боту `/start` и откройте Mini App кнопкой из приветствия. При смене адреса туннеля обновите `.env` и зарегистрируйте вебхук заново.

## Проверки

```bash
docker compose exec app composer quality
docker compose run --rm --no-deps node npm run test:frontend
```

Разработка с Vite и детали интеграции с Telegram описаны в [документации фронтенда](docs/frontend-development.md).
