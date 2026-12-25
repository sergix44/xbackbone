<?php

namespace XBB\Support;

use Illuminate\Support\Str;
use Laravel\Pennant\Feature;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;

class Markdown
{
    public const MIME = 'text/markdown';

    /**
     * @var list<string>
     */
    private const EXTENSIONS = ['md', 'markdown', 'mdown', 'mkd'];

    /**
     * The MIME type to store for some content. Markdown has no signature to detect,
     * so it arrives as plain text (or as HTML, when it starts with a tag) and only
     * the extension tells. The preview picks its renderer from the stored type.
     *
     * @return ($mime is null ? null : string)
     */
    public static function refineMime(?string $mime, ?string $extension): ?string
    {
        return $mime !== null
            && str_starts_with($mime, 'text/')
            && in_array(strtolower((string) $extension), self::EXTENSIONS, true) ? self::MIME : $mime;
    }

    /**
     * Whether to render some content of this type, or only show its source. The page
     * is public and rendered on every visit, and a megabyte takes the parser several
     * seconds, so an admin sets the limit.
     */
    public static function shouldRender(?string $mime, string $content): bool
    {
        return $mime === self::MIME
            && strlen($content) <= (int) Feature::value('markdown-render-limit') * 1024;
    }

    /**
     * Render untrusted GitHub-flavored Markdown to HTML that is safe to show on
     * the instance's own origin: raw HTML is escaped, and links and images with a
     * scripting scheme lose their target.
     */
    public static function render(string $markdown): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: null;
        $extensions = [new ExternalLinkExtension];

        if (! Feature::value('markdown-remote-images')) {
            $extensions[] = new LinkRemoteImages($host);
        }

        // An uploaded file may hold bytes that are not valid UTF-8, which the parser refuses.
        return Str::markdown(mb_scrub($markdown, 'UTF-8'), [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 100,
            'max_delimiters_per_line' => 1000,
            'external_link' => [
                'internal_hosts' => $host ?? [],
                'open_in_new_window' => true,
                'nofollow' => 'external',
                'noopener' => 'external',
                'noreferrer' => 'external',
            ],
        ], $extensions);
    }
}
