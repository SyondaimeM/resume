<?php

use App\Services\PortfolioTemplateService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('portfolio_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('preview_image')->nullable();
            $table->json('configuration')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('portfolios', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // Null for the primary portfolio, which is served from "/".
            $table->string('slug', 60)->nullable()->unique();
            $table->string('domain')->nullable()->unique();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_primary')->default(false);
            $table->foreignId('template_id')->nullable()->constrained('portfolio_templates')->nullOnDelete();
            $table->json('theme_configuration')->nullable();
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->string('og_image')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'slug']);
            $table->index('is_primary');
        });

        Schema::create('portfolio_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('full_name');
            $table->string('professional_title')->nullable();
            $table->text('professional_summary')->nullable();
            $table->string('location')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('website')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('github_url')->nullable();
            $table->string('profile_photo')->nullable();
            $table->string('availability_status')->nullable();
            $table->timestamps();
        });

        Schema::create('portfolio_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->string('company_name');
            $table->string('position');
            $table->string('employment_type', 50)->nullable();
            $table->string('location')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->text('description')->nullable();
            $table->text('responsibilities')->nullable();
            $table->text('achievements')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->index(['portfolio_id', 'display_order']);
        });

        Schema::create('portfolio_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->string('institution');
            $table->string('degree');
            $table->string('field_of_study')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->index(['portfolio_id', 'display_order']);
        });

        Schema::create('portfolio_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->string('skill_name');
            $table->string('category')->nullable();
            $table->unsignedTinyInteger('proficiency')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->index(['portfolio_id', 'display_order']);
        });

        Schema::create('portfolio_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->text('technologies')->nullable();
            $table->string('project_url')->nullable();
            $table->string('github_url')->nullable();
            $table->string('thumbnail')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
            $table->unique(['portfolio_id', 'slug']);
            $table->index(['portfolio_id', 'display_order']);
        });

        Schema::create('portfolio_certifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->string('certification_name');
            $table->string('issuing_organization')->nullable();
            $table->date('issue_date')->nullable();
            $table->date('expiration_date')->nullable();
            $table->string('credential_url')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->index(['portfolio_id', 'display_order']);
        });

        Schema::create('portfolio_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->string('document_type', 20);
            $table->string('file_path');
            $table->string('original_filename');
            $table->timestamp('generated_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['portfolio_id', 'is_active']);
        });

        Schema::create('portfolio_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 40);
            $table->string('visitor_hash', 64);
            $table->string('referrer')->nullable();
            $table->string('source', 100)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['portfolio_id', 'event_type', 'created_at'], 'portfolio_analytics_lookup');
            $table->index('created_at');
        });

        app(PortfolioTemplateService::class)->sync();
    }

    public function down()
    {
        foreach ([
            'portfolio_analytics', 'portfolio_documents', 'portfolio_certifications', 'portfolio_projects',
            'portfolio_skills', 'portfolio_educations', 'portfolio_experiences', 'portfolio_profiles',
            'portfolios', 'portfolio_templates',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
