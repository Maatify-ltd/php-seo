<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\AbstractJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderTrait;
use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\JsonLd\Enum\ItemAvailabilityEnum;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

enum SchemaObjectNumberEnum: int
{
    case Five = 5;
}

/** @return list<array{string, ?string}> the code and field of the JSON-LD issues */
function schemaObjectIssues(mixed $schemas): array
{
    $issues = [];
    foreach (SeoMetaValidator::validate(['schemas' => $schemas])->issues as $issue) {
        // Most schemas here have no context, which SeoMetaValidatorReviewTest checks.
        if (str_starts_with((string) $issue->field, 'jsonLd') && $issue->code !== 'json_ld_missing_context') {
            $issues[] = [$issue->code, $issue->field];
        }
    }

    return $issues;
}

function schemaObjectAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

// A builder and a DTO get the same checks as their array, alone and in a list.
$valid = (new ProductJsonLdBuilder())->setName('Mug')->setOffers((new OfferJsonLdBuilder())->setPrice('10')->setPriceCurrency('USD'));
$invalid = (new ProductJsonLdBuilder())->setName('Mug')->set('offers', 5);
foreach (['valid' => $valid, 'invalid' => $invalid] as $label => $builder) {
    $array = $builder->toArray();
    schemaObjectAssertSame($label . ' builder', schemaObjectIssues($array), schemaObjectIssues($builder));
    schemaObjectAssertSame($label . ' DTO', schemaObjectIssues($array), schemaObjectIssues(new JsonLdSchemaDTO($array)));
    schemaObjectAssertSame($label . ' list', schemaObjectIssues([$array, $array, $array]), schemaObjectIssues([$array, $builder, new JsonLdSchemaDTO($array)]));
}
schemaObjectAssertSame('a valid builder has no issue', [], schemaObjectIssues($valid));
schemaObjectAssertSame('an invalid builder has an issue', true, schemaObjectIssues($invalid) !== []);
schemaObjectAssertSame('the schemas of a preset', [], schemaObjectIssues(SeoPagePresetFactory::generic('Mug')->schemas));

// A builder with its own JSON form is checked as the script renderer writes it.
$ownJsonForm = new class extends AbstractJsonLdBuilder {
    public function jsonSerialize(): array
    {
        return ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => 'Mug', 'offers' => 5];
    }
};
schemaObjectAssertSame('own JSON form', schemaObjectIssues($invalid), schemaObjectIssues($ownJsonForm));

// An enum case is checked as its value, like json_encode() writes it.
$offerWith = static fn(mixed $availability): array => (new ProductJsonLdBuilder())->setName('Mug')->setOffers(['@type' => 'Offer', 'price' => '10', 'priceCurrency' => 'USD', 'availability' => $availability])->toArray();
schemaObjectAssertSame('an enum case', [], schemaObjectIssues($offerWith(ItemAvailabilityEnum::InStock)));
schemaObjectAssertSame('an enum with a wrong type', schemaObjectIssues($offerWith(5)), schemaObjectIssues($offerWith(SchemaObjectNumberEnum::Five)));

// Empty, unknown, and cyclic values.
schemaObjectAssertSame('empty DTO', [['invalid_json_ld', 'jsonLd']], schemaObjectIssues(new JsonLdSchemaDTO([])));
schemaObjectAssertSame('empty DTO in a list', [['invalid_json_ld_schema', 'jsonLd.0']], schemaObjectIssues([new JsonLdSchemaDTO([])]));
schemaObjectAssertSame('another object', [['invalid_json_ld_schema', 'jsonLd.0']], schemaObjectIssues([new stdClass()]));
$cycle = new ProductJsonLdBuilder();
$cycle->set('isRelatedTo', $cycle);
schemaObjectAssertSame('a builder that contains itself', [['json_ld_invalid_node', 'jsonLd']], schemaObjectIssues($cycle));
schemaObjectAssertSame('a cycle in a list', [['json_ld_invalid_node', 'jsonLd.1']], schemaObjectIssues([$valid, $cycle]));

