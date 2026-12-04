<?php

namespace App\Services;

use App\Models\PortfolioProfile;
use App\Models\User;

class PortfolioIdentityService
{
    public function sharedValues(): array
    {
        $owner = User::query()->orderBy('id')->first();
        if (!$owner) {
            return [];
        }

        return [
            'full_name' => trim($owner->firstName.' '.$owner->lastName),
            'location' => $owner->address,
            'email' => $owner->email,
            'phone' => $owner->phone_number,
            'linkedin_url' => $owner->linkedin,
            'github_url' => $owner->github,
        ];
    }

    public function apply(PortfolioProfile $profile): void
    {
        $profile->forceFill($this->sharedValues());
    }
}
