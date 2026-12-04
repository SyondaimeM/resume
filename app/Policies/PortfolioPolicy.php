<?php

namespace App\Policies;

use App\Models\Portfolio;
use App\Models\User;

class PortfolioPolicy
{
    public function viewAny(User $user): bool
    {
        return (int) User::query()->min('id') === (int) $user->id;
    }

    public function manage(User $user, Portfolio $portfolio): bool
    {
        return $this->viewAny($user) && !$portfolio->is_primary;
    }
}
