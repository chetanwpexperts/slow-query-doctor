<?php

namespace App\Services\SqlDoctor;

use Illuminate\Support\Str;

final class ReportMarkdown
{
    public static function render(string $markdown): string
    {
        // CommonMark strips user HTML first. Keep only generated formatting,
        // excluding links and images even when their URLs would be safe.
        $html = Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 16,
            'max_delimiters_per_line' => 200,
        ]);

        return strip_tags($html, '<p><br><strong><em><ul><ol><li><blockquote><h1><h2><h3><h4><h5><h6><pre><code><hr>');
    }
}
