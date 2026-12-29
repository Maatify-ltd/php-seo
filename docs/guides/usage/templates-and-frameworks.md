# Templates and Frameworks

[Back to the usage guide](../USAGE_GUIDE.md)

Build the head in your controller, pass the finished string to the template, and print it inside `<head>` without
escaping it again. The package has already escaped the values.

## Plain PHP

```php
<?php
// my-page.php
require 'vendor/autoload.php';

use Maatify\Seo\Page\Builder\FluentSeoBuilder;

// 1. Build SEO output using the Fluent Builder
$seoBuilder = (new FluentSeoBuilder())
    ->title('My Awesome Page')
    ->description('Learn more about our plain PHP integration.')
    ->canonical('https://example.com/my-page')
    ->schema([
        '@context' => 'https://schema.org',
        '@type'    => 'WebPage',
        'name'     => 'My Awesome Page',
    ]);

// 2. Render to a plain string
$seoHtml = $seoBuilder->render();

// Note on Escaping: The SEO library renderers natively and safely escape
// generated tags (e.g., htmlspecialchars on title and description).
// However, the host application is still responsible for how it echoes the final string.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <!-- 3. Output inside the plain PHP template -->
    <?= $seoHtml ?>
</head>
<body>
    <h1>Welcome to Plain PHP</h1>
</body>
</html>
```

## Slim

`view` is the Twig view of `slim/twig-view`, and `ProductService` is your own service. Put both in the container:

```php
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;

$app->get('/products/{id}', function (Request $request, Response $response, array $args) {

    // 1. Fetch product from your host application
    $product = $this->get('ProductService')->find($args['id']);
    if ($product === null) {
        return $response->withStatus(404);
    }

    // 2. Build SEO output
    $seoBuilder = (new FluentSeoBuilder())
        ->title($product->name . ' - Store')
        ->description($product->shortDescription);

    // You can pass the raw string ($seoHtml) or a structured DTO ($seoDto)
    $seoHtml = $seoBuilder->render();
    // $seoDto = $seoBuilder->renderDto();

    // 3. Render the template
    // IMPORTANT: The SEO library does not return PSR-7 responses. You must write it to the response.
    return $this->get('view')->render($response, 'product.twig', [
        'product' => $product,
        'seoHtml' => $seoHtml
    ]);
});
```

In Twig, print the string with the `raw` filter:

```twig
{# product.twig #}
<!DOCTYPE html>
<html>
<head>
    {{ seoHtml|raw }}
</head>
<body>
    <h1>{{ product.name }}</h1>
</body>
</html>
```

## Laravel

```php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use App\Models\Product;

class ProductController extends Controller
{
    public function show(Request $request, $id)
    {
        // 1. Fetch the product
        $product = Product::findOrFail($id);

        // 2. Build SEO output
        $builder = (new FluentSeoBuilder())
            ->title($product->name)
            ->description($product->description)
            ->canonical(route('products.show', $product->id));

        $seoHtml = $builder->render();
        // Alternatively, use ->renderDto() if you want Blade to place sections individually

        // 3. Pass to Blade template
        return view('products.show', [
            'product' => $product,
            'seoHtml' => $seoHtml,
        ]);
    }
}
```

In Blade, print the string with `{!! !!}`:

```blade
{{-- resources/views/products/show.blade.php --}}
<!DOCTYPE html>
<html>
<head>
    {!! $seoHtml !!}
</head>
<body>
    <h1>{{ $product->name }}</h1>
</body>
</html>
```

## Symfony

A canonical URL must be absolute, so ask the router for `ABSOLUTE_URL`. `ProductRepository` is your own class:

```php
namespace App\Controller;

use App\Repository\ProductRepository;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class ProductController extends AbstractController
{
    #[Route('/products/{id}', name: 'products_show')]
    public function show(int $id, ProductRepository $products): Response
    {
        // 1. Fetch the product
        $product = $products->find($id) ?? throw $this->createNotFoundException();

        // 2. Build SEO output
        $builder = (new FluentSeoBuilder())
            ->title($product->name)
            ->description($product->description)
            ->canonical($this->generateUrl('products_show', ['id' => $product->id], UrlGeneratorInterface::ABSOLUTE_URL));

        // 3. Pass to the Twig template
        return $this->render('product/show.html.twig', [
            'product' => $product,
            'seoHtml' => $builder->render(),
        ]);
    }
}
```

In Twig, print the string with the `raw` filter:

```twig
{# templates/product/show.html.twig #}
<!DOCTYPE html>
<html>
<head>
    {{ seoHtml|raw }}
</head>
<body>
    <h1>{{ product.name }}</h1>
</body>
</html>
```

## Separate sections

To put the tags in different places of a layout, pass `$builder->renderDto()` to the template, here as `$seo`:

```blade
{{-- layout.blade.php --}}
<head>
    {{-- Title, description, canonical, robots, hreflang, site icon, and ownership tags --}}
    {!! $seo->metaHtml !!}

    {{-- Social Tags --}}
    {!! $seo->openGraphHtml !!}
    {!! $seo->twitterCardHtml !!}

    {{-- Structured Data --}}
    {!! $seo->jsonLdHtml !!}

    {{-- Or just use the pre-combined full string --}}
    {{-- {!! $seo->fullHtml !!} --}}
</head>
```

## Sitemap and robots.txt routes

The package returns a string and never sends headers. Add one route for each file, and send its content type:

| Route | Content | `Content-Type` |
| --- | --- | --- |
| `/sitemap.xml` | [`SitemapXmlStringRenderer`](sitemaps.md) | `application/xml; charset=utf-8` |
| `/robots.txt` | [`RobotsTxtRenderer`](robots.md) | `text/plain; charset=utf-8` |

A sitemap needs at least one URL. When the site has none, answer the route with a `404`, and leave the file out of the index.
