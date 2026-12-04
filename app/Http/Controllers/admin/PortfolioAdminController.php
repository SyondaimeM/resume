<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SavePortfolioRequest;
use App\Models\Portfolio;
use App\Models\PortfolioDocument;
use App\Models\PortfolioTemplate;
use App\Services\PortfolioAnalyticsService;
use App\Services\PortfolioManagementService;
use App\Services\PortfolioIdentityService;
use App\Services\PortfolioTemplateService;
use App\Services\ResumePdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class PortfolioAdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorizeOwner($request);
        $portfolios = Portfolio::query()->where('is_primary', false)
            ->with(['profile', 'template', 'activeDocument'])
            ->withCount([
                'analytics as total_visits' => fn ($query) => $query->where('event_type', 'page_view'),
                'analytics as pdf_downloads' => fn ($query) => $query->where('event_type', 'pdf_download'),
            ])
            ->latest('updated_at')->get();

        return view('admin.portfolios.index', compact('portfolios'));
    }

    public function templates(Request $request, PortfolioTemplateService $templates)
    {
        $this->authorizeOwner($request);
        $templates->sync();

        return view('admin.portfolios.templates', ['templates' => PortfolioTemplate::where('is_active', true)->orderBy('name')->get()]);
    }

    public function documents(Request $request)
    {
        $this->authorizeOwner($request);
        $portfolios = Portfolio::where('is_primary', false)->with(['profile', 'activeDocument'])->orderBy('name')->get();

        return view('admin.portfolios.documents', compact('portfolios'));
    }

    public function create(Request $request)
    {
        $this->authorizeOwner($request);

        return view('admin.portfolios.form', [
            'portfolio' => new Portfolio(),
            'templates' => PortfolioTemplate::where('is_active', true)->orderBy('name')->get(),
            'defaultTheme' => config('portfolio_templates.templates.'.config('portfolio_templates.default').'.configuration', []),
            'duplicateSource' => null,
            'sharedIdentity' => app(PortfolioIdentityService::class)->sharedValues(),
        ]);
    }

    public function store(
        SavePortfolioRequest $request,
        PortfolioManagementService $management,
        ResumePdfService $pdfs
    ) {
        return $this->persist($request, null, $management, $pdfs);
    }

    public function edit(Request $request, Portfolio $portfolio)
    {
        $this->authorizeOwner($request, $portfolio);
        abort_if($portfolio->is_primary, 404);
        $portfolio->load(['profile', 'template', 'experiences', 'educations', 'skills', 'projects', 'certifications', 'activeDocument']);

        return view('admin.portfolios.form', [
            'portfolio' => $portfolio,
            'templates' => PortfolioTemplate::where('is_active', true)->orderBy('name')->get(),
            'defaultTheme' => $portfolio->theme_configuration ?: config('portfolio_templates.templates.'.config('portfolio_templates.default').'.configuration', []),
            'duplicateSource' => null,
            'sharedIdentity' => app(PortfolioIdentityService::class)->sharedValues(),
        ]);
    }

    public function update(
        SavePortfolioRequest $request,
        Portfolio $portfolio,
        PortfolioManagementService $management,
        ResumePdfService $pdfs
    ) {
        abort_if($portfolio->is_primary, 404);

        return $this->persist($request, $portfolio, $management, $pdfs);
    }

    public function duplicateForm(Request $request, Portfolio $portfolio)
    {
        $this->authorizeOwner($request, $portfolio);
        abort_if($portfolio->is_primary, 404);

        $portfolio->load('profile');

        return view('admin.portfolios.duplicate', [
            'portfolio' => $portfolio,
            'defaultSlug' => $this->uniqueCopySlug($portfolio->slug),
        ]);
    }

    public function duplicate(
        Request $request,
        Portfolio $portfolio,
        PortfolioManagementService $management,
        ResumePdfService $pdfs
    ) {
        $this->authorizeOwner($request, $portfolio);
        abort_if($portfolio->is_primary, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'required', 'string', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                'not_in:admin,api,storage,settings,dashboard,login,logout,register,home,experience,projects,education,skills,message,contact,password,client-errors',
                'unique:portfolios,slug',
            ],
        ]);

        $copy = $management->duplicate($portfolio, $data['name'], $data['slug'], $pdfs);

        return redirect()->route('admin.portfolios.edit', $copy)->with('success', 'Portfolio duplicated with an independent resume document.');
    }

    public function publish(Request $request, Portfolio $portfolio)
    {
        $this->authorizeOwner($request, $portfolio);
        abort_if($portfolio->is_primary, 404);
        $portfolio->load(['profile', 'activeDocument']);
        if (!$portfolio->profile || !$portfolio->profile->full_name || !$portfolio->profile->professional_title) {
            throw ValidationException::withMessages(['portfolio' => 'Add a full name and professional title before publishing.']);
        }
        if (!$portfolio->activeDocument || !$portfolio->activeDocument->exists()) {
            throw ValidationException::withMessages(['portfolio' => 'Generate or upload a PDF resume before publishing.']);
        }

        $portfolio->forceFill(['status' => Portfolio::PUBLISHED, 'published_at' => $portfolio->published_at ?: now()])->save();

        return back()->with('success', 'Portfolio published.');
    }

    public function unpublish(Request $request, Portfolio $portfolio)
    {
        $this->authorizeOwner($request, $portfolio);
        abort_if($portfolio->is_primary, 404);
        $portfolio->forceFill(['status' => Portfolio::DRAFT, 'published_at' => null])->save();

        return back()->with('success', 'Portfolio is now a private draft.');
    }

    public function archive(Request $request, Portfolio $portfolio)
    {
        $this->authorizeOwner($request, $portfolio);
        abort_if($portfolio->is_primary, 404);
        $portfolio->forceFill(['status' => Portfolio::ARCHIVED])->save();

        return back()->with('success', 'Portfolio archived.');
    }

    public function destroy(Request $request, Portfolio $portfolio)
    {
        $this->authorizeOwner($request, $portfolio);
        abort_if($portfolio->is_primary, 404);
        $portfolio->delete();

        return redirect()->route('admin.portfolios.index')->with('success', 'Portfolio and its private documents were deleted.');
    }

    public function preview(Request $request, Portfolio $portfolio)
    {
        $this->authorizeOwner($request, $portfolio);
        abort_if($portfolio->is_primary, 404);

        $portfolio->load(['profile', 'template', 'experiences', 'educations', 'skills', 'projects', 'certifications', 'activeDocument']);
        if ($portfolio->profile) {
            app(PortfolioIdentityService::class)->apply($portfolio->profile);
        }

        return view('portfolio.render', ['portfolio' => $portfolio, 'preview' => true]);
    }

    public function analytics(Request $request, PortfolioAnalyticsService $analytics)
    {
        $this->authorizeOwner($request);
        $range = $request->validate([
            'range' => ['nullable', 'in:7,30,90,custom'],
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date', 'after_or_equal:start'],
        ]);
        $rangeName = $range['range'] ?? '30';
        if ($rangeName === 'custom' && (empty($range['start']) || empty($range['end']))) {
            throw ValidationException::withMessages(['start' => 'Choose both dates for a custom range.']);
        }
        $end = now()->startOfDay();
        $start = $rangeName === 'custom' && !empty($range['start'])
            ? Carbon::parse($range['start'])->startOfDay()
            : $end->copy()->subDays(((int) $rangeName) - 1);
        if ($rangeName === 'custom' && !empty($range['end'])) {
            $end = Carbon::parse($range['end'])->startOfDay();
        }
        if ($start->gt($end) || $start->diffInDays($end) > 365) {
            throw ValidationException::withMessages(['start' => 'Choose a valid date range of no more than one year.']);
        }

        $portfolios = Portfolio::where('is_primary', false)->withCount([
            'analytics as visits' => fn ($query) => $query->where('event_type', 'page_view')
                ->whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()]),
            'analytics as downloads' => fn ($query) => $query->where('event_type', 'pdf_download')
                ->whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()]),
        ])->orderByDesc('visits')->get();
        $selectedId = $request->integer('portfolio_id');
        $selected = $selectedId ? $portfolios->firstWhere('id', $selectedId) : $portfolios->first();
        $summary = $selected ? $analytics->summary($selected, $start, $end) : null;

        return view('admin.portfolios.analytics', compact('portfolios', 'selected', 'summary', 'start', 'end', 'rangeName'));
    }

    public function generateResume(Request $request, Portfolio $portfolio, ResumePdfService $pdfs)
    {
        $this->authorizeOwner($request, $portfolio);
        abort_if($portfolio->is_primary, 404);
        $pdfs->generate($portfolio);

        return back()->with('success', 'A new portfolio-specific PDF resume was generated.');
    }

    public function uploadResume(Request $request, Portfolio $portfolio, ResumePdfService $pdfs)
    {
        $this->authorizeOwner($request, $portfolio);
        abort_if($portfolio->is_primary, 404);
        $validated = $request->validate(['resume' => ['required', 'file', 'mimes:pdf', 'max:10240']]);
        $header = file_get_contents($validated['resume']->getRealPath(), false, null, 0, 5);
        if ($header !== '%PDF-') {
            throw ValidationException::withMessages(['resume' => 'The uploaded file does not contain a valid PDF header.']);
        }
        $pdfs->upload($portfolio, $validated['resume']);

        return back()->with('success', 'The independent resume PDF was uploaded.');
    }

    public function removeResume(Request $request, Portfolio $portfolio)
    {
        $this->authorizeOwner($request, $portfolio);
        abort_if($portfolio->is_primary, 404);
        $document = $portfolio->activeDocument;
        abort_unless($document, 404);
        $document->delete();
        if ($portfolio->status === Portfolio::PUBLISHED) {
            $portfolio->forceFill(['status' => Portfolio::DRAFT, 'published_at' => null])->save();
        }

        return back()->with('success', 'The active PDF was removed and the portfolio is now a private draft.');
    }

    public function downloadDocument(Request $request, Portfolio $portfolio, int $documentId)
    {
        $this->authorizeOwner($request, $portfolio);
        abort_if($portfolio->is_primary, 404);
        $document = $portfolio->documents()->findOrFail($documentId);
        abort_unless($document->exists(), 404);

        return response()->download(
            Storage::disk(PortfolioDocument::DISK)->path($document->file_path),
            $portfolio->slug.'-resume.pdf',
            ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff']
        );
    }

    public function previewDocument(Request $request, Portfolio $portfolio, int $documentId)
    {
        $this->authorizeOwner($request, $portfolio);
        abort_if($portfolio->is_primary, 404);
        $document = $portfolio->documents()->findOrFail($documentId);
        abort_unless($document->exists(), 404);

        return response()->file(Storage::disk(PortfolioDocument::DISK)->path($document->file_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$portfolio->slug.'-resume.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function persist(
        SavePortfolioRequest $request,
        ?Portfolio $portfolio,
        PortfolioManagementService $management,
        ResumePdfService $pdfs
    ) {
        $data = $request->validated();
        $data['theme_configuration']['show_photo'] = $request->boolean('theme_configuration.show_photo');
        $data['theme_configuration']['show_social'] = $request->boolean('theme_configuration.show_social');
        $data['theme_configuration']['hidden_sections'] = $data['theme_configuration']['hidden_sections'] ?? [];
        $template = PortfolioTemplate::findOrFail($data['template_id']);
        $data['theme_configuration'] = array_merge($template->configuration ?? [], $data['theme_configuration']);

        foreach ([
            'experiences' => [
                'company_name' => 'required|string|max:255', 'position' => 'required|string|max:255',
                'employment_type' => 'nullable|string|max:50', 'location' => 'nullable|string|max:255',
                'start_date' => 'nullable|date', 'end_date' => 'nullable|date',
                'is_current' => 'nullable|boolean', 'description' => 'nullable|string|max:10000',
                'responsibilities' => 'nullable|string|max:10000', 'achievements' => 'nullable|string|max:10000',
                'display_order' => 'nullable|integer|min:0',
            ],
            'educations' => [
                'institution' => 'required|string|max:255', 'degree' => 'required|string|max:255',
                'field_of_study' => 'nullable|string|max:255', 'start_date' => 'nullable|date',
                'end_date' => 'nullable|date', 'description' => 'nullable|string|max:10000',
                'display_order' => 'nullable|integer|min:0',
            ],
            'skills' => [
                'skill_name' => 'required|string|max:255', 'category' => 'nullable|string|max:255',
                'proficiency' => 'nullable|integer|min:0|max:100', 'display_order' => 'nullable|integer|min:0',
            ],
            'projects' => [
                'title' => 'required|string|max:255', 'slug' => 'nullable|string|max:255|alpha_dash',
                'description' => 'nullable|string|max:10000', 'technologies' => 'nullable|string|max:2000',
                'project_url' => 'nullable|url:http,https', 'github_url' => 'nullable|url:http,https',
                'thumbnail' => ['nullable', 'string', 'max:255', 'not_regex:/\\.\\./'],
                'display_order' => 'nullable|integer|min:0', 'is_featured' => 'nullable|boolean',
            ],
            'certifications' => [
                'certification_name' => 'required|string|max:255', 'issuing_organization' => 'nullable|string|max:255',
                'issue_date' => 'nullable|date', 'expiration_date' => 'nullable|date',
                'credential_url' => 'nullable|url:http,https', 'display_order' => 'nullable|integer|min:0',
            ],
        ] as $collection => $rules) {
            $data[$collection] = $this->parseCollection($data[$collection.'_json'] ?? null, $collection, $rules);
            unset($data[$collection.'_json']);
        }

        $newPhoto = null;
        $newOgImage = null;
        $oldPhoto = $portfolio?->profile?->profile_photo;
        $oldOgImage = $portfolio?->og_image;
        if ($request->hasFile('resume')
            && file_get_contents($request->file('resume')->getRealPath(), false, null, 0, 5) !== '%PDF-') {
            throw ValidationException::withMessages(['resume' => 'The uploaded file does not contain a valid PDF header.']);
        }
        if ($request->hasFile('profile_photo_upload')) {
            $newPhoto = $request->file('profile_photo_upload')->store('portfolios/profiles', 'public');
            if (!$newPhoto) {
                throw new \RuntimeException('The profile image could not be stored.');
            }
            $data['profile']['profile_photo'] = $newPhoto;
        } elseif ($portfolio?->profile?->profile_photo) {
            $data['profile']['profile_photo'] = $portfolio->profile->profile_photo;
        }
        if ($request->hasFile('og_image_upload')) {
            $newOgImage = $request->file('og_image_upload')->store('portfolios/open-graph', 'public');
            if (!$newOgImage) {
                if ($newPhoto) {
                    Storage::disk('public')->delete($newPhoto);
                }
                throw new \RuntimeException('The Open Graph image could not be stored.');
            }
            $data['og_image'] = $newOgImage;
        } else {
            $data['og_image'] = $oldOgImage;
        }

        try {
            $saved = $management->save($portfolio, $data, app(PortfolioIdentityService::class));
        } catch (\Throwable $exception) {
            if ($newPhoto) {
                Storage::disk('public')->delete($newPhoto);
            }
            if ($newOgImage) {
                Storage::disk('public')->delete($newOgImage);
            }
            throw $exception;
        }
        if ($newPhoto && $oldPhoto && $oldPhoto !== $newPhoto) {
            Storage::disk('public')->delete($oldPhoto);
        }
        if ($newOgImage && $oldOgImage && $oldOgImage !== $newOgImage) {
            Storage::disk('public')->delete($oldOgImage);
        }
        if ($request->hasFile('resume')) {
            $pdfs->upload($saved, $request->file('resume'));
        }

        return redirect()->route('admin.portfolios.edit', $saved)->with('success', 'Portfolio saved.');
    }

    private function parseCollection(?string $json, string $field, array $rules): array
    {
        if ($json === null || trim($json) === '') {
            return [];
        }
        $items = json_decode($json, true);
        if (!is_array($items) || array_values($items) !== $items || count($items) > 100) {
            throw ValidationException::withMessages([$field.'_json' => 'Enter a JSON array with no more than 100 items.']);
        }

        $validated = [];
        $seenSlugs = [];
        foreach ($items as $index => $item) {
            if (!is_array($item)) {
                throw ValidationException::withMessages([$field.'_json' => 'Each JSON entry must be an object.']);
            }
            $validator = Validator::make($item, $rules);
            if ($validator->fails()) {
                throw ValidationException::withMessages([
                    $field.'_json' => 'Entry '.($index + 1).': '.$validator->errors()->first(),
                ]);
            }
            $clean = $validator->validated();
            $clean['display_order'] = (int) ($clean['display_order'] ?? 0);
            if ($field === 'experiences') {
                $clean['is_current'] = (bool) ($clean['is_current'] ?? false);
            } elseif ($field === 'projects') {
                $clean['is_featured'] = (bool) ($clean['is_featured'] ?? false);
                if (!empty($clean['slug'])) {
                    if (isset($seenSlugs[$clean['slug']])) {
                        throw ValidationException::withMessages([$field.'_json' => 'Project slugs must be unique within this portfolio.']);
                    }
                    $seenSlugs[$clean['slug']] = true;
                }
            }
            $validated[] = $clean;
        }

        return $validated;
    }

    private function uniqueCopySlug(string $slug): string
    {
        $base = Str::limit($slug.'-copy', 55, '');
        $candidate = $base;
        $suffix = 2;
        while (Portfolio::where('slug', $candidate)->exists()) {
            $candidate = Str::limit($base, 55 - strlen((string) $suffix), '').'-'.$suffix++;
        }

        return $candidate;
    }

    private function authorizeOwner(Request $request, ?Portfolio $portfolio = null): void
    {
        $ability = $portfolio ? 'manage' : 'viewAny';
        abort_unless($request->user()->can($ability, $portfolio ?? Portfolio::class), 403);
    }
}
