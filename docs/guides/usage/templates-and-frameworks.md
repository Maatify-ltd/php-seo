# Templates and Frameworks

[Back to the usage guide](../USAGE_GUIDE.md)

The Maatify SEO library is designed to integrate cleanly into any PHP framework without introducing hard dependencies on the framework itself.

## Plain PHP
Use the provided builders or renderers directly within your PHP views.

```php
<?php
// my-page.php
require 'vendor/autoload.php';
$builder = (new \Maatify\Seo\Page\Builder\FluentSeoBuilder())->title('Plain PHP');
?>
<!DOCTYPE html>
<html>
<head>
    <?= $builder->render() ?>
</head>
<body>
    <h1>Hello World</h1>
</body>
</html>
```

## Slim Framework
Instantiate a builder within your route handler and pass the rendered string to your template.

```php
$app->get('/products/{id}', function ($request, $response, $args) {
    // 1. Fetch product data
    // 2. Build SEO output
    $seoHtml = (new \Maatify\Seo\Page\Builder\FluentSeoBuilder())
        ->title('Slim Product')
        ->render();

    // 3. Render template
    // This assumes a generic template rendering engine integration
    return $this->get('view')->render($response, 'product.twig', [
        'seoHtml' => $seoHtml
    ]);
});
```

## Laravel
Construct the SEO logic in your controllers or dedicated view composers and pass the resulting string to Blade.

```php
class ProductController extends Controller {
    public function show($id) {
        $builder = (new \Maatify\Seo\Page\Builder\FluentSeoBuilder())
            ->title('Laravel Product');

        return view('product', ['seoHtml' => $builder->render()]);
    }
}
```

In your Blade layout (`product.blade.php`):
```blade
<head>
    {!! $seoHtml !!}
</head>
```

## Template Rendering Tips
Always pass the pre-rendered HTML string (or the `SeoHeadHtmlDTO`) to your templating engine (like Twig, Blade, or Smarty) for output, avoiding calling the builder methods directly within the template files whenever possible. Keep the construction logic in the controller.
