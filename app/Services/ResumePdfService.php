<?php

namespace App\Services;

use App\Models\Portfolio;
use App\Models\PortfolioDocument;
use App\Support\Pdf\SimplePdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ResumePdfService
{
    public function __construct(private PortfolioIdentityService $identity)
    {
    }

    public function generate(Portfolio $portfolio): PortfolioDocument
    {
        $portfolio->loadMissing(['profile', 'experiences', 'skills', 'projects', 'educations', 'certifications']);
        $profile = $portfolio->profile;
        if ($profile) {
            $this->identity->apply($profile);
        }
        $pdf = new SimplePdf(
            $portfolio->seo_title ?: ($profile?->full_name ?? $portfolio->name).' - Resume',
            $profile?->full_name ?? $portfolio->name
        );

        $pdf->paragraph($profile?->full_name ?? $portfolio->name, 22, true, [0.08, 0.16, 0.28]);
        if ($profile?->professional_title) {
            $pdf->paragraph($profile->professional_title, 12, true, [0.15, 0.35, 0.62]);
        }

        $contact = [];
        if ($profile?->email) {
            $contact[] = [$profile->email, 'mailto:'.$profile->email, false];
        }
        foreach ([
            [$profile?->location, null],
            [$profile?->phone, null],
            [$profile?->website, $profile?->website],
            [$profile?->linkedin_url, $profile?->linkedin_url],
            [$profile?->github_url, $profile?->github_url],
        ] as [$label, $url]) {
            if ($label) {
                $contact[] = [$label, $url, false];
            }
        }
        if ($contact) {
            $pdf->runs($contact, 8, [0.25, 0.3, 0.36], '  |  ');
        }
        $pdf->space(10);

        if ($profile?->professional_summary) {
            $this->section($pdf, 'Professional Summary');
            $pdf->paragraph($profile->professional_summary, 10);
        }

        if ($portfolio->skills->isNotEmpty()) {
            $this->section($pdf, 'Skills');
            foreach ($portfolio->skills->groupBy(fn ($skill) => $skill->category ?: 'Skills') as $category => $skills) {
                $pdf->paragraph($category.': '.$skills->pluck('skill_name')->implode(', '), 9);
            }
        }

        if ($portfolio->experiences->isNotEmpty()) {
            $this->section($pdf, 'Experience');
            foreach ($portfolio->experiences as $experience) {
                $pdf->ensureSpace(34);
                $pdf->paragraph($experience->position.' — '.$experience->company_name, 11, true);
                $meta = trim(implode(' | ', array_filter([$experience->period(), $experience->location, $experience->employment_type])));
                if ($meta !== '') {
                    $pdf->paragraph($meta, 8, false, [0.35, 0.38, 0.42]);
                }
                if ($experience->description) {
                    $pdf->paragraph($experience->description, 9);
                }
                foreach (array_merge($experience->responsibilityLines(), $experience->achievementLines()) as $line) {
                    $pdf->bullet($line, 9);
                }
            }
        }

        if ($portfolio->educations->isNotEmpty()) {
            $this->section($pdf, 'Education');
            foreach ($portfolio->educations as $education) {
                $pdf->ensureSpace(30);
                $pdf->paragraph($education->degree.($education->field_of_study ? ', '.$education->field_of_study : ''), 10, true);
                $pdf->paragraph($education->institution.($education->period() ? ' | '.$education->period() : ''), 9);
                if ($education->description) {
                    $pdf->paragraph($education->description, 9);
                }
            }
        }

        if ($portfolio->certifications->isNotEmpty()) {
            $this->section($pdf, 'Certifications');
            foreach ($portfolio->certifications as $certification) {
                $text = $certification->certification_name;
                if ($certification->issuing_organization) {
                    $text .= ' — '.$certification->issuing_organization;
                }
                if ($certification->issue_date) {
                    $text .= ' ('.$certification->issue_date->format('Y').')';
                }
                $pdf->bullet($text, 9);
            }
        }

        if ($portfolio->projects->isNotEmpty()) {
            $this->section($pdf, 'Selected Projects');
            foreach ($portfolio->projects->where('is_featured', true) as $project) {
                $pdf->ensureSpace(30);
                $pdf->paragraph($project->title, 10, true);
                if ($project->description) {
                    $pdf->paragraph($project->description, 9);
                }
                if ($project->technologies) {
                    $pdf->paragraph('Technologies: '.$project->technologies, 8, false, [0.35, 0.38, 0.42]);
                }
            }
        }

        return $this->storeGenerated($portfolio, $pdf->output());
    }

    public function upload(Portfolio $portfolio, UploadedFile $file): PortfolioDocument
    {
        $header = file_get_contents($file->getRealPath(), false, null, 0, 5);
        if ($header !== '%PDF-') {
            throw new RuntimeException('The uploaded resume is not a valid PDF document.');
        }

        $directory = 'portfolios/'.$portfolio->id.'/resumes';
        $filename = Str::uuid().'.pdf';
        $path = $file->storeAs($directory, $filename, PortfolioDocument::DISK);
        if (!$path) {
            throw new RuntimeException('The uploaded resume could not be stored.');
        }

        try {
            return $this->activate($portfolio, $path, PortfolioDocument::TYPE_UPLOADED, $file->getClientOriginalName());
        } catch (\Throwable $exception) {
            Storage::disk(PortfolioDocument::DISK)->delete($path);
            throw $exception;
        }
    }

    private function storeGenerated(Portfolio $portfolio, string $contents): PortfolioDocument
    {
        $path = 'portfolios/'.$portfolio->id.'/resumes/'.Str::uuid().'.pdf';
        if (!Storage::disk(PortfolioDocument::DISK)->put($path, $contents)) {
            throw new RuntimeException('The generated resume could not be stored.');
        }

        try {
            return $this->activate($portfolio, $path, PortfolioDocument::TYPE_GENERATED, Str::slug($portfolio->name).'-resume.pdf');
        } catch (\Throwable $exception) {
            Storage::disk(PortfolioDocument::DISK)->delete($path);
            throw $exception;
        }
    }

    private function activate(Portfolio $portfolio, string $path, string $type, string $filename): PortfolioDocument
    {
        return DB::transaction(function () use ($portfolio, $path, $type, $filename) {
            Portfolio::query()->lockForUpdate()->findOrFail($portfolio->id);
            $portfolio->documents()->where('is_active', true)->update(['is_active' => false]);

            return $portfolio->documents()->create([
                'document_type' => $type,
                'file_path' => $path,
                'original_filename' => $filename,
                'generated_at' => $type === PortfolioDocument::TYPE_GENERATED ? now() : null,
                'is_active' => true,
            ]);
        });
    }

    private function section(SimplePdf $pdf, string $title): void
    {
        $pdf->space(6);
        $pdf->paragraph($title, 12, true, [0.08, 0.16, 0.28]);
        $pdf->rule(0.82, 2);
    }
}
