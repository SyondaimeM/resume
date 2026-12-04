<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPortfolio;
use Illuminate\Database\Eloquent\Model;

class PortfolioProfile extends Model
{
    use BelongsToPortfolio;

    protected $table = 'portfolio_profiles';

    protected $fillable = [
        'full_name', 'professional_title', 'professional_summary', 'location', 'email', 'phone',
        'website', 'linkedin_url', 'github_url', 'profile_photo', 'availability_status',
    ];
}
