<?php

namespace App\JsonApi\V1\Members;

use App\Enums\GenderOptionEnum;
use App\Enums\MemberStatusEnum;
use App\Models\Club;
use App\Models\Member;
use App\Models\Membership;
use App\Rules\ClaimableMedia;
use App\Rules\MembershipHasCapacityRule;
use Illuminate\Validation\Rule;
use LaravelJsonApi\Laravel\Http\Requests\ResourceRequest;
use LaravelJsonApi\Validation\Rule as JsonApiRule;

class MemberRequest extends ResourceRequest
{
    /**
     * Get the validation rules for the resource.
     */
    public function rules(): array
    {
        $clubId = $this->input('data.relationships.club.data.id')
            ?? $this->model()?->club?->id;
        $club = $clubId ? Club::find($clubId) : null;

        $membershipId = $this->input('data.relationships.membership.data.id')
            ?? $this->model()?->membership?->id;
        $membership = $membershipId ? Membership::find($membershipId) : null;
        $possibleDivisions = $membership
            ?->membershipType
            ?->divisions()
            ?->pluck('divisions.id')
            ->toArray() ?? [];

        $consentRule = $club?->has_consented_media_publication_is_required
            ? 'required'
            : 'nullable';

        return [
            'id' => ['nullable'],
            'firstName' => ['required'],
            'lastName' => ['required'],
            'gender' => ['nullable', Rule::in(GenderOptionEnum::getAllValues())],
            'address' => ['required'],
            'zipCode' => ['required'],
            'city' => ['required'],
            'country' => ['required'],
            'birthday' => ['required'],
            'phoneNumber' => [],
            'email' => ['required'],
            'status' => ['nullable', Rule::in(MemberStatusEnum::getAllValues())],
            'club' => ['required', JsonApiRule::toOne()],
            'membership' => ['nullable', JsonApiRule::toOne()],
            'membership.id' => ['sometimes', new MembershipHasCapacityRule($this->model()?->getKey())],
            'hasConsentedMediaPublication' => [$consentRule, JsonApiRule::boolean()],
            'divisions' => [
                'nullable',
                JsonApiRule::toMany(),
            ],
            'divisions.*.id' => [
                Rule::in($possibleDivisions),
            ],
            'media' => [JsonApiRule::toMany(), new ClaimableMedia($this->model())],
        ];
    }

    /**
     * Extra data to validate a delete request against.
     */
    public function metaForDelete(Member $member): array
    {
        return [
            'ownsMemberships' => $member->ownedMemberships()->exists(),
        ];
    }

    /**
     * Get the validation rules for deleting the resource. The owner of a
     * membership cannot be deleted, as the membership would point to a
     * member that no longer exists.
     */
    public function deleteRules(): array
    {
        return [
            'meta.ownsMemberships' => 'declined',
        ];
    }

    public function deleteMessages(): array
    {
        return [
            'meta.ownsMemberships.declined' => __('member.delete_owner_error'),
        ];
    }
}
