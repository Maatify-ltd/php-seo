<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\AbstractJsonLdBuilder;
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
        if (str_starts_with((string) $issue->field, 'jsonLd')) {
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

echo "SEO meta validator schema object tests passed\n";
