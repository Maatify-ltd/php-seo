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
console section labels and the `SocialPreviewBuilder` part of the example are
omitted here:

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

`SocialPreviewBuilder` writes both kinds of tags from one set of values. Pass a `SocialImage` instead of a URL to add the size and the
text of the image:

```php
use Maatify\Seo\Social\Builder\SocialPreviewBuilder;
use Maatify\Seo\Social\ValueObject\SocialImage;

$social = (new SocialPreviewBuilder())
    ->setTitle('Shared Social Title')
    ->setUrl('https://example.com/shared')
    ->setImage(new SocialImage('https://example.com/shared-image.jpg', width: 1200, height: 630, alt: 'A blue shirt'))
    ->setTwitterCard('summary_large_image');
$social->openGraph()->setType('website');

echo $social->toHtml();
```

```html
<meta property="og:title" content="Shared Social Title">
<meta property="og:type" content="website">
<meta property="og:url" content="https://example.com/shared">
<meta property="og:image" content="https://example.com/shared-image.jpg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="A blue shirt">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Shared Social Title">
<meta name="twitter:image" content="https://example.com/shared-image.jpg">
<meta name="twitter:image:alt" content="A blue shirt">
```

`openGraph()` and `twitter()` return the two builders, for a tag that only one of them has.

For the `article` type, `OpenGraphBuilder` also has `setArticlePublishedTime()`,
`setArticleModifiedTime()`, `setArticleExpirationTime()`, `setArticleAuthors()`,
`setArticleSection()`, and `setArticleTags()`. Dates use ISO 8601. Authors are
the URLs of their profile pages, not their names. The article page presets fill
the published time, modified time, and section from the article data.

For a product page, `OpenGraphBuilder` also writes the product tags that a [Facebook catalog](https://developers.facebook.com/documentation/ads-commerce/catalog/reference) reads. The [Facebook guide](facebook.md) has the sale price and the other optional tags. The product
page presets fill them from the product data. With `FluentSeoBuilder`, pass a builder that has only these values to
[`openGraphTags()`](page-head.md):

```php
use Maatify\Seo\Social\Builder\OpenGraphBuilder;

echo (new OpenGraphBuilder())
    ->setProductBrand('Acme')
    ->setProductAvailability('in stock')
    ->setProductCondition('new')
    ->setProductPrice('1500.00', 'EGP')
    ->setProductRetailerItemId('mug-1')
    ->setFacebookAppId('1234567890')
    ->toHtml();
```

```html
<meta property="product:brand" content="Acme">
<meta property="product:availability" content="in stock">
<meta property="product:condition" content="new">
<meta property="og:price:amount" content="1500.00">
<meta property="og:price:currency" content="EGP">
<meta property="product:price:amount" content="1500.00">
<meta property="product:price:currency" content="EGP">
<meta property="product:retailer_item_id" content="mug-1">
<meta property="og:brand" content="Acme">
<meta property="og:availability" content="instock">
<meta property="fb:app_id" content="1234567890">
```

`og:brand` and `og:availability` are for [Pinterest](pinterest.md). Facebook builds a catalog only from pages that use its Meta Pixel, which this package does not write. It also requires the
title, description, URL, and image tags. The builder writes the price, brand, availability, and condition as you pass them. It refuses a wrong GTIN, ISBN, rating, color, expiration date, country, or URL, and more than five custom labels. The availability is one of `in stock`, `out of stock`, `preorder`,
`available for order`, and `discontinued`. `setFacebookAppId()` is only for
[Facebook Insights](https://developers.facebook.com/docs/sharing/webmasters). See [what was tested with Facebook](facebook.md#check-the-result).

`setAlternateLocales()` writes one `og:locale:alternate` tag for each other locale
of the page, such as `fr_FR`. Facebook can ask your page for [one of these locales](facebook.md#share-a-link).

`addVideo()` and `addAudio()` accept several files. Pass a `SocialVideo` or
`SocialAudio` instead of a URL to add the secure URL and the type, and
for a video also the size and the alt text:

```php
use Maatify\Seo\Social\ValueObject\SocialVideo;

$og->addVideo(new SocialVideo('https://example.com/a.mp4', type: 'video/mp4', width: 1280, height: 720, alt: 'A tailor cuts a blue shirt'));
```

For a card that plays a video or audio, set the card to `player`, with the address of the player page and its size. For a card
that offers your app, set the card to `app`, with the name, the ID, and the link of the app in each store that has it:

```php
use Maatify\Seo\Social\Builder\TwitterCardBuilder;

echo (new TwitterCardBuilder())
    ->setCard('player')
    ->setPlayer('https://example.com/player')
    ->setPlayerWidth(1280)
    ->setPlayerHeight(720)
    ->toHtml(), "\n";

echo (new TwitterCardBuilder())
    ->setCard('app')
    ->setAppNameIphone('Example')
    ->setAppIdIphone('123456789')
    ->setAppUrlIphone('example://product/5')
    ->toHtml();
```

```html
<meta name="twitter:card" content="player">
<meta name="twitter:player" content="https://example.com/player">
<meta name="twitter:player:width" content="1280">
<meta name="twitter:player:height" content="720">
<meta name="twitter:card" content="app">
<meta name="twitter:app:name:iphone" content="Example">
<meta name="twitter:app:id:iphone" content="123456789">
<meta name="twitter:app:url:iphone" content="example://product/5">
```

`setAppNameIpad()`, `setAppIdIpad()`, `setAppUrlIpad()`, `setAppNameGoogleplay()`, `setAppIdGoogleplay()`, and
`setAppUrlGoogleplay()` write the same tags for the iPad and Google Play. The player address is checked, the app links are not.

These are generated compatibility tags. In particular, the package does not
claim verified Twitter/X provider conformance.
