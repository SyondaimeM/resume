<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPortfolio;
use Illuminate\Database\Eloquent\Model;

class PortfolioExperience extends Model
{
    use BelongsToPortfolio;

    protected $table = 'portfolio_experiences';

    protected $fillable = [
        'company_name', 'position', 'employment_type', 'location', 'start_date', 'end_date',
        'is_current', 'description', 'responsibilities', 'achievements', 'display_order',
    ];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'is_current' => 'boolean'];

    public function responsibilityLines(): array
    {
        return self::lines($this->responsibilities);
    }

    public function achievementLines(): array
    {
        return self::lines($this->achievements);
    }

    public function period(): string
    {
        $start = $this->start_date?->format('M Y');
        $end = $this->is_current ? 'Present' : $this->end_date?->format('M Y');

        return implode(' – ', array_filter([$start, $end]));
    }

    public static function lines(?string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $value))));
    }
}
