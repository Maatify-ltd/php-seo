# Link previews

[Back to the usage guide](../USAGE_GUIDE.md)

When someone sends a link, the app reads the page and shows its title, description, and image. This page is about WhatsApp, X, LinkedIn,
and Telegram. For Facebook, see [Share a link](facebook.md#share-a-link).

## Write the tags once

WhatsApp and LinkedIn read Open Graph tags, and X also has its own tags. Telegram has no official list that we
found. In our check it showed the X tags and `og:site_name`, and a page with only
Open Graph tags had a small image. `FluentSeoBuilder` writes both kinds from one set of values:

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

The [page presets](page-presets.md#page-presets) write the same tags from their options. Always give the page an image. Only the product and
article presets can take it from your data: they use the first `image` when you do not pass `imageUrl`.

## Choose the image

An image of 1200 x 630 pixels, smaller than 600 KB, as JPG or PNG, fits the limits below. The package does not open the image, so check them
yourself. `SeoMetaValidator` reports only an SVG file, and an image whose size in the tags is smaller than 300 x 200 pixels.

| App | Image |
|---|---|
| [WhatsApp](https://developers.facebook.com/documentation/business-messaging/whatsapp/link-previews) | Smaller than 600 KB, at least 300 pixels wide, and at most four times as wide as it is high |
| [LinkedIn](https://www.linkedin.com/help/linkedin/answer/a521928) | At least 1200 x 627 pixels, and at most 5 MB. It recommends the shape 1.91:1. An image 400 pixels wide or less is shown only as a small picture |
| X | JPG, PNG, WebP, or GIF, smaller than 5 MB. No SVG. X no longer publishes this rule, see [the end of this page](#check-the-result) |
| Telegram | We found no official limits |

An image of 2 MB is within the limits of Facebook and LinkedIn, but too large for WhatsApp, which may then show a small preview or none.

## WhatsApp

- The title, description, and URL must not be empty. Call `description()` and `canonical()`, because without them the builder leaves out
  `og:description` and `og:url`.
- The image needs a full URL, such as `https://example.com/shirts/blue.jpg`, not `/shirts/blue.jpg`. The builder throws
  `SeoInvalidArgumentException` for such a path.
- The `<head>` with the tags must be in the first 300 KB of the HTML. Write the tags before large styles and scripts.
- Pass a canonical URL without session or tracking values. The builder writes it as you pass it.
- It shows at most two lines of the title. About 80 characters are enough for the description.

## LinkedIn

LinkedIn needs the title, description, image, and URL tags, so call `description()` and `canonical()` here too.
In our check, the Android app showed a small picture, the title, and the domain in a new post before posting, and no description, although
the image was 1200 pixels wide. We did not check a published post.

It can keep an old image. Open the page in the [Post Inspector](https://www.linkedin.com/post-inspector/) to
[refresh it](https://www.linkedin.com/help/linkedin/answer/a6233775). Posts that already exist keep the old preview.

## X

- By default, `twitter:card` is `summary_large_image` when the page has an image, and `summary` without one. For a small
  square image, call `->twitterCard('summary')`.
- The crawler is `Twitterbot`. If robots.txt blocks it from the page, X shows no card, and if it blocks the image, X may show no image.
- To show another title, description, or image on X, use `twitterTitle()`, `twitterDescription()`, and `twitterImage()`. Describe that image with
  `twitterImageAlt()`. In our check, Telegram also showed the title, description, and image for X, so do not write a text that fits only X.
- In our check, the card on the website of X showed no description.

## Telegram

We found no official list of the tags or the image limits of Telegram, so test your page. In our check:

- When a page had different values in the two kinds of tags, Telegram showed the title, description, and image of the X tags. They came
  after the Open Graph tags in the check on Android, and before them in the check on a Mac.
- On a Mac, a page with only the Open Graph tags showed their title, description, and image, but the image was small. A page with
  `twitter:card` `summary_large_image`, which the builder writes for a page with an image, showed a large one.
- It showed the site name from `siteName()`. On a page without any Open Graph tags, it showed the domain.
- A page with only the X tags also showed a title, description, and image.

When a preview is old or missing, send the link to [@WebpageBot](https://t.me/WebpageBot), which [makes a new one](https://bugs.telegram.org/c/57).

## Check the result

Test the public URL of the page, because an app cannot open a page on your computer or behind a login:

| App | How |
|---|---|
| WhatsApp | Write the link in a message and wait up to ten seconds. You do not need to send it |
| LinkedIn | Post Inspector |
| X | Publish a post and look at it. The app may show no preview before that |
| Telegram | Send the link to yourself in Saved Messages |

This page follows the documentation of WhatsApp and LinkedIn on December 28, 2026. X no longer publishes its page about cards: on that
day the old address led to its general documentation, which does not name `twitter:card` or `Twitterbot`. So the rules of X here come from what a
search engine still showed of the old page, and can change without notice. The advice to use @WebpageBot is a tip from 2019 on the official bug tracker
of Telegram.

On the same day, we tested pages with images of 1200 x 630 pixels in the Android apps of WhatsApp, LinkedIn, and X, in the Android and Mac
apps of Telegram, and on the website of X. We did not test larger images:

- **WhatsApp** showed the Open Graph title, description, and image. **LinkedIn** showed the title and image.
- **Telegram** showed the X title, description, and image.
- **X** showed the large image, the title, and the domain in a published post on its website, but no description. That page had no `noindex` for X. An
  earlier page with `noindex` showed no preview before posting. We did not publish it, so we do not know if X shows a card for a page with `noindex`.
