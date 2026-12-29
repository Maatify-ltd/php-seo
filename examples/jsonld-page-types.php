<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\EventJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\FAQPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\JobPostingJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\LocalBusinessJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\PersonJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProfilePageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\RecipeJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\VideoObjectJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\WebSiteJsonLdBuilder;
use Maatify\Seo\JsonLd\Enum\EventAttendanceModeEnum;
use Maatify\Seo\JsonLd\Enum\EventStatusTypeEnum;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$address = ['@type' => 'PostalAddress', 'streetAddress' => '5 Nile Street', 'addressLocality' => 'Cairo', 'addressCountry' => 'EG'];

$schemas = [
    'The home page' => (new WebSiteJsonLdBuilder())
        ->setName('Example Store')
        ->setUrl('https://example.com/'),

    'A shop that people visit' => (new LocalBusinessJsonLdBuilder())
        ->setName('Example Store Cairo')
        ->setUrl('https://example.com/stores/cairo')
        ->setImage('https://example.com/images/store.jpg')
        ->setTelephone('+20 2 5550 1234')
        ->setAddress($address)
        ->setOpeningHours(['Sa-Th 10:00-22:00']),

    'An event' => (new EventJsonLdBuilder())
        ->setName('City Marathon')
        ->setStartDate('2027-10-03T07:00:00+03:00')
        ->setEndDate('2027-10-03T13:00:00+03:00')
        ->setEventStatus(EventStatusTypeEnum::EventScheduled)
        ->setEventAttendanceMode(EventAttendanceModeEnum::OfflineEventAttendanceMode)
        ->setLocation(['@type' => 'Place', 'name' => 'City Park', 'address' => $address]),

    'A job' => (new JobPostingJsonLdBuilder())
        ->setTitle('Shop Assistant')
        ->setDescription('<p>Help our visitors find the right shoes.</p>')
        ->setDatePosted('2026-12-01')
        ->setValidThrough('2027-01-31T23:59:59+02:00')
        ->setEmploymentType('FULL_TIME')
        ->setHiringOrganization((new OrganizationJsonLdBuilder())->setName('Example Store')->setUrl('https://example.com/'))
        ->setJobLocation(['@type' => 'Place', 'address' => $address]),

    'A recipe' => (new RecipeJsonLdBuilder())
        ->setName('Lentil Soup')
        ->setImage('https://example.com/images/soup.jpg')
        ->setAuthor('Mona Adel')
        ->setPrepTime('PT10M')
        ->setCookTime('PT30M')
        ->setTotalTime('PT40M')
        ->setRecipeYield('4 servings')
        ->setRecipeIngredient(['200 g red lentils', '1 onion', '1 litre of water'])
        ->setRecipeInstructions(['Chop the onion.', 'Boil everything for 30 minutes.', 'Blend the soup.']),

    'A video' => (new VideoObjectJsonLdBuilder())
        ->setName('How to tie your running shoes')
        ->setDescription('Three ways to tie your shoes, in two minutes.')
        ->setThumbnailUrl('https://example.com/images/tie-shoes.jpg')
        ->setUploadDate('2026-11-05T08:00:00+02:00')
        ->setDuration('PT2M')
        ->setContentUrl('https://example.com/videos/tie-shoes.mp4'),

    'The page of an author' => (new ProfilePageJsonLdBuilder())
        ->setMainEntity(
            (new PersonJsonLdBuilder())
                ->setName('Mona Adel')
                ->setUrl('https://example.com/authors/mona')
                ->setJobTitle('Food writer'),
        ),

    // Google no longer shows a rich result for these questions. Other readers still use them.
    'Questions and answers of the site' => (new FAQPageJsonLdBuilder())
        ->addQuestion('How long does delivery take?', 'Two to four working days.')
        ->addQuestion('Can I return a pair?', 'Yes, for 30 days.'),
];

// In a page, pass the builder to schema() of FluentSeoBuilder instead.
$renderer = new JsonLdScriptRenderer();
foreach ($schemas as $page => $schema) {
    echo "--- {$page} ---\n" . $renderer->render($schema) . "\n\n";
}
