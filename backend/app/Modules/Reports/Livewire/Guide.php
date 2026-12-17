<?php

namespace App\Modules\Reports\Livewire;

use Illuminate\Support\Str;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Normalizer\SlugNormalizer;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Bələdçi: the staff guide to the admin panel, rendered from resources/docs/admin-guide.md.
 * Open to every signed-in user, like the dashboard; the contents list is built from the "## " headings.
 */
#[Title('Bələdçi')]
class Guide extends Component
{
    public const FILE = 'docs/admin-guide.md';

    public function render()
    {
        $markdown = (string) file_get_contents(resource_path(self::FILE));

        // The file's own "# " title is the page title in the header, so it is not repeated in the body.
        $markdown = preg_replace('/\A#\s[^\n]*\n+/', '', $markdown);

        return view('reports::guide', [
            'contents' => self::contents($markdown),
            'html' => Str::markdown($markdown, [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
                'heading_permalink' => [
                    'id_prefix' => '',
                    'fragment_prefix' => '',
                    'apply_id_to_heading' => true,
                    'heading_class' => 'scroll-mt-20',
                    'symbol' => '',
                    'min_heading_level' => 2,
                    'max_heading_level' => 2,
                ],
            ], [new HeadingPermalinkExtension]),
        ]);
    }

    /** @return list<array{id: string, title: string}> one entry per "## " heading, with the id CommonMark gives it */
    public static function contents(string $markdown): array
    {
        preg_match_all('/^##\s+(.+?)\s*$/m', preg_replace('/^```.*?^```/ms', '', $markdown), $matches);
        $slugs = new SlugNormalizer;

        return array_map(fn (string $title) => ['id' => $slugs->normalize($title), 'title' => $title], $matches[1]);
    }
}
