# Настройка доступа к API СБИС (ЭДО)

## 1. Регистрация в СБИС

1. Перейдите на https://online.sbis.ru
2. Пройдите регистрацию юридического лица или ИП
3. Получите доступ к личному кабинету СБИС

&gt; ⚠️ Для работы с API требуется тариф с поддержкой интеграций (обычно «СБИС для бизнеса» или выше).
&gt; Убедитесь, что в вашем договоре подключён модуль API/интеграций.

## 2. Получение API-ключей

### 2.1. Логин и пароль (для авторизации по паролю)

1. В личном кабинете: **Профиль → Настройки → Безопасность**
2. Убедитесь, что у вас установлен пароль для входа
3. Скопируйте логин (обычно email или телефон)

&gt; Для интеграционного доступа рекомендуется создать отдельного служебного пользователя,
&gt; а не использовать личный аккаунт директора.

### 2.2. Регистрация приложения (для OAuth2)

1. В личном кабинете: **Администрирование → Интеграции → Мои приложения**
2. Нажмите **«Создать приложение»**
3. Заполните:
    - Название приложения (например, `1C-Connector`)
    - Описание
    - Разрешения: `read_documents`, `write_documents`, `read_counteragents`
4. Сохраните — система выдаст:
    - **App ID** (`SBIS_APP_ID`)
    - **App Secret** (`SBIS_APP_SECRET`)

&gt; ⚠️ App Secret отображается только один раз — сохраните его сразу.

## 3. Настройка 1С (OData)

Коннектор обращается к 1С через стандартный OData-интерфейс.

### 3.1. Включение OData в 1С

1. В 1С: **Администрирование → Публикация на веб-сервере**
2. Убедитесь, что опубликован сервис `OData`
3. Проверьте доступность по URL: https://your-1c-server.ru/your-db/ru_RU/odata/standard.odata/

### 3.2. Создание пользователя OData

1. В 1С: **Администрирование → Пользователи → Создать**
2. Укажите имя (например, `odata_user`)
3. Установите пароль
4. Включите роль: **«Чтение данных»** (минимум) или **«Полные права»** (если нужна запись статусов)
5. В свойствах пользователя включите **«Доступ к OData»**

## 4. Переменные окружения

Добавьте в `.env.local`:

    SBIS_CLIENT_ID=your_login@sbis.ru
    SBIS_CLIENT_SECRET=your_password
    SBIS_APP_ID=your_app_id
    SBIS_APP_SECRET=your_app_secret
    ONEC_BASE_URI=https://your-1c-server.ru/your-db/ru_RU/
    ONEC_USERNAME=odata_user
    ONEC_PASSWORD=odata_password
    DATABASE_URL=mysql://user:pass@db:3306/sbis_connector

## 5. Проверка подключения

После запуска контейнеров выполните:

    docker compose exec app php bin/console sbis:check-status --dry-run

Или отправьте тестовый запрос:

    curl -X POST https://online.sbis.ru/oauth/service/ \
      -H "Content-Type: application/x-www-form-urlencoded" \
      -d "client_id=YOUR_APP_ID&client_secret=YOUR_APP_SECRET&grant_type=client_credentials"

При успехе вернётся JSON с `access_token`.

## 6. Типичные ошибки

| Ошибка | Причина | Решение |
|---|---|---|
| 401 Unauthorized | Неверный логин/пароль или App Secret | Проверьте `SBIS_CLIENT_ID` и `SBIS_CLIENT_SECRET`; перевыпустите App Secret |
| 403 Forbidden | Нет прав на операцию | Проверьте роль пользователя в СБИС и разрешения приложения |
| 404 Not Found | Неверный `ONEC_BASE_URI` | Убедитесь, что OData опубликован и URL заканчивается на `/ru_RU/` |
| 500 Internal Server Error (1С) | Неверные учётные данные OData | Проверьте `ONEC_USERNAME`/`ONEC_PASSWORD` и роль пользователя |
| Document not found | УПД с указанным номером не найдена в 1С | Проверьте номер документа или увеличьте `--days` |
| Connection timeout | 1С недоступна из контейнера | Проверьте сетевой доступ: `docker compose exec app curl -I ONEC_BASE_URI` |
| Invalid grant | OAuth2: неверный `grant_type` или App Secret | Убедитесь, что `SBIS_APP_SECRET` не утерян и соответствует `SBIS_APP_ID` |
