<?php

namespace App\Actions\Export;

use App\Models\MembershipType;
use Illuminate\Database\Eloquent\Builder;

class ExportMembershipTypeResource extends ExportResourceCsv
{
    public function getQuery(array $ids, int $clubId): Builder
    {
        $query = MembershipType::query()->whereIn('id', $ids)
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
            'title' => [
                'header' => __('export.title'),
                'attribute' => 'title',
            ],
            'description' => [
                'header' => __('export.description'),
                'attribute' => 'description',
            ],
            'admission_fee' => [
                'header' => __('export.admission_fee'),
                'attribute' => 'admission_fee',
            ],
            'monthly_fee' => [
                'header' => __('export.monthly_fee'),
                'attribute' => 'monthly_fee',
            ],
            'minimum_number_of_members' => [
                'header' => __('export.minimum_number_of_members'),
                'attribute' => 'minimum_number_of_members',
            ],
            'maximum_number_of_members' => [
                'header' => __('export.maximum_number_of_members'),
                'attribute' => 'maximum_number_of_members',
            ],
            'minimum_number_of_divisions' => [
                'header' => __('export.minimum_number_of_divisions'),
                'attribute' => 'minimum_number_of_divisions',
            ],
            'maximum_number_of_divisions' => [
                'header' => __('export.maximum_number_of_divisions'),
                'attribute' => 'maximum_number_of_divisions',
            ],
            'minimum_number_of_months' => [
                'header' => __('export.minimum_number_of_months'),
                'attribute' => 'minimum_number_of_months',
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
