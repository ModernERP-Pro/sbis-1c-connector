<?php

namespace App\Command;

use App\OneC\Client\OneCClientInterface;
use App\Sbis\Dto\UpdDto;
use App\Sbis\Service\DocumentService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'sbis:sync-upd',
    description: 'Отправка УПД из 1С в СБИС',
)]
class SbisSyncUpdCommand extends Command
{
    public function __construct(
        private readonly DocumentService $documentService,
        private readonly OneCClientInterface $oneCClient,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('days', null, InputOption::VALUE_OPTIONAL, 'За сколько дней получать реализации', '1')
            ->addOption('number', null, InputOption::VALUE_OPTIONAL, 'Отправить конкретную реализацию по номеру');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Отправка УПД из 1С → СБИС');

        $days = (int) $input->getOption('days');
        $number = $input->getOption('number');

        if ($number) {
            // Отправка одного документа
            $realization = $this->oneCClient->getRealizationByNumber($number);
            if (null === $realization) {
                $io->error("Реализация {$number} не найдена в 1С");

                return Command::FAILURE;
            }

            $this->sendUpd($realization, $io);

            return Command::SUCCESS;
        }

        // Массовая отправка
        $from = (new \DateTime())->modify(sprintf('-%d days', $days));
        $to = new \DateTime();

        $io->section("Получение реализаций из 1С ({$from->format('d.m.Y')} - {$to->format('d.m.Y')})");

        $realizations = $this->oneCClient->getRealizations($from, $to);
        $io->info(sprintf('Найдено реализаций: %d', count($realizations)));

        $sent = 0;
        $errors = 0;

        foreach ($realizations as $realization) {
            $result = $this->sendUpd($realization, $io);
            if ($result['success']) {
                ++$sent;
            } else {
                ++$errors;
            }
        }

        $io->success("Готово. Отправлено: {$sent}, Ошибок: {$errors}");

        return Command::SUCCESS;
    }

    private function sendUpd(array $realization, SymfonyStyle $io): array
    {
        $number = $realization['number'];

        // Получаем детали с товарами
        $details = $this->oneCClient->getRealizationByNumber($number);
        if (null === $details) {
            $io->error("Не удалось получить детали реализации {$number}");

            return ['success' => false];
        }

        $upd = new UpdDto(
            number: $details['number'],
            date: $details['date'],
            counterpartyInn: $details['counterparty_inn'],
            counterpartyName: $details['counterparty_name'],
            items: $details['products'],
            totalSum: (float) $details['sum'],
            totalVat: (float) ($details['vat_sum'] ?? 0),
        );

        $result = $this->documentService->sendUpd($upd, $number);

        if ($result['success']) {
            $io->writeln("  ✓ {$number} → SBIS ID: {$result['sbis_id']}");
        } else {
            $io->error("  ✗ {$number}: {$result['error']}");
        }

        return $result;
    }
}
