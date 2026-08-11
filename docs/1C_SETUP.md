# Настройка OData в 1С

Для работы коннектора необходимо опубликовать веб-сервис OData
из конфигурации 1С и обеспечить к нему сетевой доступ.

## Требования

- **1С:Предприятие 8.3.15+** (рекомендуется 8.3.20+ для стабильной работы OData 4)
- **Конфигурация с поддержкой OData**: УТ 11.4+, ERP 2.4+, КА 2.4+, Розница 2.3+, УНФ 1.6+
- Веб-сервер: **IIS** (Windows) или **Apache** (Linux/Windows)
- Прямой IP или домен, доступный с сервера коннектора

## 1. Публикация OData через IIS

### 1.1 Установка компонент 1С

Убедитесь, что установлены:

- Модули расширения веб-сервера 1С (x64 для 64-битного IIS)
- Администрирование сервера 1С:Предприятие

### 1.2 Публикация базы

1. Откройте **Конфигуратор → Администрирование → Публикация на веб-сервере**.
2. Укажите:
    - **Имя публикации**: `erp_odata` (без пробелов)
    - **Веб-сервер**: `IIS`
    - **Путь**: физический путь на диске, например `C:\inetpub\wwwroot\erp_odata`
3. На вкладке **Публикация OData**:
    - Отметьте **Публиковать стандартный интерфейс OData**
    - Убедитесь, что стоит галка **Переименовать стандартный интерфейс OData в «odata»**
4. Нажмите **Опубликовать**.

### 1.3 Настройка пула приложений IIS

- **Безопасность пула**: `LocalSystem` или доменная учётная запись с правами на каталог 1С
- **32-bit applications**: `False` (для x64)
- **Pipeline mode**: `Integrated`

### 1.4 Проверка доступности

Откройте в браузере:

    http://&lt;your-server&gt;/erp_odata/odata/standard.odata/$metadata

Должен отобразиться XML с метаданными конфигурации.

## 2. Публикация OData через Apache (Linux)

### 2.1 Установка модулей 1С

    sudo dpkg -i 1c-enterprise83-ws_*.deb
    ls /opt/1cv8/x86_64/*/ws/

### 2.2 Создание конфигурации публикации

    sudo mkdir -p /var/www/1c/erp_odata
    sudo /opt/1cv8/x86_64/8.3.XX.XXXX/webinst -apache24 -wsdir erp_odata \
      -dir /var/www/1c/erp_odata \
      -connStr "Srvr=1c-server;Ref=erp;" \
      -confPath /etc/apache2/apache2.conf

### 2.3 Настройка Apache

В виртуальном хосте или конфигурации:

    &lt;Directory "/var/www/1c/erp_odata"&gt;
        AllowOverride All
        Require all granted
    &lt;/Directory&gt;

Перезапустите Apache:

    sudo systemctl restart apache2

## 3. Аутентификация

Коннектор использует **базовую аутентификацию (Basic Auth)**.

### 3.1 Создание пользователя в 1С

1. Откройте **Администрирование → Пользователи**.
2. Создайте пользователя, например `odata_api`.
3. Установите пароль.
4. Включите **Аутентификация 1С:Предприятия**.
5. Назначьте роли:
    - **Чтение номенклатуры**
    - **Чтение цен**
    - **Чтение остатков** (для синхронизации складов)
    - **Чтение заказов клиентов** (для `SyncOrdersCommand`)

### 3.2 Проверка Basic Auth

    curl -u odata_api:password \
      http://your-server/erp_odata/odata/standard.odata/Catalog_Номенклатура?$top=1

## 4. Примеры endpoint'ов для коннектора

Ниже примеры URL, которые используют `OneCProductClient`
и `OneCPriceClient`.

### Список товаров (Номенклатура)

    GET /erp_odata/odata/standard.odata/Catalog_Номенклатура?$select=Ref_Key,Description,Артикул,НаименованиеПолное&$filter=IsFolder eq false and DeletionMark eq false&$top=1000

### Цены по GUID

    GET /erp_odata/odata/standard.odata/InformationRegister_ЦеныНоменклатурыSliceLast?$select=Номенклатура_Key,Цена,Валюта/Description&$expand=Валюта&$filter=ТипЦен_Key eq guid'...' and Номенклатура_Key eq guid'...'

### Остатки на складах

    GET /erp_odata/odata/standard.odata/AccumulationRegister_ТоварыНаСкладах_Balance?$select=Номенклатура_Key,Склад_Key,КоличествоBalance&$filter=Номенклатура_Key eq guid'...'

## 5. Типичные проблемы

| Проблема | Решение |
|---|---|
| `404 Not Found` | Проверьте имя публикации и правило rewrite в IIS/Apache |
| `401 Unauthorized` | Включите анонимную аутентификацию в IIS и проверьте пользователя 1С |
| `Metadata contains no EntitySet` | Убедитесь, что объект включён в состав плана обмена OData в конфигураторе |
| Медленный ответ | Добавьте индексы на `Catalog_Номенклатура.Артикул` и регистры цен/остатков |
| Ошибка кодировки | Убедитесь, что веб-сервер отдаёт `Content-Type: application/json; charset=utf-8` |

## 6. Переменные окружения коннектора

Добавьте в `.env`:

    ONEC_BASE_URL=http://your-server/erp_odata/odata/standard.odata
    ONEC_USERNAME=odata_api
    ONEC_PASSWORD=your_secure_password
    ONEC_PRICE_TYPE_KEY=guid'your-price-type-guid'
