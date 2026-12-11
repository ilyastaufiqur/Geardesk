<?php

declare(strict_types=1);

namespace App\Commands;

use App\Services\TicketService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class AutoCloseTickets extends BaseCommand
{
    protected $group       = 'GearDesk';
    protected $name        = 'tickets:autoclose';
    protected $description = 'Menutup otomatis tiket Resolved yang melewati batas konfirmasi 2 hari kerja efektif secara idempoten.';

    public function run(array $params): void
    {
        $service = new TicketService();
        $count   = $service->autoCloseExpiredTickets();

        CLI::write("Auto-close selesai. Total tiket ditutup: {$count}", 'green');
    }
}
