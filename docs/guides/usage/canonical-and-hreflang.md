# Canonical URLs and Hreflang

[Back to the usage guide](../USAGE_GUIDE.md)

`CanonicalUrlBuilder` assembles a URL from an optional base, path, and query parameters and can render a canonical link tag. `HreflangLinkBuilder` composes alternate links and `HreflangLinkRenderer` renders them as HTML. These are generation helpers; use separate validation profiles when checking a canonical candidate or a supplied hreflang cluster.

The canonical input below is the filtered-query case from
[`meta-robots-canonical.php`](../../../examples/meta-robots-canonical.php); the
hreflang inputs match [`hreflang-generation.php`](../../../examples/hreflang-generation.php).

```php
use Maatify\Seo\Hreflang\Builder\HreflangLinkBuilder;
use Maatify\Seo\Hreflang\Mapper\HreflangLinkRenderer;
use Maatify\Seo\Metadata\Builder\CanonicalUrlBuilder;

$canonical = (new CanonicalUrlBuilder('https://example.com'))
    ->setPath('/blog')
    ->setQueryParams(['page' => 3, 'sort' => 'recent', 'session_id' => '123456'])
    ->preserveQueryParams(['page'])
    ->toHtml();

$builder = new HreflangLinkBuilder();
$builder->add('en', 'https://example.com/en/page');
$builder->add('en-US', 'https://example.com/en-us/page');
$builder->add('en-GB', 'https://example.com/en-gb/page');
$builder->add('fr', 'https://example.com/fr/page');
$builder->xDefault('https://example.com/en/page');

$links = $builder->all();
$hreflangHtml = (new HreflangLinkRenderer())->render($links);
echo $canonical;
echo $hreflangHtml;
```

Page 3 of a list has its own content, so its canonical URL keeps `page`. A `sort` shows the same content in another order, so it is left out,
and so is the session. The canonical call returns this link:

```html
<link rel="canonical" href="https://example.com/blog?page=3">
```

The hreflang renderer returns these links for the exact inputs above:

```html
<link rel="alternate" hreflang="en" href="https://example.com/en/page">
<link rel="alternate" hreflang="en-US" href="https://example.com/en-us/page">
<link rel="alternate" hreflang="en-GB" href="https://example.com/en-gb/page">
<link rel="alternate" hreflang="fr" href="https://example.com/fr/page">
<link rel="alternate" hreflang="x-default" href="https://example.com/en/page">
```

`CanonicalUrlBuilder` joins the optional base and path, and emits a canonical
link tag with the query value HTML-escaped. A parameter that you set replaces one
with the same name in the path or the base URL, and `null` removes it. The name
`size` includes `size[]` and `size[0]`, but `filter[color]` does not include
`filter[brand]`.
`preserveQueryParams()` also filters the query of the path and the base URL.
To change one value at a time, use `setBaseUrl()` for the start of the URL and `addQueryParam()` for one parameter.
`removeQueryParam()` and `clearQueryParams()` forget parameters that you set. They leave those of the path and the base URL; to
remove one of those, add it with `null`.
`HreflangLinkBuilder` exposes normalized `HreflangLinkDTO` objects, and
`HreflangLinkRenderer` renders them. `GoogleCanonicalValidator` and
`GoogleHreflangClusterValidator` return their results separately from `SeoMetaValidator`. The
hreflang profile checks its defined lexical, URL, self-reference, reciprocity,
and alternate-set boundaries; it does not establish ISO registry membership.
Syntactically valid tags with a three-letter language, such as `fil`, or a numeric
region, such as `es-419`, or a variant, such as `ca-ES-valencia`, give `hreflang_tag_unsupported_by_google`, because
Google reads only a two-letter language with an optional script and a two-letter region. The reserved regions `EU`, `UN`, and `UK`
give `hreflang_region_ignored_by_google`; the United Kingdom is `GB`. The builder
still generates all of these tags. It writes `ar_EG` as `ar-EG`, and throws for other text, such as `arabic`.
Sitemaps accept the same codes. Google does not read the special forms `en-x-pirate`, `de-DE-u-co-phonebk`, and `i-klingon`, so they
throw too, and so do names of a server locale, such as `en_US.UTF-8`.
Generation alone does not assert that a cluster passes validation. To check that the versions of a page link to each other, give the
links that each page writes:

```php
use Maatify\Seo\Validation\DTO\HreflangValidationClusterDTO;
use Maatify\Seo\Validation\DTO\HreflangValidationLinkDTO;
use Maatify\Seo\Validation\DTO\HreflangValidationPageDTO;
use Maatify\Seo\Validation\Service\GoogleHreflangClusterValidator;

$english = new HreflangValidationLinkDTO('en', 'https://example.com/en/page');
$arabic = new HreflangValidationLinkDTO('ar', 'https://example.com/ar/page');

$result = (new GoogleHreflangClusterValidator())->validate(new HreflangValidationClusterDTO([
    new HreflangValidationPageDTO('https://example.com/en/page', [$english, $arabic]),
    new HreflangValidationPageDTO('https://example.com/ar/page', [$arabic]), // no link back to the English page
]));

foreach ($result->diagnostics as $diagnostic) {
    echo $diagnostic->code, ': ', $diagnostic->message, "\n";
}
```

A file without HTML, such as a PDF, needs these links in the HTTP `Link` header.
`toLinkHeader()` on both builders returns the value, and the Host sends it:

```php
use Maatify\Seo\Metadata\Builder\CanonicalUrlBuilder;

$value = (new CanonicalUrlBuilder('https://www.example.com/downloads/white-paper.pdf'))->toLinkHeader();
// <https://www.example.com/downloads/white-paper.pdf>; rel="canonical"
```

It percent-encodes non-ASCII characters, `<`, `>`, and `"` after the host. It
throws `SeoInvalidArgumentException` for an invalid URL, such as one that is not
absolute HTTP or HTTPS or has a space or control character, and for a host that is
not ASCII (Punycode).

URL generation is not semantic selection or validation: the Host chooses which
page URL is canonical. The separate profiles diagnose the supplied candidate
or cluster, and neither profile proves ISO registry membership or guarantees a
search engine will honor the declarations.
