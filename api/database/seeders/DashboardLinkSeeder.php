<?php

namespace Database\Seeders;

use App\Actions\DashboardLinks\CreateSupportLinks;
use Illuminate\Database\Seeder;

class DashboardLinkSeeder extends Seeder
{
    /**
     * Example support buttons for local setups (same values as the former
     * defaults in web_application/.env.local.example).
     */
    public function run(CreateSupportLinks $createSupportLinks): void
    {
        $createSupportLinks->execute(
            'https://signal.org',
            '0461 150653625',
            'hello@vereinfacht.digital',
        );
    }
}
