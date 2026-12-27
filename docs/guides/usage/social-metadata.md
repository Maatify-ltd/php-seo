# Social Metadata

[Back to the usage guide](../USAGE_GUIDE.md)

Use `OpenGraphBuilder`, `TwitterCardBuilder`, or `SocialPreviewBuilder` when the
Host wants social fields without composing them into the complete HTML head.
Inputs are page title, description, URL, image, and optional site/type/card
values. The builders return plain DTO-shaped values or rendered tag strings;
they do not submit metadata to a social platform or prove platform-specific
card acceptance.

The following inputs from [`social-builders.php`](../../../examples/social-builders.php)
produce the selected Open Graph and Twitter-compatible tags shown below. The
console section labels and the fixture's separate `SocialPreviewBuilder`
output are omitted here:

```php
use Maatify\Seo\Social\Builder\OpenGraphBuilder;
use Maatify\Seo\Social\Builder\TwitterCardBuilder;

$og = new OpenGraphBuilder();
$og->setTitle('Independent OpenGraph Title')
   ->setDescription('Independent description.')
   ->setType('article')
   ->setUrl('https://example.com/article')
   ->setImage('https://example.com/og-image.jpg')
   ->setSiteName('My Awesome Blog');

$tc = new TwitterCardBuilder();
$tc->setCard('summary_large_image')
   ->setTitle('Independent Twitter Title')
   ->setDescription('Twitter specific description.')
   ->setImage('https://example.com/twitter-image.jpg')
   ->setSite('@my_twitter_handle');

echo $og->toHtml();
echo $tc->toHtml();
```

**Open Graph output:**

```html
<meta property="og:title" content="Independent OpenGraph Title">
<meta property="og:description" content="Independent description.">
<meta property="og:type" content="article">
<meta property="og:url" content="https://example.com/article">
<meta property="og:site_name" content="My Awesome Blog">
<meta property="og:image" content="https://example.com/og-image.jpg">
```

**Twitter Card output:**

```html
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@my_twitter_handle">
<meta name="twitter:title" content="Independent Twitter Title">
<meta name="twitter:description" content="Twitter specific description.">
<meta name="twitter:image" content="https://example.com/twitter-image.jpg">
```

For the `article` type, `OpenGraphBuilder` also has `setArticlePublishedTime()`,
`setArticleModifiedTime()`, `setArticleExpirationTime()`, `setArticleAuthors()`,
`setArticleSection()`, and `setArticleTags()`. Dates use ISO 8601. Authors are
the URLs of their profile pages, not their names. The article page presets fill
the published time, modified time, and section from the article data.

`setAlternateLocales()` writes one `og:locale:alternate` tag for each other locale
of the page, such as `fr_FR`.

`addVideo()` and `addAudio()` accept several files. Pass a `SocialVideo` or
`SocialAudio` instead of a URL to add the secure URL and the type, and
for a video also the size and the alt text:

```php
use Maatify\Seo\Social\ValueObject\SocialVideo;

$og->addVideo(new SocialVideo('https://example.com/a.mp4', type: 'video/mp4', width: 1280, height: 720, alt: 'A tailor cuts a blue shirt'));
```

These are generated compatibility tags. In particular, the package does not
claim verified Twitter/X provider conformance.
