# SEO Auditor (`seo-checker`)

[![CI](https://github.com/Aratornv1/SEO-Auditor/actions/workflows/ci.yml/badge.svg)](https://github.com/Aratornv1/SEO-Auditor/actions/workflows/ci.yml)

A console SEO auditor for web pages, written in plain PHP. The package downloads a page's HTML by URL, runs it through 10 independent rules, and prints a clear report in the terminal.

The architecture is extensible through the **Strategy** pattern: every check is a separate class implementing `RuleInterface`. Adding a new check doesn't require changing the core.

## Requirements

- PHP `^8.5`
- `dom` and `mbstring` extensions
- `curl` extension (recommended; PHP streams are used without it)
- Composer 2

## Installation

```bash
git clone https://github.com/Aratornv1/SEO-Auditor.git
cd SEO-Auditor
composer install
```

### Using it as a local package in another project

Add a `path` repository to the target project's `composer.json`:

```json
{
  "repositories": [
    { "type": "path", "url": "../SEO-Auditor" }
  ],
  "require": {
    "aratornv1/seo-checker": "*@dev"
  }
}
```

Then run `composer update aratornv1/seo-checker`. Composer creates a symlink to the package, and the command becomes available as `vendor/bin/seo-check`.

## Usage

```bash
php bin/seo-check https://example.com
```

On Linux/macOS the file is executable, so you can also run it as `./bin/seo-check https://example.com`. The scheme is optional: `seo-check example.com` automatically becomes `https://example.com`. One address is checked per run: a second URL causes an error. To pass an address that starts with `-`, put `--` before it. Addresses with credentials (`https://user:password@host`) are rejected, so a password never ends up in a report or a CI log.

Text taken from a page or a server is made safe to print: the terminal report replaces control and text-direction characters with a space, JSON output escapes them, and long URLs and attribute values quoted in messages are shortened with `…`.

| Option | Purpose |
|--------|---------|
| `--max-size=N` | Reject pages larger than N megabytes (default `2`, maximum `8`, fractional values such as `0.5` are allowed). The `--max-size 3` form also works |
| `--format=F` | Output format: `text` (default, the report below) or `json` (one JSON object, see below). The `--format json` form also works |
| `--strict` | Treat warnings as failures: exit code `1` if any rule returns `warning` or `error`. Useful in CI that should allow zero findings |
| `--extra-rules` | Also run the optional rules (see [Optional rules](#optional-rules)) after the standard ten |
| `--no-emoji` | Use text markers `[ OK ] [WARN] [FAIL]` instead of icons |
| `--no-color` | Disable ANSI colors (they are disabled anyway when the output is not a terminal or `NO_COLOR` is set) |
| `-h`, `--help` | Show help |

Exit codes: `0` — no errors (warnings are allowed), `1` — at least one `error` (or a `warning` with `--strict`), `2` — incorrect usage or the page could not be downloaded, `3` — an unexpected internal error (reported as `Unexpected error: ...`). This is convenient for CI.

Example report for a page with problems:

```
SEO audit: http://127.0.0.1:8099/bad.html

 ⚠️  Title              Title is too short (4 characters, recommended 30–60)
 ⚠️  Meta description   The meta description tag is missing
 ⚠️  H1                 Found 2 <h1> tags, there should be only one
 ⚠️  Heading hierarchy  Skipped heading levels: h2 → h4
 ❌ Image alt          Images without an alt attribute: 2 of 3
 ⚠️  Canonical          The <link rel="canonical"> tag is missing
 ❌ Robots meta        The page is blocked from indexing (noindex in meta robots)
 ❌ Viewport           The viewport meta tag is missing (the page is not mobile friendly)
 ⚠️  Open Graph         Open Graph is not set up (no og:title, og:description, og:image)
 ⚠️  HTML lang          The lang attribute on <html> is missing or empty

Summary: 0 ✅ · 7 ⚠️ · 3 ❌
```

Statuses: ✅ `success` — all good, ⚠️ `warning` — worth improving, ❌ `error` — a serious problem.

### JSON output

`--format=json` prints one JSON object on a single line, convenient for CI and scripts:

```bash
php bin/seo-check --format=json example.com | jq '.results[] | select(.status == "error")'
```

```json
{"url":"https://example.com","results":[{"rule":"Title","status":"warning","message":"Title is too short (4 characters, recommended 30–60)"}, ...]}
```

If the page cannot be downloaded, stdout still contains JSON: `{"url":"https://example.com","error":"..."}`. An unexpected internal error during the audit uses the same shape. The exit codes are the same as in text mode. Argument errors (unknown option, bad value) use the same shape with an empty `url`. Plain text on stderr is used only for an unexpected error that happens outside the audit or while the JSON output is being written.

## Architecture

Every class has a single responsibility, and each folder is one layer:

```
bin/seo-check        entry point: autoloader, terminal setup, help text
src/
├── Interfaces/      all contracts: RuleInterface, HtmlProviderInterface, TransportInterface, ViewInterface
├── Models/          data objects: Outcome, Status, AuditReport, StatusSummary, OutputFormat, ByteSize, ViewportSettings, CliOptions, HttpResponse, ExitCode
├── Exception/       FetchException, UsageException
├── Validation/      checks of input: UrlValidator, ResponseValidator, SizeLimitValidator, DocumentLimitValidator, OptionValidator
├── View/            all rendering: ConsoleView (terminal), JsonView (--format=json), ViewFactory
└── Services/        the logic
    ├── Analyzer.php        core: addRule(), HTML loading, running the rules
    ├── XPathFactory.php    HTML → DOMXPath
    ├── Cli/                one command line run: Cli, ArgumentParser, ParsedArguments, AnalyzerFactory, ExitCodeResolver, OutOfMemoryGuard
    ├── Http/               PageFetcherFactory, PageFetcher, CurlTransport, StreamTransport, Charset, CharsetDetector, HttpHeaders
    ├── Parsing/            read data from the DOM or an attribute, without judging it
    ├── Rules/              one class per check, plus the DefaultRules and ExtraRules sets
    └── Support/            small shared helpers: Text, OutputSanitizer, Url, ExampleList, LengthCheck, XPathHelper
```

- Parsers collect data (links, directives, words), and rules only decide whether it is a `success`, `warning` or `error`.
- Views only format. Both implement `ViewInterface`, so a new output format is a new class plus one line in `ViewFactory`.
- `PageFetcher` coordinates a download: `UrlValidator`, the `TransportInterface` it receives in the constructor (**Strategy**: `CurlTransport` or `StreamTransport`), `ResponseValidator`, then `Charset`. A new transport is a new `TransportInterface` class. `PageFetcherFactory` builds a ready fetcher and picks the transport: cURL when the extension is loaded and PHP streams otherwise. The transport settings (timeout, user agent, size limit, maximum redirects) are constructor arguments of the transport.
- `RuleInterface::check(DOMXPath $xpath): Outcome` returns a typed `Outcome` (a `Status` and a message). The `Analyzer` returns a copy with the rule name set (`withRuleName()`).
- `Analyzer::addRule(RuleInterface $rule)` registers a rule. `Analyzer::analyze($url)` returns an `AuditReport`: the URL and the results in registration order.
- The core doesn't know any specific rule, so new rules are added without changing it (Open/Closed).
- A failure in one rule (an exception or a wrong return type) is turned into a result with the `error` status, and the remaining rules keep running. If `getName()` itself fails, the result is named after the rule class.
- `Analyzer` depends on abstractions (`HtmlProviderInterface`), so tests don't need a network (Dependency Inversion).

### Using it as a library

```php
use Aratornv1\SeoChecker\Services\Analyzer;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Services\Http\PageFetcherFactory;
use Aratornv1\SeoChecker\Services\Rules\DefaultRules;
use Aratornv1\SeoChecker\Services\Rules\TitleRule;

// Picks cURL, or PHP streams if the curl extension is not installed.
$analyzer = new Analyzer((new PageFetcherFactory())->create(ByteSize::default()));

// Either only the rules you need, with your own thresholds:
$analyzer->addRule(new TitleRule(minLength: 20, maxLength: 70));

// Or the whole default set:
// foreach (DefaultRules::create() as $rule) { $analyzer->addRule($rule); }

foreach ($analyzer->analyze('https://example.com')->results as $result) {
    echo "{$result->ruleName}: {$result->status->value} — {$result->message}\n";
}
```

### Adding your own rule

```php
namespace App\Seo;

use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\Outcome;
use DOMXPath;

final class AuthorMetaRule implements RuleInterface
{
    public function getName(): string
    {
        return 'Author meta';
    }

    public function check(DOMXPath $xpath): Outcome
    {
        $found = $xpath->query('//meta[@name="author"]')->length > 0;

        return $found
            ? Outcome::success('Author is specified')
            : Outcome::warning('The author meta tag is missing');
    }
}
```

Then register it: `$analyzer->addRule(new AuthorMetaRule());`. `Outcome::success/warning/error` are named constructors for the status, so the rule only writes the message. A rule that returns anything other than an `Outcome` (or throws) is reported as an `error` result and the other rules keep running.

## The 10 SEO metrics and why they matter

| # | Rule | What it checks | Why it matters |
|---|------|----------------|----------------|
| 1 | `TitleRule` | `<title>` in `<head>`: present, single, 30–60 characters long | One of the strongest ranking signals and the snippet headline in search results. An overly long title gets truncated, and one that is too short doesn't convey the topic. Missing or empty — `error`. |
| 2 | `MetaDescriptionRule` | `meta description`: present, single, 70–160 characters long | Doesn't affect ranking directly, but shapes the snippet text and the click-through rate from the results page. |
| 3 | `H1Rule` | Exactly one non-empty `<h1>` (an image with `alt` inside also counts as text) | Marks the page's main topic for search engines and screen readers. No `h1` — `error`, several — `warning`. |
| 4 | `HeadingHierarchyRule` | Headings without skipped levels (`h2` → `h4`) | A logical structure helps crawlers understand the content and improves accessibility. Going back up to a higher level (`h4` → `h2`) is not an error. |
| 5 | `ImageAltRule` | Every `<img>` has an `alt` attribute | `alt` text is indexed for image search and is needed by screen readers. An empty `alt=""` is acceptable for decorative images. If half or more of the images lack `alt` — `error`, otherwise `warning`. |
| 6 | `CanonicalRule` | `<link rel="canonical">` in `<head>`: present, single, absolute URL (search engines ignore it in `<body>`); matches `og:url` if one is set | Points to the primary version of the page and prevents duplicate-content problems (parameters, UTM, www/non-www). If the same page is named by different addresses, there is no main link: several different canonicals or an empty `href` — `error` (the message lists the addresses), `canonical` and `og:url` pointing to different addresses — `warning`. Host case, a trailing `/`, a `#fragment`, and the default port are not treated as differences. |
| 7 | `RobotsMetaRule` | No `noindex` (or `none`) in `meta robots` / `googlebot` | An accidentally left `noindex` removes the page from the index entirely, and it is one of the costliest SEO mistakes. `nofollow` gives a `warning`. |
| 8 | `ViewportRule` | `<meta name="viewport">` with `width=device-width` | Google indexes sites mobile-first, and without a viewport the page is considered not adapted for mobile. Disabling zoom (`user-scalable=no`) is a `warning` because of accessibility. |
| 9 | `OpenGraphRule` | `og:title`, `og:description`, `og:image` (absolute URL) are present | Controls how the link looks on social networks and in messengers, which increases clicks and shares. |
| 10 | `HtmlLangRule` | `lang` attribute on `<html>` with a valid value | Helps determine the content's language and region, and is also needed by screen readers and browser translators. |

All rules work only with the page's DOM, without extra HTTP requests.

### Optional rules

Two more rules are available but are not part of the standard ten. The CLI runs them with `--extra-rules`; in code, register `ExtraRules::create()` next to `DefaultRules::create()`.

| Rule | What it checks | Why it matters |
|------|----------------|----------------|
| `MixedContentRule` | Resources loaded over `http://`: scripts, stylesheets, frames (`error`) and images, video, audio, `srcset` (`warning`). Links (`<a href>`) are not resources and are not checked | On an HTTPS page browsers block insecure scripts and styles, which breaks the page, and warn about insecure images. Rules see only the DOM, not the page URL, so any `http://` resource is reported |
| `WordCountRule` | At least 300 words of visible text in `<body>` (configurable: `new WordCountRule(minWords: 500)`). Text in `<script>`, `<style>`, `<noscript>` and `<template>` is not counted | Pages with very little text ("thin content") rarely rank well, because search engines have nothing to understand the topic from |

## How a page is loaded

`PageFetcher` (with `CurlTransport` or `StreamTransport`) fetches the HTML by URL and returns it already in UTF-8:

- only `http` and `https` are supported; redirects (up to 5) are followed, and a redirect to `file://` or `ftp://` is forbidden;
- the total time limit per request is 10 s (the same for cURL and for the PHP streams fallback);
- the response must be an HTML page: `text/html` and `application/xhtml+xml` are accepted, while SVG, RSS/Atom, and other XML types are rejected with an explanation (a missing `Content-Type` is allowed);
- the status must be 2xx, while 4xx, 5xx, and an unfinished redirect produce a clear error;
- the encoding is detected from the BOM, the `Content-Type` header, and the `<meta charset>` tag, so sites in `windows-1251`, `KOI8-R`, and `ISO-8859-x` are read correctly. Only text encodings are accepted: a declared `BASE64`, `UUENCODE` or similar value is ignored, as is a `utf-16`/`utf-32` claim made only in `<meta>`, and a page that is empty after decoding is reported as an empty response.

## Limitations

- **Page size.** A response larger than 2 MB (configurable via `--max-size` or the `maxSize` argument of `PageFetcherFactory::create()`, for example `(new PageFetcherFactory())->create(ByteSize::fromMegabytes(5))`) is rejected. Memory use depends on how dense the markup is. For a page made of many small elements the process peaked at about 41 MB for 0.7 MB of HTML, 136 MB for 4.8 MB and 211 MB for 8 MB (measured on Windows with PHP 8.5), most of it outside the PHP `memory_limit`. Pages that are mostly text need less. The limit keeps the worst case under control.
- **Parsing limits.** `Analyzer` rejects a page over 24 MB of HTML (after conversion to UTF-8), a page with more than 1,000,000 `<` and `=` characters in total, and a page three times larger than the free PHP memory. This applies to library use too; pass your own `DocumentLimitValidator` to change the size and markup limits. The markup limit keeps the memory of the parsed tree, which `memory_limit` does not fully count, within a few hundred megabytes; it is not a hard guarantee.
- **Running out of memory.** The command line accepts at most 8 MB for `--max-size`; the library accepts any size. If PHP still runs out of memory, the command reports it (as JSON with `--format=json`) and exits with code 3. This does not help when the operating system kills the process.
- The HTML served by the server is analyzed. Pages rendered by client-side JavaScript may show false errors (for example, a missing `<h1>`).
- `RobotsMetaRule` reads only `<meta name="robots">` and `<meta name="googlebot">`. Directives for other bots (`bingbot`, `googlebot-news`) are not taken into account.
- Indexing directives from the `X-Robots-Tag` HTTP header are not visible from the HTML, so only `<meta>` is checked.
- The rules don't evaluate content quality, speed, or external links.
- **No SSRF protection.** Any HTTP(S) address is requested, including loopback, private network and cloud metadata addresses, and a public page can redirect to one. This is intended for auditing local sites from the command line. Do not pass addresses from untrusted users to the package, for example in a web service, without your own network restrictions.
- Redirects from `https://` to `http://` are followed, and the report shows the address you entered, not the final one.
- Without the `curl` extension the time limit does not cover redirects and response headers as a whole: a server that sends headers slowly can keep a request open longer than the limit.

## Tests

```bash
composer install      # includes PHPUnit, PHP_CodeSniffer and PHPStan
composer test         # tests only (or: php vendor/bin/phpunit)
composer lint         # PSR-12 code style (phpcs.xml.dist)
composer analyse      # PHPStan static analysis, level 10 (phpstan.neon.dist)
composer check        # all of the above
```

GitHub Actions runs the tests on PHP 8.5–8.6 and the style and static analysis checks on every push to `main` and on every pull request (`.github/workflows/ci.yml`).

The tests cover every rule (edge cases, letter case, Cyrillic), the core, the report, encoding detection, CLI argument parsing, a full audit on reference pages, and the fetcher (redirects, limits, timeouts, encodings). For the page fetchers, a local built-in PHP server is started automatically, so no internet is needed.

### Note for Windows

PHP for Windows doesn't ship a root certificate bundle, so cURL can't verify HTTPS. In that case `CurlTransport` uses the Windows system certificate store. Certificate verification is not disabled.

## License

MIT
