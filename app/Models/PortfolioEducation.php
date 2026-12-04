<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPortfolio;
use Illuminate\Database\Eloquent\Model;

class PortfolioEducation extends Model
{
    use BelongsToPortfolio;

    protected $table = 'portfolio_educations';

    protected $fillable = ['institution', 'degree', 'field_of_study', 'start_date', 'end_date', 'description', 'display_order'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date'];

    public function period(): string
    {
        return implode(' – ', array_filter([$this->start_date?->format('Y'), $this->end_date?->format('Y')]));
    }
}
