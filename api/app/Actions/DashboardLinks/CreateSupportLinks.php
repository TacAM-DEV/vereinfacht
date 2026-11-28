<?php

namespace App\Actions\DashboardLinks;

use App\Models\DashboardLink;

/**
 * Creates the support buttons that the club management dashboard showed
 * before they were managed in the admin console (Signal chat, phone, e-mail),
 * with their former texts. Used by `dashboard-links:import` and the seeder.
 */
class CreateSupportLinks
{
    /**
     * @return array<int, DashboardLink> the created links (existing urls are skipped)
     */
    public function execute(?string $signalUrl, ?string $phoneNumber, ?string $emailAddress): array
    {
        $links = [];

        if ($signalUrl) {
            $links[] = [
                'icon' => 'signal',
                'url' => $signalUrl,
                'title' => ['de' => 'Signal-Chat beitreten', 'en' => 'Join Signal-Chat'],
                'description' => [
                    'de' => 'Feedback geben, Support erhalten und vereinfacht mitgestalten.',
                    'en' => 'Provide feedback, get support and help shape vereinfacht.',
                ],
            ];
        }

        if ($phoneNumber) {
            $links[] = [
                'icon' => 'phone',
                'url' => 'tel:'.preg_replace('/\s+/', '', $phoneNumber),
                'title' => ['de' => 'Telefonischer Support', 'en' => 'Phone support'],
                'description' => ['de' => $phoneNumber, 'en' => $phoneNumber],
            ];
        }

        if ($emailAddress) {
            $links[] = [
                'icon' => 'email',
                'url' => 'mailto:'.$emailAddress,
                'title' => ['de' => 'E-Mail Support', 'en' => 'Email support'],
                'description' => ['de' => $emailAddress, 'en' => $emailAddress],
            ];
        }

        $sort = (int) DashboardLink::max('sort');
        $created = [];

        foreach ($links as $link) {
            if (DashboardLink::where('url', $link['url'])->exists()) {
                continue;
            }

            $created[] = DashboardLink::create([...$link, 'sort' => ++$sort]);
        }

        return $created;
    }
}
