<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Page\Builder\FluentSeoBuilder;

/*
 * noIndex() keeps a page out of search results, and the last robots call wins.
 */

function noIndexAssertRobots(string $label, string $expected, FluentSeoBuilder $builder): void
{
    $html = $builder->render();
    if (substr_count($html, 'name="robots"') !== 1 || !str_contains($html, '<meta name="robots" content="' . $expected . '">')) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected robots: {$expected}\nActual:\n{$html}\n");
        exit(1);
    }
}

noIndexAssertRobots('default', 'index,follow', (new FluentSeoBuilder())->title('Cart'));
noIndexAssertRobots('noIndex', 'noindex', (new FluentSeoBuilder())->title('Cart')->noIndex());
noIndexAssertRobots('noIndex after robots', 'noindex', (new FluentSeoBuilder())->title('Cart')->robots('index, nofollow')->noIndex());
noIndexAssertRobots('robots after noIndex', 'noindex, nofollow', (new FluentSeoBuilder())->title('Cart')->noIndex()->robots('noindex, nofollow'));

echo "Fluent SEO builder noIndex tests passed\n";
