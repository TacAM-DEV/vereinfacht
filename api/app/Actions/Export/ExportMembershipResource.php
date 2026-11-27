<?php

namespace App\Actions\Export;

use App\Models\Membership;
use Illuminate\Database\Eloquent\Builder;

class ExportMembershipResource extends ExportResourceCsv
{
    public function getQuery(array $ids, int $clubId): Builder
    {
        $query = Membership::query()
            ->whereIn('id', $ids)
            ->where('club_id', $clubId)
            ->with(['owner', 'membershipType', 'paymentPeriod', 'members']);

        if (!empty($ids)) {
            $idsString = implode(',', array_map('intval', $ids));
            $query->orderByRaw("FIELD(id, $idsString)");
        }

        return $query;
    }

    protected function getColumns(): array
    {
        return [
            'id' => [
                'header' => __('export.id'),
                'attribute' => 'id',
            ],
            'owner_member_id' => [
                'header' => __('export.owner_member_id'),
                'attribute' => 'owner_member_id',
            ],
            'owner_name' => [
                'header' => __('export.owner_name'),
                'callback' => function ($membership) {
                    return $membership->owner?->full_name ?? '';
                },
            ],
            'membership_type_id' => [
                'header' => __('export.membership_type_id'),
                'attribute' => 'membership_type_id',
            ],
            'membership_type' => [
                'header' => __('export.membership_type'),
                'callback' => function ($membership) {
                    return $membership->membershipType?->title ?? '';
                },
            ],
            'payment_period_id' => [
                'header' => __('export.payment_period_id'),
                'attribute' => 'payment_period_id',
            ],
            'payment_period' => [
                'header' => __('export.payment_period'),
                'callback' => function ($membership) {
                    return $membership->paymentPeriod?->title ?? '';
                },
            ],
            'status' => [
                'header' => __('export.status'),
                'attribute' => 'status',
            ],
            'started_at' => [
                'header' => __('export.started_at'),
                'attribute' => 'started_at',
            ],
            'ended_at' => [
                'header' => __('export.ended_at'),
                'attribute' => 'ended_at',
            ],
            'bank_account_holder' => [
                'header' => __('export.bank_account_holder'),
                'attribute' => 'bank_account_holder',
            ],
            'bank_iban' => [
                'header' => __('export.bank_iban'),
                'attribute' => 'bank_iban',
            ],
            'voluntary_contribution' => [
                'header' => __('export.voluntary_contribution'),
                'attribute' => 'voluntary_contribution',
            ],
            'monthly_fee' => [
                'header' => __('export.monthly_fee'),
                'callback' => function ($membership) {
                    return $membership->getMonthlyFee();
                },
            ],
            'members_count' => [
                'header' => __('export.members_count'),
                'callback' => function ($membership) {
                    return $membership->members?->count() ?? 0;
                },
            ],
            'notes' => [
                'header' => __('export.notes'),
                'attribute' => 'notes',
            ],
            'created_at' => [
                'header' => __('export.created_at'),
                'attribute' => 'created_at',
            ],
            'updated_at' => [
                'header' => __('export.updated_at'),
                'attribute' => 'updated_at',
            ],
        ];
    }
}