// A builder or a DTO inside a plain array gets the same checks as its array.
$offer = (new OfferJsonLdBuilder())->setPrice('10')->setPriceCurrency('USD');
$badOffer = (new OfferJsonLdBuilder())->setPrice('10 EUR')->setPriceCurrency('USD');
$product = static fn(mixed $offers): array => ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => 'Mug', 'offers' => $offers];
foreach (['a builder' => $offer, 'a DTO' => new JsonLdSchemaDTO($offer->toArray()), 'a list' => [$offer, $offer], 'a set' => ['@set' => [$offer]], 'an object' => new JsonLdSchemaDTO(['@type' => 'Offer', 'seller' => (object) ['@type' => 'Organization', 'name' => 'Shop']])] as $label => $value) {
    schemaObjectAssertSame($label . ' in a plain array', [], schemaObjectIssues($product($value)));
}
schemaObjectAssertSame('a wrong value in a nested builder', [['json_ld_invalid_property', 'jsonLd.offers.price']], schemaObjectIssues($product($badOffer)));
schemaObjectAssertSame('a wrong value in a nested DTO', [['json_ld_invalid_property', 'jsonLd.offers.1.price']], schemaObjectIssues($product([$offer, new JsonLdSchemaDTO($badOffer->toArray())])));
schemaObjectAssertSame('builders in a graph', [['json_ld_invalid_property', 'jsonLd.@graph.1.price']], schemaObjectIssues(['@context' => 'https://schema.org', '@graph' => [$valid, $badOffer]]));
schemaObjectAssertSame('one builder as the graph', [], schemaObjectIssues(['@context' => 'https://schema.org', '@graph' => $valid]));
schemaObjectAssertSame('a nested builder with its own JSON form', [['json_ld_invalid_property', 'jsonLd.isRelatedTo.offers']], schemaObjectIssues(['@type' => 'Product', 'name' => 'Mug', 'isRelatedTo' => $ownJsonForm]));
schemaObjectAssertSame('a nested builder that contains itself', [['json_ld_invalid_node', 'jsonLd']], schemaObjectIssues($product($cycle)));
// A builder may write itself as text, or as another builder.
$writes = static fn(mixed $form): JsonLdBuilderInterface => new class ($form) implements JsonLdBuilderInterface, JsonSerializable {
    use JsonLdBuilderTrait;

    public string $name = 'Mug';

    public function __construct(private readonly mixed $form) {}

    public function jsonSerialize(): mixed
    {
        return $this->form === 'itself' ? $this : $this->form;
    }
};
schemaObjectAssertSame('a builder that writes text', [], schemaObjectIssues([...$product([$writes($offer)]), 'image' => $writes('https://example.com/i.jpg')]));
schemaObjectAssertSame('a builder that writes a wrong builder', [['json_ld_invalid_property', 'jsonLd.offers.price']], schemaObjectIssues($product($writes($writes($badOffer)))));
schemaObjectAssertSame('a builder that writes its own properties', [['json_ld_missing_type', 'jsonLd.about.@type']], schemaObjectIssues(['@type' => 'Thing', 'about' => $writes('itself')]));

// A builder may make a new builder each time, so the chain has no end but holds no object twice.
// Xdebug stops at 512 nested calls by default, before the limit of json_encode().
ini_set('xdebug.max_nesting_level', '3000');
$endless = new class extends AbstractJsonLdBuilder {
    public function jsonSerialize(): array
    {
        return ['@type' => 'Thing', 'about' => new self()];
    }
};
schemaObjectAssertSame('an endless chain of builders', [['json_ld_invalid_node', 'jsonLd']], schemaObjectIssues(['@type' => 'Thing', 'about' => $endless]));
schemaObjectAssertSame('an endless chain from the schema itself', [['json_ld_invalid_node', 'jsonLd']], schemaObjectIssues($endless));

/** @var ArrayObject<string, mixed> $loop */
$loop = new ArrayObject(['@type' => 'Offer']);
$loop['seller'] = new JsonLdSchemaDTO(['@type' => 'Organization', 'owns' => $loop]);
schemaObjectAssertSame('a DTO in a cycle of objects', [['json_ld_invalid_node', 'jsonLd']], schemaObjectIssues($product($loop)));

echo "SEO meta validator schema object tests passed\n";
