<?php

namespace App\Support\Pdf;

/**
 * Minimal A4 PDF writer using the built-in Helvetica fonts. It supports wrapped
 * text, automatic page breaks and clickable links, which is all a resume needs.
 */
class SimplePdf
{
    public const WIDTH = 595.28;
    public const HEIGHT = 841.89;

    private const REGULAR = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
        556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
    ];

    private const BOLD = [
        278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611,
        975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556,
        333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611,
        611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584,
    ];

    private array $pages = [];
    private array $links = [];
    private string $content = '';
    private float $y;
    private float $margin;

    public function __construct(private string $title = '', private string $author = '', float $margin = 50)
    {
        $this->margin = $margin;
        $this->newPage();
    }

    public function contentWidth(): float
    {
        return self::WIDTH - 2 * $this->margin;
    }

    public function pageCount(): int
    {
        return count($this->pages) + 1;
    }

    public function remaining(): float
    {
        return $this->y - $this->margin;
    }

    public function space(float $points): void
    {
        $this->y -= $points;
    }

    public function ensureSpace(float $points): void
    {
        if ($this->remaining() < $points) {
            $this->newPage();
        }
    }

    public function rule(float $gray = 0.75, float $gap = 4): void
    {
        $this->y -= $gap;
        $this->content .= sprintf("%.2f g\n0.6 w %.2f G %.2f %.2f m %.2f %.2f l S\n", $gray, $gray, $this->margin, $this->y, self::WIDTH - $this->margin, $this->y);
        $this->y -= $gap;
    }

    /** Writes wrapped text and returns nothing; leading is size * 1.35. */
    public function paragraph(string $text, float $size = 10, bool $bold = false, array $color = [0.1, 0.1, 0.1], float $indent = 0, ?string $uri = null, string $align = 'left'): void
    {
        $lines = $this->wrap($text, $size, $bold, $this->contentWidth() - $indent);
        $leading = $size * 1.35;
        foreach ($lines as $line) {
            $this->ensureSpace($leading);
            $this->y -= $leading;
            $x = $this->margin + $indent;
            $width = $this->textWidth($line, $size, $bold);
            if ($align === 'center') {
                $x = $this->margin + ($this->contentWidth() - $width) / 2;
            } elseif ($align === 'right') {
                $x = self::WIDTH - $this->margin - $width;
            }
            $this->draw($line, $x, $this->y, $size, $bold, $color);
            if ($uri) {
                $this->addLink($x, $this->y - $size * 0.2, $width, $size * 1.1, $uri);
            }
        }
    }

    /** A single line of runs [[text, uri|null, bold]], wrapped between runs. */
    public function runs(array $runs, float $size = 10, array $color = [0.25, 0.25, 0.25], string $separator = '  |  ', string $align = 'left'): void
    {
        $leading = $size * 1.5;
        $rows = [[]];
        $widths = [0];
        $sepWidth = $this->textWidth($separator, $size, false);
        foreach ($runs as $run) {
            $w = $this->textWidth($run[0], $size, $run[2] ?? false);
            $row = count($rows) - 1;
            $needed = $widths[$row] + ($rows[$row] ? $sepWidth : 0) + $w;
            if ($rows[$row] && $needed > $this->contentWidth()) {
                $rows[] = [];
                $widths[] = 0;
                $row++;
                $needed = $w;
            }
            $rows[$row][] = $run;
            $widths[$row] = $needed;
        }
        foreach ($rows as $i => $row) {
            $this->ensureSpace($leading);
            $this->y -= $leading;
            $x = $align === 'center' ? $this->margin + ($this->contentWidth() - $widths[$i]) / 2 : $this->margin;
            foreach ($row as $n => $run) {
                if ($n > 0) {
                    $this->draw($separator, $x, $this->y, $size, false, $color);
                    $x += $sepWidth;
                }
                $bold = $run[2] ?? false;
                $w = $this->textWidth($run[0], $size, $bold);
                $this->draw($run[0], $x, $this->y, $size, $bold, empty($run[1]) ? $color : [0.05, 0.25, 0.6]);
                if (!empty($run[1])) {
                    $this->addLink($x, $this->y - $size * 0.2, $w, $size * 1.1, $run[1]);
                }
                $x += $w;
            }
        }
    }

    public function bullet(string $text, float $size = 10, float $indent = 12): void
    {
        $lines = $this->wrap($text, $size, false, $this->contentWidth() - $indent - 8);
        $leading = $size * 1.35;
        foreach ($lines as $i => $line) {
            $this->ensureSpace($leading);
            $this->y -= $leading;
            if ($i === 0) {
                $this->draw("\x95", $this->margin + $indent - 8, $this->y, $size, false, [0.1, 0.1, 0.1], true);
            }
            $this->draw($line, $this->margin + $indent, $this->y, $size, false, [0.1, 0.1, 0.1]);
        }
    }

    public function output(): string
    {
        $pages = $this->pages;
        $pages[] = ['content' => $this->content, 'links' => $this->links];
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $next = 6;
        $kids = [];
        foreach ($pages as $page) {
            $pageId = $next++;
            $contentId = $next++;
            $annotIds = [];
            foreach ($page['links'] as [$x, $y, $w, $h, $uri]) {
                $annotId = $next++;
                $annotIds[] = $annotId.' 0 R';
                $objects[$annotId] = sprintf(
                    '<< /Type /Annot /Subtype /Link /Rect [%.2f %.2f %.2f %.2f] /Border [0 0 0] /A << /S /URI /URI (%s) >> >>',
                    $x, $y, $x + $w, $y + $h, $this->escape($this->encode($uri))
                );
            }
            $kids[] = $pageId.' 0 R';
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R%s >>',
                self::WIDTH, self::HEIGHT, $contentId, $annotIds ? ' /Annots ['.implode(' ', $annotIds).']' : ''
            );
            $objects[$contentId] = "<< /Length ".strlen($page['content'])." >>\nstream\n".$page['content']."endstream";
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';
        $objects[5] = '<< /Title ('.$this->escape($this->encode($this->title)).') /Author ('.$this->escape($this->encode($this->author)).') /Producer (Portfolio) >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$body."\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objects));
        $pdf .= "xref\n0 ".($max + 1)."\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        return $pdf."trailer\n<< /Size ".($max + 1)." /Root 1 0 R /Info 5 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }

    public function textWidth(string $text, float $size, bool $bold = false): float
    {
        $table = $bold ? self::BOLD : self::REGULAR;
        $total = 0;
        foreach (str_split($this->encode($text)) as $char) {
            $code = ord($char);
            $total += match (true) {
                $code >= 32 && $code <= 126 => $table[$code - 32],
                $code === 0x95 => 350,
                $code === 0x97, $code === 0x99 => 1000,
                $code === 0xA0 => 278,
                default => 556,
            };
        }

        return $total * $size / 1000;
    }

    private function wrap(string $text, float $size, bool $bold, float $width): array
    {
        $lines = [];
        foreach (preg_split('/\R/', $text) as $paragraph) {
            $current = '';
            foreach (preg_split('/\s+/', trim($paragraph), -1, PREG_SPLIT_NO_EMPTY) as $word) {
                // Break words that are wider than the whole line (long URLs).
                while ($this->textWidth($word, $size, $bold) > $width) {
                    $cut = mb_strlen($word);
                    while ($cut > 1 && $this->textWidth(mb_substr($word, 0, $cut), $size, $bold) > $width) {
                        $cut--;
                    }
                    if ($current !== '') {
                        $lines[] = $current;
                        $current = '';
                    }
                    $lines[] = mb_substr($word, 0, $cut);
                    $word = mb_substr($word, $cut);
                }
                $candidate = $current === '' ? $word : $current.' '.$word;
                if ($current !== '' && $this->textWidth($candidate, $size, $bold) > $width) {
                    $lines[] = $current;
                    $current = $word;
                } else {
                    $current = $candidate;
                }
            }
            if ($current !== '') {
                $lines[] = $current;
            }
        }

        return $lines;
    }

    private function newPage(): void
    {
        if ($this->content !== '') {
            $this->pages[] = ['content' => $this->content, 'links' => $this->links];
        }
        $this->content = '';
        $this->links = [];
        $this->y = self::HEIGHT - $this->margin;
    }

    private function draw(string $text, float $x, float $y, float $size, bool $bold, array $color, bool $raw = false): void
    {
        $this->content .= sprintf(
            "BT /%s %.2f Tf %.3f %.3f %.3f rg %.2f %.2f Td (%s) Tj ET\n",
            $bold ? 'F2' : 'F1', $size, $color[0], $color[1], $color[2], $x, $y,
            $this->escape($raw ? $text : $this->encode($text))
        );
    }

    private function addLink(float $x, float $y, float $w, float $h, string $uri): void
    {
        $this->links[] = [$x, $y, $w, $h, $uri];
    }

    private function encode(string $text): string
    {
        $text = preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/u', '', $text);

        return mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $text);
    }
}
