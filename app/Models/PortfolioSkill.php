<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPortfolio;
use Illuminate\Database\Eloquent\Model;

class PortfolioSkill extends Model
{
    use BelongsToPortfolio;

    protected $table = 'portfolio_skills';

    protected $fillable = ['skill_name', 'category', 'proficiency', 'display_order'];
}
