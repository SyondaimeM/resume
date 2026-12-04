<?php

namespace App\Services;

use App\Models\Portfolio;
use App\Models\PortfolioTemplate;

class PortfolioTemplateService
{
    public function sync(): void
    {
        foreach (config('portfolio_templates.templates', []) as $slug => $template) {
            PortfolioTemplate::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $template['name'],
                    'description' => $template['description'],
                    'configuration' => $template['configuration'],
                    'is_active' => true,
                ]
            );
        }
    }

    public function registry(): array
    {
        return config('portfolio_templates.templates', []);
    }

    public function theme(Portfolio $portfolio): array
    {
        $slug = $portfolio->template?->slug;
        $defaults = $this->registry()[$slug]['configuration']
            ?? $this->registry()[config('portfolio_templates.default')]['configuration']
            ?? [];
        $theme = array_merge($defaults, $portfolio->theme_configuration ?? []);
        $fonts = config('portfolio_templates.fonts', []);
        $sections = config('portfolio_templates.sections', []);

        foreach (['primary_color', 'secondary_color'] as $color) {
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($theme[$color] ?? ''))) {
                $theme[$color] = $defaults[$color] ?? '#1f2937';
            }
        }
        if (!isset($fonts[$theme['font'] ?? ''])) {
            $theme['font'] = 'sans';
        }
        if (!in_array($theme['mode'] ?? null, ['light', 'dark'], true)) {
            $theme['mode'] = 'light';
        }
        if (!in_array($theme['header_layout'] ?? null, config('portfolio_templates.header_layouts', []), true)) {
            $theme['header_layout'] = 'left';
        }
        $theme['font_stack'] = $fonts[$theme['font']]['stack'];
        $theme['section_order'] = array_values(array_intersect($theme['section_order'] ?? [], $sections));
        $theme['hidden_sections'] = array_values(array_intersect($theme['hidden_sections'] ?? [], $sections));
        $theme['show_photo'] = (bool) ($theme['show_photo'] ?? true);
        $theme['show_social'] = (bool) ($theme['show_social'] ?? true);
        $theme['cta_text'] = is_string($theme['cta_text'] ?? null) ? $theme['cta_text'] : 'Download resume';

        return $theme;
    }
}
