<?php

namespace App\JsonApi\V1\TaxAccounts;

use App\Models\Club;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use LaravelJsonApi\Validation\Rule as JsonApiRule;
use LaravelJsonApi\Laravel\Http\Requests\ResourceRequest;

class TaxAccountRequest extends ResourceRequest
{
    /**
     * Get the validation rules for the resource.
     */
    public function rules(): array
    {
        return [
            'accountNumber' => ['required', 'string', 'max:255', $this->uniqueAccountNumberRule()],
            'description' => ['string', 'max:1000'],
            'club' => ['required', JsonApiRule::toOne()],
        ];
    }

    /**
     * An account number must be unique among the accounts a club can use:
     * its own accounts and the accounts of the chart of accounts it uses.
     * Other clubs and other charts may use the same number.
     */
    protected function uniqueAccountNumberRule(): Unique
    {
        $clubId = $this->input('data.relationships.club.data.id') ?? $this->model()?->club_id;
        $chartId = $clubId ? Club::find($clubId)?->tax_account_chart_id : null;

        return Rule::unique('tax_accounts', 'account_number')
            ->ignore($this->model()?->getKey())
            ->where(function (Builder $query) use ($clubId, $chartId) {
                // Nested, so the OR does not override the account_number condition.
                $query->where(function (Builder $query) use ($clubId, $chartId) {
                    $query->where('club_id', $clubId);

                    if ($chartId) {
                        $query->orWhere(function (Builder $query) use ($chartId) {
                            $query->whereNull('club_id')->where('tax_account_chart_id', $chartId);
                        });
                    }
                });
            });
    }
}
