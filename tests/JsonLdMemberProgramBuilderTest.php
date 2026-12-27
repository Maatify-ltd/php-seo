<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\MemberProgramJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Enum\TierBenefitEnum;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

function memberProgramAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true));
    }
}

// The example of Google's loyalty program page.
$program = (new MemberProgramJsonLdBuilder())
    ->setName('Membership Plus')
    ->setDescription('For frequent shoppers')
    ->setUrl('https://www.example.com/membership-plus')
    ->addTier('silver', [TierBenefitEnum::TierBenefitLoyaltyPoints], 5, url: 'https://www.example.com/silver', id: '#silver')
    ->addTier('gold', [TierBenefitEnum::TierBenefitLoyaltyPrice, 'TierBenefitLoyaltyPoints'], 10, ['@type' => 'CreditCard', 'name' => 'Example platinum card'])
    ->addTier('free', TierBenefitEnum::TierBenefitLoyaltyShipping, hasTierRequirement: 'Volunteer one day a month');
$expected = [
    '@type' => 'MemberProgram',
    'name' => 'Membership Plus',
    'description' => 'For frequent shoppers',
    'url' => 'https://www.example.com/membership-plus',
    'hasTiers' => [
        [
            '@type' => 'MemberProgramTier',
            'name' => 'silver',
            'hasTierBenefit' => ['https://schema.org/TierBenefitLoyaltyPoints'],
            '@id' => '#silver',
            'url' => 'https://www.example.com/silver',
            'membershipPointsEarned' => 5,
        ],
        [
            '@type' => 'MemberProgramTier',
            'name' => 'gold',
            'hasTierBenefit' => ['https://schema.org/TierBenefitLoyaltyPrice', 'https://schema.org/TierBenefitLoyaltyPoints'],
            'hasTierRequirement' => ['@type' => 'CreditCard', 'name' => 'Example platinum card'],
            'membershipPointsEarned' => 10,
        ],
        [
            '@type' => 'MemberProgramTier',
            'name' => 'free',
            'hasTierBenefit' => 'https://schema.org/TierBenefitLoyaltyShipping',
            'hasTierRequirement' => 'Volunteer one day a month',
        ],
    ],
];
memberProgramAssertSame('the whole program', ['@context' => 'https://schema.org', ...$expected], $program->toArray());

$store = OrganizationJsonLdBuilder::onlineStore()->setName('Shop')->setHasMemberProgram($program)->toArray();
memberProgramAssertSame('in a store', $expected, $store['hasMemberProgram']);
$issues = array_filter(
    SeoMetaValidator::validate(['jsonLd' => [$store, $program->toArray()]])->toArray()['issues'],
    static fn(array $issue): bool => str_starts_with((string) $issue['code'], 'json_ld'),
);
memberProgramAssertSame('no JSON-LD issue', [], $issues);

// Tiers as arrays: one, a list, and one that is added to them.
$tier = ['name' => 'silver', 'membershipPointsEarned' => ['value' => 5], 'hasTierRequirement' => 'Text'];
$typed = ['name' => 'silver', 'membershipPointsEarned' => ['value' => 5, '@type' => 'QuantitativeValue'], 'hasTierRequirement' => 'Text', '@type' => 'MemberProgramTier'];
$added = ['@type' => 'MemberProgramTier', 'name' => 'gold', 'hasTierBenefit' => 'https://schema.org/TierBenefitLoyaltyPrice', 'membershipPointsEarned' => 0];
memberProgramAssertSame('one tier', $typed, (new MemberProgramJsonLdBuilder())->setHasTiers($tier)->get('hasTiers'));
memberProgramAssertSame('a list of tiers', [$typed, ['@id' => '#gold']], (new MemberProgramJsonLdBuilder())->setHasTiers([$tier, ['@id' => '#gold']])->get('hasTiers'));
memberProgramAssertSame('an added tier', [$typed, $added], (new MemberProgramJsonLdBuilder())->setHasTiers($tier)->addTier('gold', 'TierBenefitLoyaltyPrice', 0)->get('hasTiers'));

memberProgramAssertSame('benefit names', ['TierBenefitLoyaltyPoints', 'TierBenefitLoyaltyPrice', 'TierBenefitLoyaltyReturns', 'TierBenefitLoyaltyShipping'], array_column(TierBenefitEnum::cases(), 'name'));
foreach (TierBenefitEnum::cases() as $case) {
    foreach ([$case, $case->name, 'https://schema.org/' . $case->name] as $value) {
        memberProgramAssertSame($case->name, [['@type' => 'MemberProgramTier', 'name' => 'a', 'hasTierBenefit' => 'https://schema.org/' . $case->name]], (new MemberProgramJsonLdBuilder())->addTier('a', $value)->get('hasTiers'));
    }
}
foreach ([[SeoErrorCode::INVALID_VALUE, 'Points'], [SeoErrorCode::INVALID_VALUE, ['Points']], [SeoErrorCode::INVALID_EMPTY_FIELD, []]] as [$code, $benefit]) {
    try {
        (new MemberProgramJsonLdBuilder())->addTier('a', $benefit);
    } catch (SeoInvalidArgumentException $exception) {
        memberProgramAssertSame('the code of a wrong benefit', $code, $exception->getCode());
        continue;
    }

    throw new RuntimeException('A wrong benefit must be rejected.');
}

echo "JsonLdMemberProgramBuilderTest passed.\n";
