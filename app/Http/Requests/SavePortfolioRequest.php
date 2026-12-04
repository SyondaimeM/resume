<?php

namespace App\Http\Requests;

use App\Models\Portfolio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePortfolioRequest extends FormRequest
{
    private const RESERVED_SLUGS = [
        'admin', 'api', 'storage', 'settings', 'dashboard', 'login', 'logout', 'register',
        'home', 'experience', 'projects', 'education', 'skills', 'message', 'contact',
        'password', 'client-errors', 'sitemap.xml',
    ];

    protected function prepareForValidation(): void
    {
        if ($this->has('slug')) {
            $this->merge(['slug' => strtolower(trim((string) $this->input('slug')))]);
        }
        if ($this->has('domain')) {
            $this->merge(['domain' => strtolower(trim((string) $this->input('domain'))) ?: null]);
        }
    }

    public function authorize(): bool
    {
        if (!$this->user()) {
            return false;
        }
        $portfolio = $this->route('portfolio');

        return $portfolio instanceof Portfolio
            ? $this->user()->can('manage', $portfolio)
            : $this->user()->can('viewAny', Portfolio::class);
    }

    public function rules(): array
    {
        $portfolio = $this->route('portfolio');
        $templateRule = Rule::exists('portfolio_templates', 'id')->where('is_active', true);

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'required', 'string', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(self::RESERVED_SLUGS),
                Rule::unique('portfolios', 'slug')->ignore($portfolio instanceof Portfolio ? $portfolio->id : null),
            ],
            'template_id' => ['required', 'integer', $templateRule],
            'domain' => [
                'nullable', 'string', 'max:253',
                'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)+[a-z]{2,63}$/',
                Rule::notIn([strtolower((string) parse_url(config('app.url'), PHP_URL_HOST))]),
                Rule::unique('portfolios', 'domain')->ignore($portfolio instanceof Portfolio ? $portfolio->id : null),
            ],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'profile.full_name' => ['required', 'string', 'max:255'],
            'profile.professional_title' => ['nullable', 'string', 'max:255'],
            'profile.professional_summary' => ['nullable', 'string', 'max:10000'],
            'profile.location' => ['nullable', 'string', 'max:255'],
            'profile.email' => ['nullable', 'email', 'max:255'],
            'profile.phone' => ['nullable', 'string', 'max:50'],
            'profile.website' => ['nullable', 'url:http,https', 'max:255'],
            'profile.linkedin_url' => ['nullable', 'url:http,https', 'max:255'],
            'profile.github_url' => ['nullable', 'url:http,https', 'max:255'],
            'profile.availability_status' => ['nullable', 'string', 'max:100'],
            'theme_configuration.primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_configuration.secondary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_configuration.font' => ['required', Rule::in(array_keys(config('portfolio_templates.fonts', [])))],
            'theme_configuration.mode' => ['required', Rule::in(['light', 'dark'])],
            'theme_configuration.header_layout' => ['required', Rule::in(config('portfolio_templates.header_layouts', []))],
            'theme_configuration.show_photo' => ['sometimes', 'boolean'],
            'theme_configuration.show_social' => ['sometimes', 'boolean'],
            'theme_configuration.cta_text' => ['required', 'string', 'max:80'],
            'theme_configuration.section_order' => ['required', 'array'],
            'theme_configuration.section_order.*' => ['required', 'distinct', Rule::in(config('portfolio_templates.sections', []))],
            'theme_configuration.hidden_sections' => ['nullable', 'array'],
            'theme_configuration.hidden_sections.*' => ['required', Rule::in(config('portfolio_templates.sections', []))],
            'experiences_json' => ['nullable', 'string', 'json', 'max:100000'],
            'educations_json' => ['nullable', 'string', 'json', 'max:50000'],
            'skills_json' => ['nullable', 'string', 'json', 'max:50000'],
            'projects_json' => ['nullable', 'string', 'json', 'max:100000'],
            'certifications_json' => ['nullable', 'string', 'json', 'max:50000'],
            'resume' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'profile_photo_upload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'og_image_upload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'Use lowercase letters, numbers, and single hyphens only.',
            'slug.not_in' => 'That URL is reserved for an existing system page.',
            'theme_configuration.primary_color.regex' => 'Enter a six-digit hex color such as #2563eb.',
            'theme_configuration.secondary_color.regex' => 'Enter a six-digit hex color such as #2563eb.',
        ];
    }
}
