<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Pennant\Feature;
use XBB\Actions\Resource\StoreResource;
use XBB\Models\Properties\ResourceType;
use XBB\Models\Resource;
use XBB\Models\User;
use XBB\Support\Markdown;

beforeEach(function () {
    Storage::fake();
    Queue::fake(); // isolate preview generation
});

test('a Markdown paste is rendered, with its source still at hand', function () {
    $paste = app(StoreResource::class)(User::factory()->create(), data: "# Hello\n\nSome *text*.\n", name: 'notes.md', mime: 'text/plain');

    $this->get($paste->preview_ext_url)->assertOk()
        ->assertSee('<h1>Hello</h1>', false)
        ->assertSee('<em>text</em>', false)
        ->assertSee('Some *text*.');
});

test('an uploaded Markdown file is rendered', function () {
    $file = app(StoreResource::class)(User::factory()->create(), UploadedFile::fake()->createWithContent('README.MD', "## Uploaded\n"));

    $this->get($file->preview_ext_url)->assertOk()->assertSee('<h2>Uploaded</h2>', false);
});

test('Markdown is stored and served as text/markdown', function () {
    $user = User::factory()->create();
    $paste = app(StoreResource::class)($user, data: "# Paste\n", name: 'notes.md', mime: 'text/plain');
    $file = app(StoreResource::class)($user, UploadedFile::fake()->createWithContent('notes.markdown', "# File\n"));

    foreach ([$paste, $file] as $resource) {
        expect($resource->mime)->toBe('text/markdown')
            ->and($resource->type)->toBe(ResourceType::TEXT);

        $this->get($resource->raw_url)->assertOk()->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');
        $this->get($resource->download_url)->assertOk()->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');
    }
});

test('only text becomes Markdown because of its extension', function (?string $mime, ?string $extension, ?string $expected) {
    expect(Markdown::refineMime($mime, $extension))->toBe($expected);
})->with([
    ['text/plain', 'md', 'text/markdown'],
    ['text/html', 'MD', 'text/markdown'],
    ['text/plain', 'txt', 'text/plain'],
    ['text/plain', null, 'text/plain'],
    ['image/png', 'md', 'image/png'],
    [null, 'md', null],
]);

test('the migration corrects Markdown that was stored as plain text', function () {
    $markdown = Resource::factory()->text()->create(['mime' => 'text/plain', 'extension' => 'md']);
    $text = Resource::factory()->text()->create(['mime' => 'text/plain', 'extension' => 'txt']);
    $image = Resource::factory()->image()->create(['extension' => 'md']);

    (require database_path('migrations/2026_12_25_070000_set_markdown_mime_on_resources_table.php'))->up();

    expect($markdown->fresh()->mime)->toBe('text/markdown')
        ->and($text->fresh()->mime)->toBe('text/plain')
        ->and($image->fresh()->mime)->toBe('image/png');
});

test('other text is not rendered', function () {
    $paste = app(StoreResource::class)(User::factory()->create(), data: "# a comment\n", name: 'script.py', mime: 'text/plain');

    $this->get($paste->preview_ext_url)->assertOk()
        ->assertSee('# a comment')
        ->assertDontSee('<h1>', false)
        ->assertDontSee('markdownHighlighter', false);
});

test('Markdown over the limit only shows its source', function () {
    $render = fn (int $bytes) => Markdown::shouldRender('text/markdown', str_repeat('x', $bytes));

    expect($render(128 * 1024))->toBeTrue()
        ->and($render(128 * 1024 + 1))->toBeFalse();

    Feature::activate('markdown-render-limit', 1);

    expect($render(1024))->toBeTrue()
        ->and($render(1025))->toBeFalse();

    $content = "# Large\n".str_repeat("text\n", 300);
    $paste = app(StoreResource::class)(User::factory()->create(), data: $content, name: 'large.md', mime: 'text/plain');

    $this->get($paste->preview_ext_url)->assertOk()
        ->assertSee('# Large')
        ->assertDontSee('<h1>Large</h1>', false);
});

test('a limit of zero turns rendering off', function () {
    Feature::activate('markdown-render-limit', 0);

    expect(Markdown::shouldRender('text/markdown', '# Small'))->toBeFalse();
});

