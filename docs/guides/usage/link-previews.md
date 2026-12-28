# Link previews

[Back to the usage guide](../USAGE_GUIDE.md)

When someone sends a link, the app reads the page and shows its title, description, and image. This page is about WhatsApp, X, LinkedIn,
and Telegram. For Facebook, see [Share a link](facebook.md#share-a-link).

## Write the tags once

The apps read the same Open Graph tags, and X also has its own. `FluentSeoBuilder` writes both from one set of values:

```php
use Maatify\Seo\Page\Builder\FluentSeoBuilder;

// One image for every app: 1200 x 630 pixels, and smaller than 600 KB for WhatsApp.
echo (new FluentSeoBuilder())
    ->title('Blue Shirt')
    ->description('A cotton shirt in four sizes.')
    ->canonical('https://example.com/shirts/blue')
    ->siteName('Example Store')
    ->openGraphImage('https://example.com/shirts/blue.jpg', width: 1200, height: 630)
    ->openGraphImageAlt('A folded blue shirt')
    ->render() . "\n";
```

[`link-previews.php`](../../../examples/link-previews.php) runs this code and prints:

```html
<title>Blue Shirt</title>
<meta name="description" content="A cotton shirt in four sizes.">
<link rel="canonical" href="https://example.com/shirts/blue">
<meta name="robots" content="index,follow">
<meta property="og:title" content="Blue Shirt">
<meta property="og:description" content="A cotton shirt in four sizes.">
<meta property="og:type" content="website">
<meta property="og:url" content="https://example.com/shirts/blue">
<meta property="og:site_name" content="Example Store">
<meta property="og:image" content="https://example.com/shirts/blue.jpg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="A folded blue shirt">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Blue Shirt">
<meta name="twitter:description" content="A cotton shirt in four sizes.">
<meta name="twitter:image" content="https://example.com/shirts/blue.jpg">
<meta name="twitter:image:alt" content="A folded blue shirt">
```

The [page presets](page-presets.md#page-presets) write the same tags. Always pass an image, because the package does not choose one.

## Choose the image

An image of 1200 x 630 pixels, smaller than 600 KB, as JPG or PNG, fits the limits below. The package does not open the image, so check them
yourself.

| App | Image |
|---|---|
| [WhatsApp](https://developers.facebook.com/documentation/business-messaging/whatsapp/link-previews) | Smaller than 600 KB, at least 300 pixels wide, and at most four times as wide as it is high |
| [LinkedIn](https://www.linkedin.com/help/linkedin/answer/a521928) | At least 1200 x 627 pixels, and at most 5 MB. It recommends the shape 1.91:1. An image of 400 pixels or less in width is only a small picture |
| [X](https://developer.x.com/en/docs/x-for-websites/cards/overview/markup) | JPG, PNG, WebP, or GIF, smaller than 5 MB. No SVG |
| Telegram | We found no official limits |

An image of 2 MB can work on Facebook and LinkedIn, and not in WhatsApp.

## WhatsApp

- The title, description, and URL must not be empty.
- The `<head>` with the tags must be in the first 300 KB of the HTML. Write the tags before large styles and scripts.
- Use a URL without session or tracking values. The builder writes your canonical URL.
- It shows at most two lines of the title. About 80 characters are enough for the description.

## LinkedIn

LinkedIn needs the title, description, image, and URL tags. It can keep an old image. Open the page in the
[Post Inspector](https://www.linkedin.com/post-inspector/) to [refresh it](https://www.linkedin.com/help/linkedin/answer/a6233775). Posts that
already exist keep the old preview.

## X

- `twitter:card` is `summary_large_image` when the page has an image. For a small square image, call `->twitterCard('summary')`.
- The crawler is `Twitterbot`. If robots.txt blocks it from the page, X shows no card, and if it blocks the image, no image.
- To show another title or image only on X, use `twitterTitle()` and `twitterImage()`.

## Telegram

We found no official list of the tags or the image limits of Telegram, so test your page. When a preview is old or missing, send the link to
[@WebpageBot](https://t.me/WebpageBot), which [makes a new one](https://bugs.telegram.org/c/57).

## Check the result

Test the public URL of the page, because an app cannot open a page on your computer or behind a login:

| App | How |
|---|---|
| WhatsApp | Write the link in a message and wait up to ten seconds. You do not need to send it |
| LinkedIn | Post Inspector |
| X | Write the link in a new post, without posting it |
| Telegram | Send the link to yourself in Saved Messages |

This page follows the documentation of WhatsApp and LinkedIn on December 28, 2026. The pages of X did not open for our check, so its rules come
from what a search engine shows of them. Nothing here was tested in the four apps.
