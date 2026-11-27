<?php

namespace App\Actions\Export;

use App\Models\Receipt;
use Illuminate\Database\Eloquent\Builder;

class ExportReceiptResource extends ExportResourceCsv
{
    public function getQuery(array $ids, int $clubId): Builder
    {
        $query = Receipt::whereIn('id', $ids)
            ->where('club_id', $clubId)
            ->with(['financeContact', 'taxAccount']);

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
            'receipt_type' => [
                'header' => __('export.receipt_type'),
                'attribute' => 'receipt_type',
            ],
            'reference_number' => [
                'header' => __('export.reference_number'),
                'attribute' => 'reference_number',
            ],
            'booking_date' => [
                'header' => __('export.booking_date'),
                'attribute' => 'booking_date',
            ],
            'amount' => [
                'header' => __('export.amount'),
                'attribute' => 'amount',
            ],
            'finance_contact_id' => [
                'header' => __('export.finance_contact_id'),
                'attribute' => 'finance_contact_id',
            ],
            'finance_contact_name' => [
                'header' => __('export.finance_contact_name'),
                'callback' => function ($receipt) {
                    $contact = $receipt->financeContact;
                    if ($contact) {
                        return trim($contact->first_name . ' ' . $contact->last_name);
                    }
                    return '';
                },
            ],
            'tax_account_id' => [
                'header' => __('export.tax_account_id'),
                'attribute' => 'tax_account_id',
            ],
            'tax_account_details' => [
                'header' => __('export.tax_account_details'),
                'callback' => function ($receipt) {
                    $account = $receipt->taxAccount;
                    if ($account) {
                        return $account->account_number . ' - ' . $account->description;
                    }
                    return '';
                },
            ],
            'status' => [
                'header' => __('export.status'),
                'attribute' => 'status',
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
