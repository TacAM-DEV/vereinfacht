<?php

namespace App\Actions\Export;

use App\Models\Statement;
use Illuminate\Database\Eloquent\Builder;

class ExportStatementResource extends ExportResourceCsv
{
    public function getQuery(array $ids, int $clubId): Builder
    {
        $query = Statement::whereIn('id', $ids)
            ->where('club_id', $clubId)
            ->with(['financeAccount', 'transactions', 'club']);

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
            'identifier' => [
                'header' => __('export.statement_identifier'),
                'attribute' => 'identifier',
            ],
            'statement_type' => [
                'header' => __('export.statement_type'),
                'attribute' => 'statement_type',
            ],
            'transactions_count' => [
                'header' => __('export.number_of_transactions'),
                'callback' => function ($statement) {
                    return $statement->transactions->count();
                },
            ],
            'date' => [
                'header' => __('export.statement_date'),
                'attribute' => 'date',
                'format' => 'Y-m-d',
            ],
            'amount' => [
                'header' => __('export.total_amount'),
                'callback' => function ($statement) {
                    return $statement->getAmount();
                },
            ],
            'status' => [
                'header' => __('export.status'),
                'callback' => function ($statement) {
                    return $statement->status?->value ?? '';
                },
            ],
            'finance_account_id' => [
                'header' => __('export.finance_account_id'),
                'attribute' => 'finance_account_id',
            ],
            'finance_account_title' => [
                'header' => __('export.finance_account_title'),
                'callback' => function ($statement) {
                    return $statement->financeAccount?->title ?? '';
                },
            ],
            'finance_account_iban' => [
                'header' => __('export.finance_account_iban'),
                'callback' => function ($statement) {
                    return $statement->financeAccount?->iban ?? '';
                },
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
