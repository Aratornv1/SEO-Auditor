# SEO Auditor (`seo-checker`)

A command line SEO auditor for web pages, written in plain PHP.

## Requirements

- PHP 8.4 or newer
- `dom` and `mbstring` extensions
- `curl` extension (recommended; PHP streams are used without it)
- Composer 2

## Installation

### In a project

```bash
composer require aratornv1/seo-checker
```

Check the installation:

```bash
vendor/bin/seo-check --help
```

On Windows Command Prompt use `vendor\bin\seo-check --help`.

### Globally

```bash
composer global require aratornv1/seo-checker
seo-check --help
```

If the `seo-check` command is not found, add Composer's global `bin` directory to your `PATH`. This command prints its location:

```bash
composer global config bin-dir --absolute
```

### From source

```bash
git clone https://github.com/Aratornv1/SEO-Auditor.git
cd SEO-Auditor
composer install
php bin/seo-check --help
```

## Updating and removing

```bash
composer update aratornv1/seo-checker
composer remove aratornv1/seo-checker
```

For a global installation, put `global` after `composer`, for example `composer global update aratornv1/seo-checker`.

## Documentation

Usage, options, rules and architecture are described in the [full documentation](docs/DOCUMENTATION.md).

## License

MIT