test('a protected Markdown paste is not rendered before it is unlocked', function () {
    $paste = app(StoreResource::class)(User::factory()->create(), data: "# Protected\n", name: 'notes.md', mime: 'text/plain');
    $paste->update(['password' => 'secret']);

    $this->get($paste->preview_ext_url)->assertOk()->assertDontSee('<h1>Protected</h1>', false);
});

test('Markdown cannot inject markup or scripts', function (string $markdown) {
    $html = Markdown::render($markdown);

    $document = new DOMDocument;
    $document->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NOERROR);

    foreach ($document->getElementsByTagName('*') as $element) {
        expect($element->nodeName)->toBeIn(['html', 'body', 'p', 'a', 'img', 'em', 'pre', 'code']);

        foreach ($element->attributes as $attribute) {
            expect($attribute->name)->toBeIn(['href', 'src', 'alt', 'title', 'class', 'rel', 'target'])
                ->and(strtolower($attribute->value))->not->toContain('javascript:')
                ->and(strtolower($attribute->value))->not->toStartWith('data:');
        }
    }
})->with([
    'script element' => '<script>alert(1)</script>',
    'inline handler' => 'a <img src=x onerror=alert(1)> b',
    'Alpine directive' => '<div x-data x-init="alert(1)">x</div>',
    'script link' => '[x](javascript:alert(1))',
    'obfuscated script link' => '[x](JaVaScRiPt&colon;alert(1))',
    'script autolink' => '<javascript:alert(1)>',
    'script image' => '![x](javascript:alert(1))',
    'data link' => '[x](data:text/html;base64,PHNjcmlwdD4=)',
    'quote in a title' => '[x](https://example.org "\" onmouseover=\"alert(1)")',
    'quote in a language' => "```\"onmouseover=\"alert(1)\nx\n```",
]);

test('links to other sites open separately and do not vouch for them', function () {
    config(['app.url' => 'https://files.example.org']);

    expect(Markdown::render('[x](https://example.com)'))
        ->toContain('rel="nofollow noopener noreferrer"')->toContain('target="_blank"')
        ->and(Markdown::render('[x](https://files.example.org/abcd)'))->not->toContain('rel=');
});

test('remote images load by default', function () {
    expect(Markdown::render('![cat](https://example.com/cat.png)'))
        ->toContain('<img src="https://example.com/cat.png" alt="cat"');
});

test('remote images become links when an admin turns them off', function (string $markdown, string $expected) {
    config(['app.url' => 'https://files.example.org']);
    Feature::deactivate('markdown-remote-images');

    expect(Markdown::render($markdown))->toContain($expected)->not->toContain('<img');
})->with([
    'image' => ['![cat](https://example.com/cat.png)', '<a rel="nofollow noopener noreferrer" target="_blank" href="https://example.com/cat.png">cat</a>'],
    'reference' => ["![cat][1]\n\n[1]: https://example.com/cat.png", 'href="https://example.com/cat.png">cat</a>'],
    'no description' => ['![](https://example.com/cat.png)', 'href="https://example.com/cat.png">https://example.com/cat.png</a>'],
    'no scheme' => ['![cat](//example.com/cat.png)', 'href="//example.com/cat.png">cat</a>'],
    'missing slashes' => ['![cat](http:example.com/cat.png)', '>cat</a>'],
    'our host as the user name' => ['![cat](https://files.example.org@example.com/cat.png)', '>cat</a>'],
    'linked badge' => ['[![build](https://example.com/badge.svg)](https://example.org)', 'href="https://example.org">build</a>'],
    'script' => ['![x](javascript:alert(1))', '<a>x</a>'],
]);

test('images on this site always load', function (string $url) {
    config(['app.url' => 'https://files.example.org']);
    Feature::deactivate('markdown-remote-images');

    expect(Markdown::render("![cat]({$url})"))->toContain('<img src="'.$url.'"');
})->with(['https://files.example.org/raw/abcd.png', '/raw/abcd.png', 'abcd.png']);

test('bytes that are not UTF-8 do not break the page', function () {
    expect(Markdown::render("# caf\xE9\n"))->toContain('<h1>caf');
});
