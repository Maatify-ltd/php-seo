# AI crawlers

[Back to the usage guide](../USAGE_GUIDE.md)

Choose whether ChatGPT, Perplexity, Claude, Gemini, and Apple may show your pages in their answers, and whether they may train AI models with
them. These are two choices, because most of these companies use a separate name for each.

For Copilot, see the [Bing guide](bing.md#choose-how-ai-uses-your-pages). For Meta AI, see [the crawlers of Meta](robots.md#the-crawlers-of-meta).

## The names

| Company | Search and answers | Training | A page that a user asks for |
|---|---|---|---|
| [OpenAI](https://developers.openai.com/api/docs/bots) (ChatGPT) | `OAI-SearchBot` | `GPTBot` | `ChatGPT-User` |
| [Perplexity](https://docs.perplexity.ai/guides/bots) | `PerplexityBot` | No name: it says that `PerplexityBot` is not used for training | `Perplexity-User` |
| [Anthropic](https://support.claude.com/en/articles/8896518-does-anthropic-crawl-data-from-the-web-and-how-can-site-owners-block-the-crawler) (Claude) | `Claude-SearchBot` | `ClaudeBot` | `Claude-User` |
| [Google](https://developers.google.com/search/docs/fundamentals/gen-ai-controls) | `Googlebot` for Google Search | `Google-Extended`, also for the answers of Gemini | |
| [Apple](https://support.apple.com/en-us/119829) (Siri, Spotlight, Safari) | `Applebot` | `Applebot-Extended` | |

`Google-Extended` and `Applebot-Extended` are only names for robots.txt. No crawler visits you with them, and blocking them does not change your
place in the search results of Google or Apple.

## Stay in the answers, but not in the training

```php
use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;
use Maatify\Seo\Robots\Mapper\RobotsTxtRenderer;

$robotsTxt = new RobotsTxtDTO(
    rules: [
        new RobotsRuleDTO(userAgent: '*', disallow: ['/admin/']),
        new RobotsRuleDTO(
            userAgent: 'GPTBot',
            disallow: ['/'],
            additionalUserAgents: ['ClaudeBot', 'Google-Extended', 'Applebot-Extended'],
        ),
    ],
);

echo (new RobotsTxtRenderer())->render($robotsTxt);
```

[`ai-crawlers.php`](../../../examples/ai-crawlers.php) runs this code and prints:

```text
User-agent: *
Disallow: /admin/

User-agent: GPTBot
User-agent: ClaudeBot
User-agent: Google-Extended
User-agent: Applebot-Extended
Disallow: /
```

- **Gemini:** `Google-Extended` also keeps your pages out of the answers of Gemini. There is no separate name for its training.
- **To block the answers too:** add the names of the second column, but not `Googlebot` or `Applebot`. Blocking those two also removes you from
  the normal search of Google and Apple.
- **Block only a folder:** a crawler follows only the group with its own name, so repeat in it the paths of the `*` group.
- **Apple:** when robots.txt names `Googlebot` but not `Applebot`, `Applebot` follows the group of `Googlebot`.
- **Subdomains:** each one needs its own robots.txt.
- **Time:** OpenAI and Perplexity say that a change can take about 24 hours.

A shared name for all companies, `__usage_ai-training`, is new. Microsoft follows it from February 1, 2027, and Google
[plans to support it](https://developers.google.com/crawling/docs/google-extended) in early 2027. Until each company follows it, keep the names
above. The [Bing guide](bing.md#the-whole-site) shows how to write it.

## Private pages

robots.txt does not protect a page. OpenAI says that its rules may not apply to `ChatGPT-User`, and Perplexity says that `Perplexity-User`
generally ignores them, because a user asked for the page. Put private pages behind a login.

## Google Search

The answers in Google Search, AI Overviews and AI Mode, do not follow `Google-Extended`. You have two other ways:

- **The whole site:** the generative AI setting of Search Console. It does not change your normal results.
- **One page:** `nosnippet`, or `max-snippet` with a small number. It also removes or shortens the text of your normal result.

## Apple

`nosnippet` keeps a page out of the web answers of Apple, and it can still be a search result:

```php
use Maatify\Seo\Page\Builder\FluentSeoBuilder;

$seo = (new FluentSeoBuilder())
    ->title('A report')
    ->crawlerRobots('applebot', 'nosnippet'); // <meta name="applebot" content="nosnippet">
```

For a paid article, `setIsAccessibleForFree(false)` on the [article schema](json-ld.md#paid-articles) also keeps it out of the AI answers of Apple.
Apple reads this value for the whole page, not the paid parts in `setHasPart()`.

## What you do not need

Google [says](https://developers.google.com/search/docs/appearance/ai-features) that its AI answers need no `llms.txt` and no special structured
data. A page must be in Google Search and allowed to have a snippet.

## Check who visits you

Anyone can send a request with the name of a crawler. To be sure, compare the address with the list of the company:
[GPTBot](https://openai.com/gptbot.json), [OAI-SearchBot](https://openai.com/searchbot.json),
[ChatGPT-User](https://openai.com/chatgpt-user.json), [PerplexityBot](https://www.perplexity.ai/perplexitybot.json),
[Perplexity-User](https://www.perplexity.ai/perplexity-user.json), [Claude](https://claude.com/crawling/bots.json),
[Google](https://developers.google.com/static/crawling/ipranges/common-crawlers.json), and [Apple](http://search.developer.apple.com/applebot.json).

This page follows the documentation of these companies on December 28, 2026. It was not tested with their services.
