<?php

namespace App\Actions\Export;

use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;

class ExportMemberResource extends ExportResourceCsv
{
    public function getQuery(array $ids, int $clubId): Builder
    {
        $query = Member::query()
            ->whereIn('id', $ids)
            ->where('club_id', $clubId)
            ->with(['membership.membershipType']);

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
            'first_name' => [
                'header' => __('export.first_name'),
                'attribute' => 'first_name',
            ],
            'last_name' => [
                'header' => __('export.last_name'),
                'attribute' => 'last_name',
            ],
            'membership_id' => [
                'header' => __('export.membership_id'),
                'attribute' => 'membership_id',
            ],
            'membership_type' => [
                'header' => __('export.membership_type'),
                'callback' => function ($member) {
                    return $member->membership?->membershipType?->title ?? '';
                },
            ],
            'status' => [
                'header' => __('export.status'),
                'attribute' => 'status',
            ],
            'gender' => [
                'header' => __('export.gender'),
                'attribute' => 'gender',
            ],
            'birthday' => [
                'header' => __('export.birthday'),
                'attribute' => 'birthday',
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
            'email' => [
                'header' => __('export.email'),
                'attribute' => 'email',
            ],
            'phone_number' => [
                'header' => __('export.phone_number'),
                'attribute' => 'phone_number',
            ],
            'preferred_locale' => [
                'header' => __('export.preferred_locale'),
                'attribute' => 'preferred_locale',
            ],
            'consented_media_publication_at' => [
                'header' => __('export.media_consent_at'),
                'attribute' => 'consented_media_publication_at',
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
