<?php

/*
| Template registry. Each key is a template slug and maps to the Blade view
| resources/views/portfolio/templates/{slug}.blade.php. Add an entry here and
| run `php artisan portfolio:sync-templates` to make a template selectable.
*/
return [
    'default' => 'minimal-professional',

    'fonts' => [
        'sans' => ['label' => 'Modern sans-serif', 'stack' => '"Segoe UI", system-ui, -apple-system, "Helvetica Neue", Arial, sans-serif'],
        'serif' => ['label' => 'Classic serif', 'stack' => 'Georgia, "Times New Roman", Times, serif'],
        'mono' => ['label' => 'Technical monospace', 'stack' => 'ui-monospace, SFMono-Regular, Menlo, Consolas, monospace'],
    ],

    'sections' => ['summary', 'highlights', 'experience', 'skills', 'projects', 'education', 'certifications'],

    'header_layouts' => ['left', 'center', 'split'],

    'templates' => [
        'minimal-professional' => [
            'name' => 'Minimal Professional',
            'description' => 'Clean typography on a neutral background with an experience-focused layout and minimal motion.',
            'configuration' => [
                'primary_color' => '#1f2937', 'secondary_color' => '#2563eb', 'font' => 'sans', 'mode' => 'light',
                'header_layout' => 'left', 'show_photo' => true, 'show_social' => true, 'cta_text' => 'Download resume',
                'section_order' => ['summary', 'experience', 'skills', 'projects', 'education', 'certifications', 'highlights'],
                'hidden_sections' => ['highlights'],
            ],
        ],
        'modern-developer' => [
            'name' => 'Modern Developer',
            'description' => 'Technical, project-focused portfolio with technology badges, GitHub and LinkedIn links and dark or light mode.',
            'configuration' => [
                'primary_color' => '#0ea5e9', 'secondary_color' => '#22c55e', 'font' => 'mono', 'mode' => 'dark',
                'header_layout' => 'split', 'show_photo' => true, 'show_social' => true, 'cta_text' => 'Get my resume',
                'section_order' => ['summary', 'projects', 'skills', 'experience', 'education', 'certifications', 'highlights'],
                'hidden_sections' => ['highlights'],
            ],
        ],
        'executive-professional' => [
            'name' => 'Executive Professional',
            'description' => 'Refined layout with a strong introduction, career highlights and a clear section hierarchy.',
            'configuration' => [
                'primary_color' => '#7c2d12', 'secondary_color' => '#b45309', 'font' => 'serif', 'mode' => 'light',
                'header_layout' => 'center', 'show_photo' => true, 'show_social' => true, 'cta_text' => 'Download resume',
                'section_order' => ['summary', 'highlights', 'experience', 'education', 'skills', 'certifications', 'projects'],
                'hidden_sections' => [],
            ],
        ],
    ],
];
