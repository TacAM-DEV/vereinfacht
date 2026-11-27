<?php

namespace App\Actions\Export;

use App\Models\FinanceContact;
use Illuminate\Database\Eloquent\Builder;

class ExportFinanceContactResource extends ExportResourceCsv
{
    public function getQuery(array $ids, int $clubId): Builder
    {
        $query = FinanceContact::query()->whereIn('id', $ids)
            ->where('club_id', $clubId);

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
            'contact_type' => [
                'header' => __('export.type'),
                'attribute' => 'contact_type',
            ],
            'first_name' => [
                'header' => __('export.first_name'),
                'attribute' => 'first_name',
            ],
            'last_name' => [
                'header' => __('export.last_name'),
                'attribute' => 'last_name',
            ],
            'company_name' => [
                'header' => __('export.company_name'),
                'attribute' => 'company_name',
            ],
            'gender' => [
                'header' => __('export.gender'),
                'attribute' => 'gender',
            ],
            'address' => [
                'header' => __('export.address'),
                'attribute' => 'address',
            ],
            'zip_code' => [
                'header' => __('export.zip_code'),
                'attribute' => 'zip_code',
            ],
            'city' => [
                'header' => __('export.city'),
                'attribute' => 'city',
            ],
            'country' => [
                'header' => __('export.country'),
                'attribute' => 'country',
            ],
            'phone_number' => [
                'header' => __('export.phone_number'),
                'attribute' => 'phone_number',
            ],
            'email' => [
                'header' => __('export.email'),
                'attribute' => 'email',
            ]
        ];
    }
}
