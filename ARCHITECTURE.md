https://github.com/ModernERP-Pro/sbis-1c-connector
├── src/
│   ├── Sbis/
│   │   ├── Client/
│   │   │   ├── SbisClient.php              # OAuth2 + retry к API СБИС
│   │   │   └── SbisClientInterface.php
│   │   ├── Dto/
│   │   │   ├── DocumentDto.php
│   │   │   └── UpdDto.php                    # УПД для отправки
│   │   ├── Service/
│   │   │   └── DocumentService.php           # Отправка, статусы, входящие
│   │   └── Exception/
│   │       └── SbisApiException.php
│   ├── OneC/
│   │   ├── Client/
│   │   │   ├── OneCClient.php                # OData к 1С
│   │   │   └── OneCClientInterface.php
│   ├── Command/
│   │   ├── SbisSyncUpdCommand.php            # php bin/console sbis:sync-upd
│   │   ├── SbisCheckStatusCommand.php        # php bin/console sbis:check-status
│   │   └── SbisFetchIncomingCommand.php      # php bin/console sbis:fetch-incoming
│   ├── Entity/
│   │   └── SbisDocument.php                  # Локальное хранение + статусы
│   └── Repository/
│       └── SbisDocumentRepository.php
├── docs/ (через README)
├── Dockerfile + docker-compose.yml + .env.example
└── README.md
