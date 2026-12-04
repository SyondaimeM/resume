<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPortfolio;
use Illuminate\Database\Eloquent\Model;

class PortfolioCertification extends Model
{
    use BelongsToPortfolio;

    protected $table = 'portfolio_certifications';

    protected $fillable = [
        'certification_name', 'issuing_organization', 'issue_date', 'expiration_date',
        'credential_url', 'display_order',
    ];

    protected $casts = ['issue_date' => 'date', 'expiration_date' => 'date'];
}
