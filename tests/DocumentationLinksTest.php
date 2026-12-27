<?php

declare(strict_types=1);

/** Checks that every relative link of the consumer documentation leads to an existing file and heading. */
$root = dirname(__DIR__);

/**
 * @return list<string> the lines of the page without its code blocks
 */
function documentationLinksText(string $path): array
{
    $lines = [];
    $inCode = false;
    foreach (file($path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (str_starts_with(ltrim($line), '```')) {
            $inCode = !$inCode;
        } elseif (!$inCode) {
            $lines[] = $line;
        }
    }

    return $lines;
}

/**
 * @return array<string, true> the anchors that GitHub creates from the headings of the page
 */
function documentationLinksAnchors(string $path): array
{
    $anchors = [];
    foreach (documentationLinksText($path) as $line) {
        if (preg_match('/^#{1,6} +(.+?) *$/', $line, $match) !== 1) {
            continue;
        }

        $text = preg_replace('/[^\p{L}\p{N} _-]+/u', '', strtolower($match[1])) ?? '';
        $slug = str_replace(' ', '-', $text);
        $anchor = $slug;
        for ($i = 1; isset($anchors[$anchor]); $i++) {
            $anchor = "{$slug}-{$i}";
        }
        $anchors[$anchor] = true;
    }

    return $anchors;
}

$pages = [];
foreach (['*.md', 'llms.txt', 'docs/*.md', 'docs/guides/*.md', 'docs/guides/usage/*.md', 'docs/SEO/library/*.md', 'docs/roadmap/*.md', 'docs/proposals/*.md'] as $pattern) {
    array_push($pages, ...(glob("{$root}/{$pattern}") ?: []));
}

// A page of the package must not link to a file that Composer does not install.
$repositoryOnly = [];
foreach (file("{$root}/.gitattributes", FILE_IGNORE_NEW_LINES) ?: [] as $line) {
    if (preg_match('/^\/(\S+) export-ignore$/', $line, $match) === 1) {
        $repositoryOnly[] = $match[1];
    }
}
$isRepositoryOnly = static fn(string $path): bool => array_filter(
    $repositoryOnly,
    static fn(string $entry): bool => str_starts_with($path . '/', $entry . '/'),
) !== [];

$checked = 0;
$broken = [];
foreach ($pages as $page) {
    $name = substr($page, strlen($root) + 1);
    if ($name === 'AGENTS.md') {
        continue;
    }

    $isInstalled = !$isRepositoryOnly($name);
    preg_match_all('/\]\(([^)\s]+)\)/', implode("\n", documentationLinksText($page)), $links);
    foreach ($links[1] as $link) {
        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $link) === 1) {
            continue;
        }

        $checked++;
        [$file, $anchor] = explode('#', $link, 2) + [1 => ''];
        $target = $file === '' ? $page : dirname($page) . '/' . $file;
        if (!file_exists($target)) {
            $broken[] = "{$name}: {$link} (no such file)";
        } elseif ($anchor !== '' && !isset(documentationLinksAnchors($target)[$anchor])) {
            $broken[] = "{$name}: {$link} (no such heading)";
        } elseif ($isInstalled && $isRepositoryOnly(substr((string) realpath($target), strlen((string) realpath($root)) + 1))) {
            $broken[] = "{$name}: {$link} (not in the installed package)";
        }
    }
}

if ($checked === 0 || $repositoryOnly === [] || $broken !== []) {
    fwrite(STDERR, "Assertion failed: every documentation link works\n" . implode("\n", $broken) . "\n");
    exit(1);
}

fwrite(STDOUT, "Documentation links test passed.\n");
