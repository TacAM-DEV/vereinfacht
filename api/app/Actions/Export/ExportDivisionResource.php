<?php

namespace App\Actions\Export;

use App\Models\Division;
use Illuminate\Database\Eloquent\Builder;

class ExportDivisionResource extends ExportResourceCsv
{
    public function getQuery(array $ids, int $clubId): Builder
    {
        $query = Division::query()->whereIn('id', $ids)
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
