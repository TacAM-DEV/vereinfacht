<?php

namespace App\Console\Commands;

use App\Actions\DashboardLinks\CreateSupportLinks;
use Illuminate\Console\Command;

/**
 * One-time transfer of the support buttons, which were configured with the
 * environment variables SIGNAL_INVITE_URL, SUPPORT_PHONE_NUMBER and
 * SUPPORT_EMAIL_ADDRESS of the web application before.
 */
class ImportDashboardLinks extends Command
{
    protected $signature = 'dashboard-links:import
        {--signal= : former SIGNAL_INVITE_URL}
        {--phone= : former SUPPORT_PHONE_NUMBER}
        {--email= : former SUPPORT_EMAIL_ADDRESS}';

    protected $description = 'Create the dashboard support buttons from the former environment variables of the web application';

    public function handle(CreateSupportLinks $createSupportLinks): int
    {
        $signal = $this->option('signal');
        $phone = $this->option('phone');
        $email = $this->option('email');

        if (! $signal && ! $phone && ! $email) {
            $this->error('Pass at least one of --signal, --phone or --email.');

            return self::FAILURE;
        }

        if ($signal && ! preg_match('/^https?:\/\//i', $signal)) {
            $this->error('--signal must be a http(s) URL.');

            return self::FAILURE;
        }

        if ($email && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('--email must be an e-mail address.');

            return self::FAILURE;
        }

        $created = $createSupportLinks->execute($signal, $phone, $email);

        $this->info(count($created).' dashboard link(s) created, existing ones were skipped.');

        return self::SUCCESS;
    }
}
