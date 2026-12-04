<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPortfolio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PortfolioDocument extends Model
{
    use BelongsToPortfolio;

    protected $table = 'portfolio_documents';

    public const DISK = 'local';
    public const TYPE_UPLOADED = 'uploaded';
    public const TYPE_GENERATED = 'generated';

    protected $fillable = ['document_type', 'file_path', 'original_filename', 'generated_at', 'is_active'];

    protected $casts = ['generated_at' => 'datetime', 'is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::deleted(function (self $document) {
            Storage::disk(self::DISK)->delete($document->file_path);
        });
    }

    public function exists(): bool
    {
        return Storage::disk(self::DISK)->exists($this->file_path);
    }
}
