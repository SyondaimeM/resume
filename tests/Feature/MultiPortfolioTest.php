<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\PortfolioDocument;
use App\Models\PortfolioTemplate;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MultiPortfolioTest extends TestCase
{
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        $this->owner = User::create([
            'firstName' => 'Sanish',
            'lastName' => 'Maharjan',
            'email' => 'owner@example.test',
            'github' => 'https://github.com/SyondaimeM',
            'linkedin' => 'https://linkedin.com/in/sanish',
            'password' => bcrypt('test-password'),
        ]);
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_private_portfolio_crud_publish_and_public_content_are_scoped(): void
    {
        $this->actingAs($this->owner);
        $this->post(route('admin.portfolios.store'), $this->payload('backend'))
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $portfolio = Portfolio::where('slug', 'backend')->firstOrFail();

        $this->assertSame('draft', $portfolio->status);
        $this->assertSame('Sanish Maharjan', $portfolio->profile->full_name);
        $this->assertSame('Backend Engineer', $portfolio->profile->professional_title);
        $this->get('/backend')->assertNotFound();
        $this->post(route('admin.portfolios.publish', $portfolio))->assertSessionHasErrors('portfolio');

        $this->post(route('admin.portfolios.resume.generate', $portfolio))->assertSessionHasNoErrors();
        $document = $portfolio->fresh()->activeDocument;
        $this->assertNotNull($document);
        Storage::disk('local')->assertExists($document->file_path);
        $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($document->file_path));

        $this->post(route('admin.portfolios.publish', $portfolio))->assertSessionHasNoErrors();
        $response = $this->withHeader('User-Agent', 'Mozilla/5.0')->get('/backend')->assertOk();
        $response->assertSee('Backend Engineer')->assertSee('Summary unique to backend');
        $response->assertSee('template-minimal-professional', false);
        $this->get('/backend/resume.pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertDatabaseHas('portfolio_analytics', ['portfolio_id' => $portfolio->id, 'event_type' => 'page_view']);
        $this->assertDatabaseHas('portfolio_analytics', ['portfolio_id' => $portfolio->id, 'event_type' => 'pdf_download']);
    }

    public function test_duplicate_has_separate_slug_pdf_and_content_without_analytics(): void
    {
        $this->actingAs($this->owner);
        $this->post(route('admin.portfolios.store'), $this->payload('source'))->assertSessionHasNoErrors();
        $source = Portfolio::where('slug', 'source')->firstOrFail();
        $this->post(route('admin.portfolios.resume.generate', $source))->assertSessionHasNoErrors();
        $this->post(route('admin.portfolios.publish', $source))->assertSessionHasNoErrors();
        $this->withHeader('User-Agent', 'Mozilla/5.0')->get('/source')->assertOk();
        $originalDocument = $source->fresh()->activeDocument;

        $this->post(route('admin.portfolios.duplicate', $source), ['name' => 'Developer focus', 'slug' => 'developer'])
            ->assertSessionHasNoErrors();
        $copy = Portfolio::where('slug', 'developer')->firstOrFail();

        $this->assertSame('draft', $copy->status);
        $this->assertSame('Summary unique to backend', $copy->profile->professional_summary);
        $this->assertSame(1, $copy->experiences()->count());
        $this->assertNotSame($originalDocument->file_path, $copy->activeDocument->file_path);
        Storage::disk('local')->assertExists($originalDocument->file_path);
        Storage::disk('local')->assertExists($copy->activeDocument->file_path);
        $this->assertDatabaseMissing('portfolio_analytics', ['portfolio_id' => $copy->id]);
        $this->get('/developer')->assertNotFound();

        $updated = $this->payload('source');
        $updated['profile']['professional_summary'] = 'Changed only on the source';
        $updated['experiences_json'] = '[]';
        $this->put(route('admin.portfolios.update', $source), $updated)->assertSessionHasNoErrors();
        $this->assertSame('Changed only on the source', $source->fresh()->profile->professional_summary);
        $this->assertSame('Summary unique to backend', $copy->fresh()->profile->professional_summary);
        $this->assertSame(0, $source->experiences()->count());
        $this->assertSame(1, $copy->experiences()->count());
        $this->post(route('admin.portfolios.publish', $copy))->assertSessionHasNoErrors();
        $this->get('/developer')->assertOk()->assertSee('Summary unique to backend')->assertDontSee('Changed only on the source');

        $this->delete(route('admin.portfolios.destroy', $source))->assertRedirect(route('admin.portfolios.index'));
        $this->assertDatabaseHas('portfolios', ['id' => $copy->id, 'slug' => 'developer']);
        Storage::disk('local')->assertExists($copy->fresh()->activeDocument->file_path);
        $this->get('/source')->assertNotFound();
    }

    public function test_slugs_templates_authentication_and_cross_portfolio_documents_are_guarded(): void
    {
        $this->get(route('admin.portfolios.index'))->assertRedirect('/login');
        $other = User::create([
            'firstName' => 'Other', 'lastName' => 'User', 'email' => 'other@example.test',
            'password' => bcrypt('test-password'),
        ]);
        $this->actingAs($other)->get(route('admin.portfolios.index'))->assertForbidden();

        $this->actingAs($this->owner);
        $this->post(route('admin.portfolios.store'), $this->payload('admin'))
            ->assertSessionHasErrors('slug');
        $this->post(route('admin.portfolios.store'), $this->payload('bad-slug'))
            ->assertSessionHasNoErrors();
        $this->post(route('admin.portfolios.store'), $this->payload('bad-slug'))
            ->assertSessionHasErrors('slug');
        $portfolio = Portfolio::where('slug', 'bad-slug')->firstOrFail();
        $document = $portfolio->documents()->create([
            'document_type' => PortfolioDocument::TYPE_GENERATED,
            'file_path' => 'portfolios/private.pdf',
            'original_filename' => 'private.pdf',
            'is_active' => true,
        ]);
        Storage::disk('local')->put($document->file_path, '%PDF-test');
        $secondData = $this->payload('second');
        $this->post(route('admin.portfolios.store'), $secondData)->assertSessionHasNoErrors();
        $second = Portfolio::where('slug', 'second')->firstOrFail();

        $this->get(route('admin.portfolios.document.download', [$second, $document]))->assertNotFound();
        $this->get(route('admin.portfolios.document.preview', [$second, $document]))->assertNotFound();
        $this->get(route('admin.portfolios.templates'))->assertOk()
            ->assertSee('Minimal Professional')->assertSee('Modern Developer')->assertSee('Executive Professional');
        $this->get(route('admin.portfolios.documents'))->assertOk();
    }

    public function test_repeated_same_day_refreshes_do_not_inflate_unique_visitors(): void
    {
        $this->actingAs($this->owner);
        $this->post(route('admin.portfolios.store'), $this->payload('analytics'))->assertSessionHasNoErrors();
        $portfolio = Portfolio::where('slug', 'analytics')->firstOrFail();
        $this->post(route('admin.portfolios.resume.generate', $portfolio));
        $this->post(route('admin.portfolios.publish', $portfolio));
        $this->withHeader('User-Agent', 'Mozilla/5.0')->get('/analytics')->assertOk();
        $this->withHeader('User-Agent', 'Mozilla/5.0')->get('/analytics')->assertOk();

        $this->assertSame(1, $portfolio->analytics()->where('event_type', 'page_view')->count());
        $this->get(route('admin.portfolios.analytics'))->assertOk()->assertSee('Unique daily visitors');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/analytics');
    }

    public function test_upload_remove_and_invalid_pdf_handling_are_portfolio_specific(): void
    {
        $this->actingAs($this->owner);
        $this->post(route('admin.portfolios.store'), $this->payload('uploaded'))->assertSessionHasNoErrors();
        $portfolio = Portfolio::where('slug', 'uploaded')->firstOrFail();

        $this->post(route('admin.portfolios.resume.upload', $portfolio), [
            'resume' => UploadedFile::fake()->createWithContent('invalid.pdf', 'not a pdf'),
        ])->assertSessionHasErrors('resume');
        $this->assertNull($portfolio->activeDocument);

        $this->post(route('admin.portfolios.resume.upload', $portfolio), [
            'resume' => UploadedFile::fake()->createWithContent('resume.pdf', "%PDF-1.4\nportfolio resume"),
        ])->assertSessionHasNoErrors();
        $document = $portfolio->fresh()->activeDocument;
        $this->assertSame(PortfolioDocument::TYPE_UPLOADED, $document->document_type);
        Storage::disk('local')->assertExists($document->file_path);
        $this->get(route('admin.portfolios.document.preview', [$portfolio, $document]))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->post(route('admin.portfolios.publish', $portfolio))->assertSessionHasNoErrors();
        $this->delete(route('admin.portfolios.resume.remove', $portfolio))->assertSessionHasNoErrors();
        $this->assertSame('draft', $portfolio->fresh()->status);
        Storage::disk('local')->assertMissing($document->file_path);
        $this->get('/uploaded')->assertNotFound();
    }

    public function test_custom_domain_resolves_only_published_portfolio_and_resume(): void
    {
        $this->actingAs($this->owner);
        $data = $this->payload('domain-site');
        $data['domain'] = 'portfolio.example.test';
        $this->post(route('admin.portfolios.store'), $data)->assertSessionHasNoErrors();
        $portfolio = Portfolio::where('slug', 'domain-site')->firstOrFail();
        $this->post(route('admin.portfolios.resume.generate', $portfolio))->assertSessionHasNoErrors();
        $this->post(route('admin.portfolios.publish', $portfolio))->assertSessionHasNoErrors();

        $this->get('http://portfolio.example.test/')->assertOk()
            ->assertSee('Backend Engineer')
            ->assertSee('https://portfolio.example.test', false);
        $this->get('http://portfolio.example.test/resume.pdf')->assertOk();
        $this->get('http://portfolio.example.test/skills')->assertNotFound();
    }

    public function test_open_graph_image_upload_is_public_duplicate_safe_and_renders_seo_metadata(): void
    {
        $this->actingAs($this->owner);
        $data = $this->payload('seo-portfolio');
        $data['og_image_upload'] = UploadedFile::fake()->image('social-card.png', 1200, 630);

        $this->post(route('admin.portfolios.store'), $data)->assertSessionHasNoErrors();
        $portfolio = Portfolio::where('slug', 'seo-portfolio')->firstOrFail();
        $this->assertNotNull($portfolio->og_image);
        Storage::disk('public')->assertExists($portfolio->og_image);

        $this->post(route('admin.portfolios.publish', $portfolio))->assertSessionHasErrors('portfolio');
        $this->post(route('admin.portfolios.resume.generate', $portfolio))->assertSessionHasNoErrors();
        $this->post(route('admin.portfolios.publish', $portfolio))->assertSessionHasNoErrors();

        $ogUrl = url('/storage/'.$portfolio->fresh()->og_image);
        $this->get('/seo-portfolio')->assertOk()
            ->assertSee('<meta property="og:image"', false)
            ->assertSee(e($ogUrl), false)
            ->assertSee('A unique portfolio description.', false);

        $this->post(route('admin.portfolios.duplicate', $portfolio), [
            'name' => 'SEO portfolio copy',
            'slug' => 'seo-copy',
        ])->assertSessionHasNoErrors();
        $copy = Portfolio::where('slug', 'seo-copy')->firstOrFail();
        $this->assertNotSame($portfolio->og_image, $copy->og_image);
        Storage::disk('public')->assertExists($copy->og_image);
    }

    public function test_modern_and_executive_templates_render_separate_visual_directions(): void
    {
        $this->actingAs($this->owner);
        foreach ([
            'modern-developer' => ['slug' => 'modern', 'class' => 'template-modern-developer', 'mode' => 'dark'],
            'executive-professional' => ['slug' => 'executive', 'class' => 'template-executive-professional', 'mode' => 'light'],
        ] as $templateSlug => $expected) {
            $data = $this->payload($expected['slug']);
            $data['template_id'] = PortfolioTemplate::where('slug', $templateSlug)->value('id');
            $data['theme_configuration']['mode'] = $expected['mode'];
            $this->post(route('admin.portfolios.store'), $data)->assertSessionHasNoErrors();
            $portfolio = Portfolio::where('slug', $expected['slug'])->firstOrFail();
            $this->post(route('admin.portfolios.resume.generate', $portfolio))->assertSessionHasNoErrors();
            $this->post(route('admin.portfolios.publish', $portfolio))->assertSessionHasNoErrors();
            $this->get('/'.$expected['slug'])->assertOk()
                ->assertSee($expected['class'], false)
                ->assertSee('mode-'.$expected['mode'], false);
        }
    }

    private function payload(string $slug): array
    {
        $template = PortfolioTemplate::where('slug', 'minimal-professional')->firstOrFail();

        return [
            'name' => ucfirst($slug).' Portfolio',
            'slug' => $slug,
            'template_id' => $template->id,
            'seo_title' => ucfirst($slug).' · Professional',
            'seo_description' => 'A unique portfolio description.',
            'profile' => [
                'full_name' => 'Ignored alternate name',
                'professional_title' => 'Backend Engineer',
                'professional_summary' => 'Summary unique to backend',
                'location' => 'Toronto',
                'email' => 'different@example.test',
                'phone' => '555-0100',
                'website' => 'https://example.test/'.$slug,
                'linkedin_url' => 'https://linkedin.com/in/other',
                'github_url' => 'https://github.com/other',
            ],
            'theme_configuration' => [
                'primary_color' => '#123456',
                'secondary_color' => '#654321',
                'font' => 'sans',
                'mode' => 'light',
                'header_layout' => 'left',
                'show_photo' => '1',
                'show_social' => '1',
                'cta_text' => 'Get resume',
                'section_order' => ['summary', 'experience', 'skills', 'projects', 'education', 'certifications', 'highlights'],
                'hidden_sections' => [],
            ],
            'experiences_json' => json_encode([[
                'company_name' => 'Example Company',
                'position' => 'Engineer',
                'start_date' => '2024-01-01',
                'is_current' => true,
                'responsibilities' => "Built reliable systems\nImproved performance",
                'achievements' => 'Delivered a measured result',
                'display_order' => 0,
            ]]),
            'skills_json' => json_encode([['skill_name' => 'PHP', 'category' => 'Backend', 'display_order' => 0]]),
            'projects_json' => json_encode([['title' => 'Example project', 'technologies' => 'PHP, Laravel', 'is_featured' => true, 'display_order' => 0]]),
            'educations_json' => json_encode([['institution' => 'Example University', 'degree' => 'BSc', 'field_of_study' => 'Computer Science']]),
            'certifications_json' => json_encode([['certification_name' => 'Example Certificate', 'issuing_organization' => 'Example Org']]),
        ];
    }
}
