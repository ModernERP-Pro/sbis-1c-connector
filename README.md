# 1С ↔ СБИС (ЭДО) Коннектор

Symfony-коннектор для автоматизации документооборота между 1С и оператором ЭДО СБИС.
Отправка УПД из 1С в СБИС, получение статусов подписания, входящие документы — всё из командной строки или cron.

## Быстрый старт

    git clone https://github.com/ModernERP-Pro/sbis-1c-connector.git
    cd sbis-1c-connector
    cp .env.example .env.local

Отредактируйте `.env.local`:

    SBIS_CLIENT_ID=your_client_id
    SBIS_CLIENT_SECRET=your_client_secret
    SBIS_APP_ID=your_app_id
    SBIS_APP_SECRET=your_app_secret
    ONEC_BASE_URI=https://your-1c-server.ru/your-db/ru_RU/
    ONEC_USERNAME=odata_user
    ONEC_PASSWORD=odata_password

Запустите:

    docker compose up -d
    docker compose exec app php bin/console doctrine:migrations:migrate

## Команды

### Отправка УПД из 1С в СБИС

    php bin/console sbis:sync-upd --days=3

Отправка конкретной реализации:

    php bin/console sbis:sync-upd --number=РТ-000123

### Проверка статусов подписания

    php bin/console sbis:check-status

Проверяет статусы отправленных документов в СБИС и обновляет их в 1С.

### Получение входящих документов

    php bin/console sbis:fetch-incoming

Загружает входящие УПД/счета из СБИС за последние 7 дней.

## Архитектура

    src/
    ├── Sbis/
    │   ├── Client/
    │   │   ├── SbisClient.php              # HTTP + OAuth2 + Retry к API СБИС
    │   │   └── SbisClientInterface.php
    │   ├── Dto/
    │   │   ├── DocumentDto.php
    │   │   └── UpdDto.php                  # Универсальный Передаточный Документ
    │   ├── Service/
    │   │   └── DocumentService.php         # Отправка, статусы, входящие
    │   └── Exception/
    │       └── SbisApiException.php
    ├── OneC/
    │   ├── Client/
    │   │   ├── OneCClient.php              # OData к 1С
    │   │   └── OneCClientInterface.php
    ├── Command/
    │   ├── SbisSyncUpdCommand.php          # php bin/console sbis:sync-upd
    │   ├── SbisCheckStatusCommand.php       # php bin/console sbis:check-status
    │   └── SbisFetchIncomingCommand.php    # php bin/console sbis:fetch-incoming
    ├── Entity/
    │   └── SbisDocument.php                # Локальное хранение документов
    └── Repository/
        └── SbisDocumentRepository.php

## Переменные окружения

| Переменная           | Описание                              | Пример                          |
|----------------------|---------------------------------------|---------------------------------|
| SBIS_CLIENT_ID       | Логин от личного кабинета СБИС        | `company@sbis.ru`               |
| SBIS_CLIENT_SECRET   | Пароль от личного кабинета СБИС      | `password`                      |
| SBIS_APP_ID          | ID приложения (из личного кабинета)   | `12345`                         |
| SBIS_APP_SECRET      | Секретный ключ приложения             | `abc123...`                     |
| ONEC_BASE_URI        | Базовый URL OData 1С                  | `https://1c.company.ru/db/`   |
| ONEC_USERNAME        | Пользователь OData                    | `odata_user`                    |
| ONEC_PASSWORD        | Пароль OData                          | `secret`                        |
| DATABASE_URL         | PostgreSQL / MySQL                    | `mysql://user:pass@db/...`    |

## Требования

- PHP 8.3+
- Symfony 7+
- 1С с OData (УТ 11, ERP 2, КА 2)
- Аккаунт в СБИС с API-доступом

## Лицензия

MIT
