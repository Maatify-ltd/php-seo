# Upgrade from v1.0.0-rc.2

This guide lists the changes that most applications meet. The
[changelog](../../CHANGELOG.md) lists every change.

## Steps

1. Install PHP 8.4 or later, and then the [new version](../../README.md#installation). PHP needs the `ctype`,
   `filter`, and `pdo_mysql` extensions; the first two are on by default. The new
   version is proprietary. The [license](../../README.md#license) is free of charge, but
   ask for it before you use the new version.
2. Change the namespaces with the table in the
   [namespace migration guide](NAMESPACE_MIGRATION.md). There are no aliases for
   the old names.
3. If you created the tables of the package, run the [table change](#change-the-tables).
4. Read the sections below for the features that you use.
5. Run static analysis and your tests. Many wrong values that were ignored or
   written before now throw an exception, so also render one page of each type.
6. Compare the head of these pages before and after the upgrade.

The database tables have the same columns and indexes, but three columns now
compare case and accents too, so step 3 is needed also for empty tables.

## Page head

| Before | Now | What to do |
| --- | --- | --- |
| `FluentSeoBuilder` wrote only the Open Graph and Twitter values that you set | It fills the missing ones from the title, description, and canonical URL | Pass an empty string to leave out one tag, or call `withoutSocialDefaults()` to keep the old output |
| A page could print `SocialPreviewBuilder::toHtml()` beside `FluentSeoBuilder::render()` | Both write the Open Graph and Twitter tags, so the page has them twice | Set the values on `FluentSeoBuilder` and print only it, or call `withoutSocialDefaults()` and set no sharing value on it |
| `canonical('/about')` was written in the page | It throws, because a canonical URL must be absolute | Pass an absolute URL, or join the base URL and the path with `CanonicalUrlBuilder` |
| `openGraphImage('/a.jpg')`, `openGraphUrl('/about')`, `twitterImage('/a.jpg')`, `setVideo('/a.mp4')`, `setAudio('/a.mp3')`, and `setPlayer('/p')` were written in the page. `OpenGraphBuilder`, `TwitterCardBuilder`, and `SocialImage` did the same | They throw `SeoInvalidArgumentException`, because apps need a full URL. A blank value still leaves out the tag of `FluentSeoBuilder` | Pass an absolute HTTP or HTTPS URL |
| `MetaGeneratorService` wrote a `canonicalUrl` such as `/about`, and any text from `HostUrlGeneratorInterface` | It throws `SeoInvalidArgumentException` for a URL that is not an absolute HTTP or HTTPS URL. It removes spaces around the URL of the generator, and a blank one gives `null` | Return the full URL from `generateEntityUrl()`, and encode the slug with `rawurlencode()` |
| `CanonicalUrlBuilder::preserveQueryParams()` did not filter the query of the path and the base URL, and a parameter that you set could be there twice | It filters them, and your value replaces the other one | Add each name that you want to keep |
| A hreflang code such as `arabic` or `english language` was written | It throws, also for `en-x-pirate` and for `en_US.UTF-8`. `ar_EG` still becomes `ar-EG` | Pass a language code, such as `ar` |
| `CanonicalUrlBuilder` without a path removed the slash at the end of the base URL, so `https://example.com/en/` gave `https://example.com/en`, and it put a path after the query of the base URL | It keeps the slash, and puts the path before the query | Compare your canonical URLs, also those of presets with `canonicalBaseUrl` |
| `SocialImage` accepted a width or height below 1 | It throws `SeoInvalidArgumentException` | Pass the real size |
| `title()` and `robots()` accepted a text of spaces only, and the page had no such tag, or a blank one for non-breaking spaces | They throw | Pass a real title. Do not call `robots()` to get the default |
| The JSON of `MetaTagsDTO` had 13 keys, and the JSON of a page payload or preset had no language links | `MetaTagsDTO` has twelve more keys, such as `open_graph_site_name`. The payload and preset have `hreflang_links` | Change code that compares or stores the whole JSON |
| A schema that JSON cannot represent threw `JsonException` | It throws `JsonLdBuildException` | Catch `JsonLdBuildException` or `SeoExceptionInterface` |
| `SocialImage` had setters such as `setAlt()`, and `SocialMetaCollection` had `add()` and `addTag()` | Both take their values in the constructor and cannot change | Write `new SocialImage($url, width: 1200, height: 630, alt: 'A mug')` and `new SocialMetaCollection([$tag])` |
| `OpenGraphBuilder`, `TwitterCardBuilder`, and `SocialPreviewBuilder` wrote a tag for a blank value | They leave it out, and an image without a URL with all its tags | Change a test that compares the output |
| A schema without `@context` was written as it is by `FluentSeoBuilder` and `extraSchemas` | It gets the one of Schema.org | Change a test that compares the output |
| `setPlayerWidth()` and `setPlayerHeight()` accepted 0 and negative numbers | They throw | Pass the real size |
| `SocialPreviewFactory::fromArray()` did not read the sharing title, description, image, and URL of serialized metadata | It reads them, as `fromMetaTags()` does | Check the preview of stored metadata |
| `MetaRobotsBuilder` wrote `none` or `all` beside an index or follow rule, such as `none, noindex`, and a text such as `noindex, nofollow` or `NONE` given to `add()` as one new rule | `add()` splits the text at commas, ignores the case of known rules and empty text, and writes no conflicting rules. `add('none')->noIndex()` gives `noindex, nofollow`. The `robots` list of the presets follows the same rules | Change a test that compares the exact text |

## Page presets

| Before | Now | What to do |
| --- | --- | --- |
| A product preset wrote only the `imageUrl` option as `og:image`, and not the images of the product | It writes all of them, each once, with the sharing image first | Usually nothing. For one shared image, pass only one in the `image` key, which also leaves the others out of the `Product` schema |
| A product page had no `og:brand`, `og:availability`, `og:price:standard_amount`, `og:price:start_date`, `og:price:end_date`, `og:rating`, `og:rating_scale`, `og:rating_count`, `og:isbn`, `og:upc`, or `og:ean` | It has them for Pinterest, when the data is there. `OpenGraphBuilder` writes them too, but the rating only after `setProductRating()` | Remove these tags from your template if you write them there |
| An unknown option, such as `canonical`, was ignored | It throws and lists the options | Use the correct name, such as `canonicalUrl` |
| An availability or condition such as `in stock`, or an unknown article type, was accepted, and `InStock` was written as it is | It throws for an unknown value, and writes the full URL, such as `https://schema.org/InStock` | Use a Schema.org name, such as `InStock` or `NewCondition`, and `Article`, `BlogPosting`, or `NewsArticle` |
| A price such as `19,99 $`, a wrong currency or date, or a relative image URL was written | It throws | Pass `19.99`, `EUR`, an ISO 8601 date, and an absolute URL |
| A relative `canonicalUrl`, or a `canonicalPath` without `canonicalBaseUrl`, was written | It throws | Pass the full `canonicalUrl`, or both `canonicalBaseUrl` and `canonicalPath` |
| Every page had `twitter:card` `summary_large_image` | A page without an image has `summary` | Set the `twitterCard` option to keep the large card |
| `html` had no `og:site_name`, `og:locale`, `twitter:site`, or `twitter:creator` | It has the ones that you pass in the options | Remove your own copies of these tags |
| An article had its dates and section only in the JSON-LD | It also has `article:published_time`, `article:modified_time`, and `article:section` | Remove your own copies of these tags |
| A product had its brand, price, availability, and condition only in the JSON-LD | It also has `product:*` and `og:price:*` tags, such as `product:price:amount` | Remove your own copies of these tags |
| The `condition` of an offer in `offerLanding()` was ignored | It is written as `itemCondition` | Check that it is correct |
| The image of a product or article was only in the JSON-LD | It is also the sharing image of the page | Set `imageUrl` to use another image. A product keeps its other images after it |
| `gtin`, `mpn`, and `aggregateRating` of a product were ignored | They are written, and an empty value, a blank value, or a value of a wrong type throws. A `gtin` must be a string | Check that these values are correct. Pass `(string) $gtin`, or `null` when there is no value |
| `salePrice`, `salePriceStart`, `salePriceEnd`, `itemGroupId`, `googleProductCategory`, `gender`, `isbn`, `customLabels`, and `facebookCondition` in the data of a product were ignored | They are written, and `salePrice` becomes the price of the offer in the JSON-LD. A value of a wrong type, a `salePrice` that is not lower than `price`, or a sale date without a time and an offset throws. `gender`, `isbn`, `customLabels`, `facebookCondition`, and `googleProductCategory` are checked only on a page with the product tags. `mpn` is also written as `product:mfr_part_no`, and a correct `gtin` as `product:gtin` | If your records have these names, check their values, or remove the keys. An ID must be a string |
| A key `pinterest` in the data of a product was ignored | It holds [data for Pinterest](usage/pinterest.md#more-product-data), and a wrong or unknown value in it throws | If your records have this name, remove the key |
| A title, or a value such as `sku` or `brand`, that holds only spaces, also non-breaking ones, was written or left out | It throws | Leave the key out when the value is blank |
| A relative URL of a breadcrumb or list item, such as `/mugs`, was written | It throws | Pass the full URL, such as `https://example.com/mugs` |
| A wrong item in a list, such as `null` among the `sameAs` URLs or the preserved query parameters, was accepted or raised a PHP error | It throws `SeoInvalidArgumentException` and names the item | Remove empty and wrong items before you pass the list, such as with `array_values(array_filter($urls))` |
| A list page left out an item `name` of a wrong type, and wrote a blank one | It throws | Leave the `name` out, or pass a text |
| A `salePrice` that is equal to the `price` after rounding to six decimals was written | It throws | Leave the `salePrice` out |
| The options in the place of the author, offer, or contact of a page were ignored | It throws when there are no options and the data holds an option such as `canonicalUrl` or `robots` | Pass the options as the last argument |
| An `address` of a business with only `null` parts was written, and counted as contact data | It counts as missing. A business that also has no telephone, email, or canonical URL throws | Pass a real address, `telephone`, `email`, or `canonicalUrl` |
| The options in the place of the items of a list page, such as `categoryListing($title, $text, ['canonicalUrl' => $url])`, were read as items | It throws | Pass the items third and the options fourth |
| `allowedQueryParams` did not filter a query inside `canonicalPath` or `canonicalBaseUrl` | It filters it too | Add each name that you want to keep |
| `authorPage()` checked the `name` of the author and did not write it | It adds a `ProfilePage` schema | Remove your own `ProfilePage` from `extraSchemas` |
| An empty or `null` `robots` option, or one of a wrong type, gave `index, follow`. One with only spaces left out the tag | It throws | Leave the option out to get the default |
| `canonicalBaseUrl`, `canonicalPath`, `queryParams`, or `allowedQueryParams` beside `canonicalUrl` had no effect | It throws, and so do the last two without a base URL or path | Pass `canonicalUrl` alone, or the parts without it |

## JSON-LD builders

| Before | Now | What to do |
| --- | --- | --- |
| An availability, condition, or event status could be any text | Only an enum, a Schema.org name, or its URL is accepted | Use `ItemAvailabilityEnum`, `OfferItemConditionEnum`, `EventStatusTypeEnum`, or `EventAttendanceModeEnum` |
| An unknown article or organization type became `Article` or `Organization` | It throws | Use a supported type, or `set('@type', ...)` |
| The contact page and search page builders wrote `contactPoint`, `itemListElement`, and `query` | They write these values under `mainEntity` | Change code that reads the old keys |
| `setItemReviewed('Mug')` of a review wrote a text | It writes a `Thing` with this name | Change code that reads the text |
| A list with string keys, such as `['first' => 'Mix']` for `setRecipeInstructions()`, was read as a list | It is read as one node | Use `array_values()` |
| `null`, a boolean, or an object such as `stdClass` in a list of nodes or images was written, or gave a PHP `TypeError` | It throws. Text, arrays, builders, `JsonSerializable` objects, and backed enums still work | Filter the list first |
| `SpatieSchemaAdapter` decoded HTML character references in the output of the `toScript()` of your object, so `&amp;` became `&` | The text stays as written | Pass plain text, such as `&`, not `&amp;` |
| An array without an `@type` for an image, screenshot, how-to cost, dataset license, author, publisher, main entity of a page, offer, variant, parent of a variant, or brand was written without one | It gets the usual `@type`, and a text answer of an FAQ question becomes an `Answer` | Change a test that compares the output |
| `JsonLdScriptRenderer` wrote nothing for a value that is no schema, such as an `stdClass` object, text, or `false` | It throws | Pass a builder, a schema DTO, or an array, and `null` for a schema that a page does not have |
| `setPostalAddress()` wrote blank parts, and an address with only a type when it had no part | It leaves out blank parts, and removes the address when it has no part | Nothing, unless a test compares the output |
| A breadcrumb with a blank name or URL, or two items of `BreadcrumbListDTO` with the same position, was written | It throws | Pass a name and a full URL, and give each item its own position. The last URL may be `null` |
| `BreadcrumbItemDTO::$url` was always a string | It can be `null` for the last item | Handle `null` |
| `setPrice(19.99)`, `setLowPrice()`, `setHighPrice()`, and the presets wrote a number for a number | They write a text, such as `"19.99"`. A float keeps at most six decimals | Change code that reads the price as a number, and pass prices as text |
| `setOffers([])` of a product or an `AggregateOffer` kept the old offers, and of the other types wrote `"offers":[]` | It removes the offers | Do not call it when you want to keep them |
| `addOffer()` with a list after another offer wrote a list inside the list | It adds each offer, and nothing for an empty array | Change a test that compares the output |
| `addOffer()` after `setPrice()` or another setter that writes into the offer replaced that offer | It throws `JsonLdBuildException` | Set the price on the `OfferJsonLdBuilder` that you pass to `addOffer()` |
| `setHasVariant([])` changed nothing, and `addVariant()` with a list after another variant wrote a list inside the list | `setHasVariant([])` removes the variants, and `addVariant()` adds each variant | Do not call `setHasVariant()` when you want to keep the variants |
| `WebPageSchemaDTO`, `BreadcrumbItemDTO`, `WebsiteSchemaDTO`, and `OrganizationSchemaDTO` accepted any text as a URL | They throw for a URL that is not absolute | Pass the full URL |

## Redirects and SEO overrides

| Before | Now | What to do |
| --- | --- | --- |
| `AdminRedirectCommandService` had `createManualRedirect()` next to `create()` | The method is gone | Call `create()`. It saves the status of the command, 301 by default. The old method always saved 301 |
| Creating a record again after a soft delete threw `SeoCodeAlreadyExistsException` | The old row is used again, with the same ID | Remove your workaround. A repository of your own should do the same |
| A value longer than its column reached the database | The command throws `SeoInvalidArgumentException` | Check the length in your form |
| A language ID above 4294967295, or a text that is not valid UTF-8, reached the database | The command throws `SeoInvalidArgumentException` | Convert old slugs and texts to UTF-8 first |
| `resolve()` with a path did not find a redirect that was stored under a slug | It tries the path, then the slug | Check old redirects that had no effect before |
| `SeoMetadataExporter::toJson()` threw `JsonException` for a value that JSON cannot hold | It throws `SeoInvalidArgumentException` with the path of the value | Catch the package exception |
| An import dry run counted a row that the import rejects, such as status 308, as created | It counts the row as failed | Check the errors of the dry run |
| An import wrote the soft-deleted rows of an export as active records | It counts them as skipped | Remove your own filter |
| A missing service threw `SeoConflictException` with status 409 | It throws `SeoConfigurationException` with status 500 | Change code that catches it |
| Any PDO error mode was accepted | The PDO repositories need `PDO::ERRMODE_EXCEPTION` | Remove another error mode from the connection |
| The tables compared entity IDs and slugs without case and accents, so `aB3` and `Ab3` shared one record | New tables compare case and accents too | Run the [table change](#change-the-tables), and write slugs in lower case if your URLs ignore the case |
| A blank URL from `generateEntityUrl()` gave a redirect to an empty address | The decision has no `targetUrl` | When `shouldRedirect` is `true` and `targetUrl` is `null`, send no `Location` header: answer `410` when `httpStatus` is `410`, and `404` otherwise. See [Send a redirect](usage/service-setup.md#6-send-a-redirect) |
| A target URL of a redirect such as `/new`, from `generateEntityUrl()`, was returned | `RedirectManagerService` throws `SeoInvalidArgumentException`, as `MetaGeneratorService` does | Return the full URL |
| The commands and the import accepted an entity type, ID, or slug of only non-breaking spaces | The commands throw, and the import reports an error | Pass a real value |
| `GenerateMetaTagsCommand` accepted an empty slug | It throws, as `RenderSeoPageCommand` does | Pass `null` for a page without a slug, such as the home page |
| `ResolveRedirectCommand` threw for a blank slug or path | It finds no redirect | Remove your own check |
| A connection with `PDO::CASE_UPPER` was accepted, and records were empty | The PDO repositories throw `SeoConfigurationException` | Remove this setting from the connection |
| A connection with `PDO::NULL_TO_STRING` was accepted, and every record looked deleted | The PDO repositories throw `SeoConfigurationException` | Remove this setting from the connection |
| `SeoMetadataExporter` accepted rows that the import refuses, and any key | It converts an integer ID, and throws for another wrong value or an unknown key | Pass only the columns of the table |
| `HostUrlGeneratorInterface` had `generateHomeUrl()` | The method is gone, and so are `HostEntityProviderInterface` and `HostSearchContextInterface` | Remove `implements` of the two interfaces. Your generator may keep its method |
| Every broken constraint gave `SeoCodeAlreadyExistsException` | Only a duplicate does. Other errors are a `PDOException` | Handle `PDOException` where you handle other database errors |
| A row with a missing value, or a wrong one such as status `200`, was read as `0`, an empty text, or a permanent redirect | It throws `SeoPersistenceException` | Repair rows that were changed outside the package. The message names the table, the column, and the ID of the row |
| `RedirectQueryService` and `AdminRedirectQueryService` had `listByEntity()`, and the redirect repository had `findByEntity()`. They read every redirect at once | The methods are gone | Use [`AdminRedirectListService`](usage/redirects-and-admin.md#list-the-records), which has pages. A repository of your own can keep its method |
| `SeoMetadataImporter` reported a database error as a wrong row and continued | The error stops the import and reaches you | Run the import in a transaction when you need all rows or none |

### Change the tables

A new installation has this already. For existing tables, run:

```sql
ALTER TABLE `maa_seo_overrides`
  MODIFY `entity_id` VARCHAR(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Host-provided ID. No FK.';

ALTER TABLE `maa_seo_redirects`
  MODIFY `requested_slug` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'The old or requested slug/path to redirect from',
  MODIFY `target_entity_id` VARCHAR(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Host-provided ID. No FK. Nullable if 410 Gone.';
```

The change keeps every record. A record that was found in another case is no longer
found:

- For redirects, compare your slugs with the requests in your logs first.
- For overrides, compare `entity_id` with the ID that your application passes. A UUID that
  is saved in upper case and read in lower case, for example, needs an `UPDATE`.

## Sitemaps and robots.txt

| Before | Now | What to do |
| --- | --- | --- |
| A sitemap file with no entry was written | It throws | Skip the file |
| A sitemap file with more than 50,000 entries or 52,428,800 bytes was written | It throws | [Split the URLs](usage/sitemaps.md#more-than-50000-urls) |
| An unknown array key, such as `lastMod`, was ignored | It throws and lists the keys | Use the correct name, such as `lastmod` |
| A text that is not valid UTF-8, or that has a control character, was written and made the file unreadable | It throws and names the entry | Clean the text first |
| `mailto:`, `ftp:`, and other URLs were accepted | Only absolute HTTP and HTTPS URLs are accepted | Remove the other URLs |
| The `loc` of a page or sitemap file with a fragment, such as `/shoes#size`, was written | It throws | List the page once, without the fragment |
| A `Sitemap` URL of robots.txt with a fragment was written | It throws | Remove the part from `#` on |
| A sitemap URL was written with a character that a URL may not hold, such as `[` in `?f[]=1` | It is percent-encoded. Unicode spaces and invisible characters at the ends of a sitemap URL, and of other URLs, are removed | Change a test that compares the exact XML or text |
| Video keys such as `rating`, `platforms`, `tags`, or `uploader` in a raw array were ignored | They are written, and a wrong value throws | Check their values, or remove the keys |
| The URL of a page with 2,048 characters or more, once encoded, was written | It throws | Shorten the URL, or leave the page out |
| More than 1,000 images of one page were written | It throws | Keep the 1,000 that matter most |
| `priority` was rounded to one decimal | It is written as given | Round it yourself if you need to |
| Image and news elements had another order, such as `image:title` before `image:caption` | They follow the order of Google's schemas | Change a test that compares the exact XML |
| A `crawlDelay` of `INF` or `NAN` was written | It throws | Use a number |
| A space in a robots.txt path was written as it is | It is written as `%20` | Change a test that compares the exact text |
| A `#` in a robots.txt path was written as it is, and crawlers read the rest of the path as a comment | It is written as `%23`, so the rule is narrower | Check what the rule should block |
| A video with a `duration` above 28800 seconds or a `description` above 2,048 characters was written | It throws | Shorten the description, and leave the duration out |
| A news language with a country, such as `en-US`, was written | It throws | Use `en`. Only `zh-cn` and `zh-tw` have a country |
| A robots.txt rule without paths also got the rules of the next group | It has an empty `Disallow:`, so its crawler may read everything | Give the rule its own paths, or name several crawlers with `additionalUserAgents` |
| The JSON of `RobotsRuleDTO` and `RobotsTxtDTO` had names such as `userAgent` | It has names such as `user_agent` | Change code that reads or stores this JSON |
| A robots.txt path such as `admin` was written | It throws, because no crawler matches it | Write `/admin` |

## Validation

| Before | Now | What to do |
| --- | --- | --- |
| An unknown option was ignored | It throws and lists the options | Use the correct name |
| Title and description lengths were counted in bytes | They are counted in characters, so Arabic text no longer looks too long, and a short text can now be too short | Check the limits that you set |
| `none` or `all` beside a rule that conflicts with it, such as `none, index`, had no issue | It gives a warning, and the score is lower | Keep one of the two rules |
| A sitemap image without a `loc`, or with a relative or `data:` one, had no issue from the Google check | It is reported | Pass an absolute image URL |
| A sitemap URL outside the location of its sitemap had no issue without that evidence | It is reported when nothing shows that you may submit it from there | Move the sitemap, or pass the `sitemaps.cross_submission_authority` evidence |
| A video URL that was the page URL in another form had no issue | It is reported | Give the video its own URL |
| A page with a wrong price, date, robots rule, or relative image could get a score of 100 | The problem is reported, and the score is lower | Fix the page. Check the limits that you set in CI |
| A page of `FluentSeoBuilder` without social values had no social issues | A missing image or description is reported | Add an image and a description |
| An SVG sharing image, a very small one, or an unknown `twitter:card` had no issue | Each one is a warning, and the score is lower | Use a JPG or PNG image of 1200 x 630 pixels, and a known card |
| `index` or `follow` in the `googlebot` tag, beside `noindex` or `nofollow` in the general tag, had no issue | It gives the warning `googlebot_rule_without_effect` | Remove the rule from the general tag, or from the `googlebot` tag |
| A raw space in a path of robots.txt had no issue | It is the error `robots_rfc9309_path_space_unencoded` | Write `%20` |
| `max-snippet:abc`, `og:locale` as `ar-EG`, and blank JSON-LD text, such as an empty `name`, had no issue | Each one is a warning. An empty price or currency is an error | Correct the value, or leave it out |
| A JSON-LD schema without `@context` had no issue | It is an error, and a context that is not Schema.org is a warning | Add `'@context' => 'https://schema.org'`. The builders and presets write it |
| A Unix timestamp as a JSON-LD date had no issue outside an offer | It is an error | Use `date(DATE_ATOM, $timestamp)` |
| A nested JSON-LD node without `@type` was an error | It is a warning, because Google shows some without it. A page can now be valid with one | Add the type. It is still an error for a schema of its own, and for a node in a property that is known to hold only text, such as `price` |
| Validating a `SeoHeadHtmlDTO` reported a missing title | It throws, because the object holds only HTML | Pass the builder, preset result, or payload |

The validators of Google, hreflang, and robots rules also report more problems
than before. The [changelog](../../CHANGELOG.md) names the new codes.

## Error codes

| Before | Now | What to do |
| --- | --- | --- |
| A wrong value or URL often had the code `SeoErrorCode::INVALID_EMPTY_FIELD` (1001) | It has `INVALID_VALUE` (1005) or `INVALID_URL` (1004) | Change code that compares `getCode()` |

## Google transports

- Both services throw for a wrong request before they call your transport, for
  example a URL outside the Search Console property, or a wrong account name.
- A Merchant Center name with `%`, `?`, `#`, or `\` is also refused. Encode
  the product ID as the [Merchant Center guide](usage/merchant-center.md) shows.
- `isRetryable()` of a transport exception returns `true` for status 429 and 503.
- The classes that you pass to the services have new names and namespaces, so
  change them in your transports and calls:

  | Before, in `DTO` | Now, in `Criteria` |
  | --- | --- |
  | `SearchConsoleInspectionRequestDTO` | `SearchConsoleInspectionCriteria` |
  | `MerchantCenterProductRequestDTO` | `MerchantCenterProductCriteria` |
  | `MerchantCenterAggregateRequestDTO` | `MerchantCenterAggregateCriteria` |

- The JSON of the result DTOs has names such as `product_name`, not
  `productName`. Change code that reads or stores this JSON.
