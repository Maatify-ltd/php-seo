<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\MerchantReturnPolicyJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Enum\MerchantReturnEnum;
use Maatify\Seo\JsonLd\Enum\OfferItemConditionEnum;
use Maatify\Seo\JsonLd\Enum\RefundTypeEnum;
use Maatify\Seo\JsonLd\Enum\ReturnFeesEnum;
use Maatify\Seo\JsonLd\Enum\ReturnLabelSourceEnum;
use Maatify\Seo\JsonLd\Enum\ReturnMethodEnum;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

function returnPolicyAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true));
    }
}

/** @param array<string, mixed>|list<mixed> $value */
function returnPolicySeasonal(array $value): MerchantReturnPolicyJsonLdBuilder
{
    return (new MerchantReturnPolicyJsonLdBuilder())->setReturnPolicySeasonalOverride($value);
}

// The full example of Google's return policy page.
$policy = (new MerchantReturnPolicyJsonLdBuilder())
    ->setApplicableCountry(['DE', 'AT', 'CH'])
    ->setReturnPolicyCountry('IE')
    ->setReturnPolicyCategory(MerchantReturnEnum::MerchantReturnFiniteReturnWindow)
    ->setMerchantReturnDays(60)
    ->setItemCondition([OfferItemConditionEnum::NewCondition, 'DamagedCondition'])
    ->setReturnMethod(ReturnMethodEnum::ReturnByMail)
    ->setReturnFees(ReturnFeesEnum::ReturnShippingFees)
    ->setRefundType(RefundTypeEnum::FullRefund)
    ->setReturnShippingFeesAmount(['value' => 2.99, 'currency' => 'EUR'])
    ->setReturnLabelSource(ReturnLabelSourceEnum::ReturnLabelInBox)
    ->setCustomerRemorseReturnFees('ReturnShippingFees')
    ->setCustomerRemorseReturnShippingFeesAmount(['value' => 5.99, 'currency' => 'EUR'])
    ->setCustomerRemorseReturnLabelSource('https://schema.org/ReturnLabelDownloadAndPrint')
    ->setItemDefectReturnFees(ReturnFeesEnum::FreeReturn)
    ->setItemDefectReturnLabelSource(ReturnLabelSourceEnum::ReturnLabelInBox)
    ->addSeasonalOverride(MerchantReturnEnum::MerchantReturnFiniteReturnWindow, '2025-12-01', '2026-01-05', 30);
$expected = [
    '@type' => 'MerchantReturnPolicy',
    'applicableCountry' => ['DE', 'AT', 'CH'],
    'returnPolicyCountry' => 'IE',
    'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
    'merchantReturnDays' => 60,
    'itemCondition' => ['https://schema.org/NewCondition', 'https://schema.org/DamagedCondition'],
    'returnMethod' => 'https://schema.org/ReturnByMail',
    'returnFees' => 'https://schema.org/ReturnShippingFees',
    'refundType' => 'https://schema.org/FullRefund',
    'returnShippingFeesAmount' => ['value' => 2.99, 'currency' => 'EUR', '@type' => 'MonetaryAmount'],
    'returnLabelSource' => 'https://schema.org/ReturnLabelInBox',
    'customerRemorseReturnFees' => 'https://schema.org/ReturnShippingFees',
    'customerRemorseReturnShippingFeesAmount' => ['value' => 5.99, 'currency' => 'EUR', '@type' => 'MonetaryAmount'],
    'customerRemorseReturnLabelSource' => 'https://schema.org/ReturnLabelDownloadAndPrint',
    'itemDefectReturnFees' => 'https://schema.org/FreeReturn',
    'itemDefectReturnLabelSource' => 'https://schema.org/ReturnLabelInBox',
    'returnPolicySeasonalOverride' => [[
        '@type' => 'MerchantReturnPolicySeasonalOverride',
        'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
        'startDate' => '2025-12-01',
        'endDate' => '2026-01-05',
        'merchantReturnDays' => 30,
    ]],
];
returnPolicyAssertSame('the whole policy', ['@context' => 'https://schema.org', ...$expected], $policy->toArray());

// The policy of a store and of one offer.
$store = OrganizationJsonLdBuilder::onlineStore()->setName('Shop')->setHasMerchantReturnPolicy($policy)->toArray();
returnPolicyAssertSame('in a store', $expected, $store['hasMerchantReturnPolicy']);
returnPolicyAssertSame('in an offer', $expected, (new OfferJsonLdBuilder())->setHasMerchantReturnPolicy($policy)->toArray()['hasMerchantReturnPolicy']);
$issues = array_filter(
    SeoMetaValidator::validate(['jsonLd' => [$store, $policy->toArray()]])->toArray()['issues'],
    static fn(array $issue): bool => str_starts_with((string) $issue['code'], 'json_ld'),
);
returnPolicyAssertSame('no JSON-LD issue', [], $issues);

// The other properties.
$other = (new MerchantReturnPolicyJsonLdBuilder())
    ->setMerchantReturnLink('https://example.com/returns')
    ->setItemDefectReturnShippingFeesAmount(['value' => 1, 'currency' => 'EUR']);
returnPolicyAssertSame('link', 'https://example.com/returns', $other->get('merchantReturnLink'));
returnPolicyAssertSame('defect amount', ['value' => 1, 'currency' => 'EUR', '@type' => 'MonetaryAmount'], $other->get('itemDefectReturnShippingFeesAmount'));
foreach ([10, 7.5] as $percentage) {
    returnPolicyAssertSame('restocking percentage', $percentage, $other->setRestockingFee($percentage)->get('restockingFee'));
}
returnPolicyAssertSame('restocking amount', ['value' => 5, 'currency' => 'EUR', '@type' => 'MonetaryAmount'], $other->setRestockingFee(['value' => 5, 'currency' => 'EUR'])->get('restockingFee'));

