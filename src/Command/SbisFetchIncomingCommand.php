<?php

namespace App\Command;

use App\Sbis\Service\DocumentService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'sbis:fetch-incoming',
    description: 'Получение входящих документов из СБИС',
)]
class SbisFetchIncomingCommand extends Command
{
    public function __construct(private readonly DocumentService $documentService)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Получение входящих документов из СБИС');

        $documents = $this->documentService->fetchIncomingDocuments();

        $io->info(sprintf('Получено документов: %d', count($documents)));

        foreach ($documents as $doc) {
            $io->writeln(sprintf(
                '  №%s от %s | %s | %.2f ₽ | Статус: %s',
                $doc['number'],
                $doc['date'],
                $doc['counterparty'],
                $doc['sum'],
                $doc['status']
            ));
        }

        // TODO: создание документов в 1С (поступление товаров, счета-фактуры)

        $io->success('Обработка завершена');

        return Command::SUCCESS;
    }
}
