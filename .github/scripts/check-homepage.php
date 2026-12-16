<?php
declare(strict_types=1);

// Run from the repository root with PHP 8.4+ and the DOM extension.
function check(bool $ok, string $message): void
{
    if (!$ok) {
        fwrite(STDERR, "Error: $message\n");
        exit(1);
    }
}

libxml_use_internal_errors(true);
$page = Dom\HTMLDocument::createFromFile('index.html');
$parseError = libxml_get_last_error();
if ($parseError) {
    fwrite(STDERR, "Error: HTML parse error near line $parseError->line in index.html.\n");
    exit(1);
}

$home = 'https://satoppy.com/';
foreach (['title', 'h1'] as $tag) {
    $nodes = $page->querySelectorAll($tag);
    check(count($nodes) === 1 && trim($nodes->item(0)->textContent) === 'satoppy.com', "Check the <$tag>.");
}
$canonical = $page->querySelectorAll('head link[rel="canonical"]');
check(count($canonical) === 1 && $canonical->item(0)->getAttribute('href') === $home, 'Check the canonical URL.');

$links = $page->querySelectorAll('a');
check(count($links) === 1, 'Expected a single Contact link.');
$contact = $links->item(0);
check(trim($contact->textContent) === 'Contact', 'Check the Contact label.');
check($contact->getAttribute('href') === 'https://forms.gle/YLcRt2L2iTVkXTGo7', 'Check the contact form URL.');

$icons = $page->querySelectorAll('head link[rel="icon"]');
check(count($icons) > 0, 'Missing favicon.');
foreach ($icons as $icon) {
    $href = $icon->getAttribute('href') ?? '';
    $prefix = 'data:image/png;base64,';
    check(str_starts_with($href, $prefix), 'Expected an embedded PNG favicon.');
    $png = base64_decode(substr($href, strlen($prefix)), true);
    $size = $png === false ? false : @getimagesizefromstring($png);
    check($size && $size[2] === IMAGETYPE_PNG && $icon->getAttribute('sizes') === "$size[0]x$size[1]",
        'Invalid favicon data or incorrect size.');
}

printf("Homepage checks passed. Contact link and %d icons.\n", count($icons));
