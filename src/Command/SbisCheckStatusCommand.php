<?php

namespace App\Command;

use App\OneC\Client\OneCClientInterface;
use App\Sbis\Service\DocumentService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'sbis:check-status',
    description: 'Проверка статусов документов в СБИС и обновление в 1С',
)]
class SbisCheckStatusCommand extends Command
{
    public function __construct(
        private readonly DocumentService $documentService,
        private readonly OneCClientInterface $oneCClient,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Проверка статусов документов СБИС → 1С');

        // 1. Проверяем статусы в СБИС
        $io->section('1. Проверка статусов в СБИС');
        $result = $this->documentService->checkDocumentStatuses();

        $io->info(sprintf('Проверено: %d, Обновлено: %d', $result['checked'], $result['updated']));

        if (!empty($result['errors'])) {
            $io->error(sprintf('Ошибок: %d', count($result['errors'])));
        }

        // 2. Обновляем подписанные документы в 1С
        $io->section('2. Обновление статусов в 1С');
        // TODO: получить подписанные документы из БД и обновить в 1С

        $io->success('Проверка завершена');

        return Command::SUCCESS;
    }
}
