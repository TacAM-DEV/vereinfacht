<?php

namespace App\Policies;

use App\Models\DashboardLink;
use Illuminate\Foundation\Auth\User;

/**
 * Every club and club user may read the links (they are the same for all
 * clubs). Changes are only possible for super admins (Gate::before).
 */
class DashboardLinkPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, DashboardLink $dashboardLink): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, DashboardLink $dashboardLink): bool
    {
        return false;
    }

    public function delete(User $user, DashboardLink $dashboardLink): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