// Seasonal overrides as arrays: one, a list, and one that is added to them.
$override = ['startDate' => '2025-12-01', 'returnShippingFeesAmount' => ['value' => 3, 'currency' => 'EUR'], 'restockingFee' => 10];
$typed = ['startDate' => '2025-12-01', 'returnShippingFeesAmount' => ['value' => 3, 'currency' => 'EUR', '@type' => 'MonetaryAmount'], 'restockingFee' => 10, '@type' => 'MerchantReturnPolicySeasonalOverride'];
$added = ['@type' => 'MerchantReturnPolicySeasonalOverride', 'returnPolicyCategory' => 'https://schema.org/MerchantReturnNotPermitted', 'startDate' => '2026-11-27', 'endDate' => '2026-11-30'];
returnPolicyAssertSame('one override', $typed, returnPolicySeasonal($override)->get('returnPolicySeasonalOverride'));
returnPolicyAssertSame('a list of overrides', [$typed, ['@id' => '#sale']], returnPolicySeasonal([$override, ['@id' => '#sale']])->get('returnPolicySeasonalOverride'));
returnPolicyAssertSame('a container of overrides', ['@set' => [$typed]], returnPolicySeasonal(['@set' => [$override]])->get('returnPolicySeasonalOverride'));
returnPolicyAssertSame('a fixed restocking fee', ['restockingFee' => ['value' => 5, 'currency' => 'EUR', '@type' => 'MonetaryAmount'], '@type' => 'MerchantReturnPolicySeasonalOverride'], returnPolicySeasonal(['restockingFee' => ['value' => 5, 'currency' => 'EUR']])->get('returnPolicySeasonalOverride'));
returnPolicyAssertSame('own type of the override', [['@type' => 'Custom', 'restockingFee' => ['value' => 1, '@type' => 'MonetaryAmount']]], returnPolicySeasonal([['@type' => 'Custom', 'restockingFee' => ['value' => 1]]])->get('returnPolicySeasonalOverride'));
returnPolicyAssertSame('an added override', [$typed, $added], returnPolicySeasonal($override)->addSeasonalOverride('MerchantReturnNotPermitted', '2026-11-27', '2026-11-30')->get('returnPolicySeasonalOverride'));

$self = ['startDate' => '2025-12-01'];
$self['restockingFee'] = &$self;
try {
    returnPolicySeasonal($self);
    throw new RuntimeException('An override that contains itself must be rejected.');
} catch (JsonLdBuildException) {
}

// Every value of Schema.org is accepted as a case, a name, and a URL. A typo is rejected.
$enums = [
    'returnPolicyCategory' => [MerchantReturnEnum::class, ['MerchantReturnFiniteReturnWindow', 'MerchantReturnNotPermitted', 'MerchantReturnUnlimitedWindow', 'MerchantReturnUnspecified'], false],
    'returnMethod' => [ReturnMethodEnum::class, ['KeepProduct', 'ReturnAtKiosk', 'ReturnByMail', 'ReturnInStore'], true],
    'itemCondition' => [OfferItemConditionEnum::class, ['DamagedCondition', 'NewCondition', 'RefurbishedCondition', 'UsedCondition'], true],
    'refundType' => [RefundTypeEnum::class, ['ExchangeRefund', 'FullRefund', 'StoreCreditRefund'], true],
];
foreach (['returnFees', 'customerRemorseReturnFees', 'itemDefectReturnFees'] as $property) {
    $enums[$property] = [ReturnFeesEnum::class, ['FreeReturn', 'OriginalShippingFees', 'RestockingFees', 'ReturnFeesCustomerResponsibility', 'ReturnShippingFees'], false];
}
foreach (['returnLabelSource', 'customerRemorseReturnLabelSource', 'itemDefectReturnLabelSource'] as $property) {
    $enums[$property] = [ReturnLabelSourceEnum::class, ['ReturnLabelCustomerResponsibility', 'ReturnLabelDownloadAndPrint', 'ReturnLabelInBox'], false];
}
foreach ($enums as $property => [$enum, $names, $acceptsList]) {
    returnPolicyAssertSame("the names of {$property}", $names, array_column($enum::cases(), 'name'));
    $set = static function (mixed $value) use ($property): mixed {
        $builder = new MerchantReturnPolicyJsonLdBuilder();
        (new ReflectionMethod($builder, 'set' . ucfirst($property)))->invoke($builder, $value);

        return $builder->get($property);
    };
    foreach ($enum::cases() as $case) {
        foreach ([$case, $case->name, 'https://schema.org/' . $case->name] as $value) {
            returnPolicyAssertSame("{$property} {$case->name}", 'https://schema.org/' . $case->name, $set($value));
        }
    }

    foreach ($acceptsList ? ['Typo', ['Typo'], []] : ['Typo'] as $value) {
        try {
            $set($value);
        } catch (SeoInvalidArgumentException $exception) {
            returnPolicyAssertSame("{$property} code", $value === [] ? SeoErrorCode::INVALID_EMPTY_FIELD : SeoErrorCode::INVALID_VALUE, $exception->getCode());
            continue;
        }

        throw new RuntimeException("{$property} must reject " . json_encode($value));
    }
}

echo "JsonLdMerchantReturnPolicyBuilderTest passed.\n";
