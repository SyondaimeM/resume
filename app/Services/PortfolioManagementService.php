<?php

namespace App\Services;

use App\Models\Portfolio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class PortfolioManagementService
{
    private const COLLECTIONS = [
        'experiences' => 'experiences',
        'educations' => 'educations',
        'skills' => 'skills',
        'projects' => 'projects',
        'certifications' => 'certifications',
    ];

    public function save(?Portfolio $portfolio, array $data, PortfolioIdentityService $identity): Portfolio
    {
        $oldSlug = $portfolio?->slug;
        $saved = DB::transaction(function () use ($portfolio, $data, $identity) {
            $portfolio ??= new Portfolio();
            $portfolio->fill([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'domain' => $data['domain'] ?? null,
                'template_id' => $data['template_id'],
                'theme_configuration' => $data['theme_configuration'],
                'seo_title' => $data['seo_title'] ?? null,
                'seo_description' => $data['seo_description'] ?? null,
                'og_image' => $data['og_image'] ?? null,
            ]);
            $portfolio->save();

            $portfolio->profile()->updateOrCreate([], array_merge($data['profile'], $identity->sharedValues()));

            foreach (self::COLLECTIONS as $input => $relation) {
                $portfolio->{$relation}()->delete();
                foreach ($data[$input] as $item) {
                    $portfolio->{$relation}()->create($item);
                }
            }

            return $portfolio->fresh(['profile', 'template']);
        });

        Portfolio::flushCacheFor($saved->id, $oldSlug, $saved->domain);
        Cache::forget('portfolio.sitemap');

        return $saved;
    }

    public function duplicate(Portfolio $source, string $name, string $slug, ResumePdfService $pdfs): Portfolio
    {
        $copy = DB::transaction(function () use ($source, $name, $slug) {
            $source->loadMissing([
                'profile', 'template', 'experiences', 'educations', 'skills', 'projects', 'certifications',
            ]);

            $portfolio = Portfolio::create([
                'name' => $name,
                'slug' => $slug,
                'status' => Portfolio::DRAFT,
                'template_id' => $source->template_id,
                'theme_configuration' => $source->theme_configuration,
                'seo_title' => $source->seo_title,
                'seo_description' => $source->seo_description,
                'og_image' => $source->og_image,
            ]);

            if ($source->profile) {
                $portfolio->profile()->create($source->profile->only([
                    'full_name', 'professional_title', 'professional_summary', 'location', 'email', 'phone',
                    'website', 'linkedin_url', 'github_url', 'profile_photo', 'availability_status',
                ]));
            }

            foreach (self::COLLECTIONS as $relation) {
                foreach ($source->{$relation} as $item) {
                    $portfolio->{$relation}()->create(
                        $item->makeHidden(['id', 'portfolio_id', 'created_at', 'updated_at'])->toArray()
                    );
                }
            }

            return $portfolio->fresh(['profile', 'template', 'experiences', 'educations', 'skills', 'projects', 'certifications']);
        });

        $copiedMedia = [];
        try {
            $this->copyMedia($source, $copy, $copiedMedia);
            $pdfs->generate($copy);
        } catch (\Throwable $exception) {
            foreach ($copiedMedia as $path) {
                Storage::disk('public')->delete($path);
            }
            $copy->delete();
            throw $exception;
        }

        return $copy;
    }

    private function copyMedia(Portfolio $source, Portfolio $copy, array &$copiedMedia): void
    {
        $source->loadMissing(['profile', 'projects']);
        $copy->loadMissing(['profile', 'projects']);

        if ($source->og_image) {
            $copy->og_image = $this->copyMediaPath($source->og_image, $copy->id, $copiedMedia);
            $copy->save();
        }
        if ($source->profile?->profile_photo && $copy->profile) {
            $copy->profile->profile_photo = $this->copyMediaPath($source->profile->profile_photo, $copy->id, $copiedMedia);
            $copy->profile->save();
        }

        $sourceProjects = $source->projects->values();
        foreach ($copy->projects->values() as $index => $project) {
            $original = $sourceProjects->get($index);
            if ($original?->thumbnail) {
                $project->thumbnail = $this->copyMediaPath($original->thumbnail, $copy->id, $copiedMedia);
                $project->save();
            }
        }
    }

    private function copyMediaPath(string $sourcePath, int $portfolioId, array &$copiedMedia): ?string
    {
        if (str_starts_with($sourcePath, 'http://') || str_starts_with($sourcePath, 'https://')) {
            return $sourcePath;
        }
        $disk = Storage::disk('public');
        if (!$disk->exists($sourcePath)) {
            return null;
        }
        $target = 'portfolios/'.$portfolioId.'/media/'.Str::uuid().'-'.basename($sourcePath);
        if (!$disk->copy($sourcePath, $target)) {
            throw new RuntimeException('Portfolio media could not be copied independently.');
        }
        $copiedMedia[] = $target;

        return $target;
    }
}
