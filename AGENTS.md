# AGENTS.md

Guidance for coding agents working on CodeIgniter 3 Extended (CIE).

## Project Overview

- CodeIgniter 3 Extended is a community-maintained fork of CodeIgniter 3. It is
  **not** the official CodeIgniter distribution.
- Framework code lives in `system/`. The skeleton application lives in
  `application/`.
- Tests live in `tests/` and use PHPUnit with vfsStream.
- The user guide source lives in `user_guide_src/` and is built with Hugo.
- Use "CodeIgniter Extended" or "CIE" for project branding. Preserve upstream,
  historical, and legal references to "CodeIgniter" and EllisLab where they are
  intentional.
- Do not reintroduce a DCO requirement.
- Security reports go through GitHub private vulnerability reporting, not public
  issues.

## Compatibility

- Supported PHP range: **5.3.7 through 8.1** (8.1 recommended). Do not claim or
  assume support for PHP 8.2+ without testing and updating project docs/CI.
- Framework code must remain compatible with PHP 5.3.7. Avoid newer syntax or
  features unless guarded with a fallback or version check.
- Follow the existing CodeIgniter style and the PHP Style Guide at
  `user_guide_src/content/general/styleguide.html`.
- `.editorconfig` requires UTF-8, LF line endings, a final newline, and tabs for
  indentation.
- Release archives do not include `vendor/`. Do not add runtime Composer
  dependencies to the framework.

## Tests

Install development dependencies from the repository root:

```bash
composer install --no-interaction --prefer-dist --no-progress
```

The Composer scripts patch vfsStream for PHPUnit compatibility. Run the full
core and database suite with:

```bash
vendor/bin/phpunit --colors=always --configuration tests/travis/sqlite.phpunit.xml
```

- `tests/travis/sqlite.phpunit.xml` includes the database tests with
  `DB_DRIVER=sqlite`.
- `tests/phpunit.xml` omits the database suite.
- Other database configurations live in `tests/travis/`.
- Always add or update unit tests for every new feature and bug fix. Place
  tests under `tests/codeigniter/` and match the existing structure and
  naming. Bug fixes should include a regression test when possible.
  Do not submit behavior changes without relevant tests.
- Tests may skip when optional extensions or binaries (such as `php-cgi`, GD,
  mbstring, or database extensions) are unavailable. Do not weaken tests just to
  hide environment-related skips.
- The Docker test images are documented in `tests/docker/README.md` and cover
  PHP 5.3–8.1. They are test-only images, not production environments.

## Documentation

- The user guide is HTML pages under `user_guide_src/content/` with YAML front
  matter. Navigation is configured in `user_guide_src/data/navigation.yaml`.
- New pages need front matter, section wrappers with unique IDs, a navigation
  entry, and updated `prev`/`next` links on neighboring pages as appropriate.
- When changing behavior, configuration, or public APIs, update the relevant
  user guide pages and add a changelog entry where appropriate.
- Preserve existing guide URLs and search behavior unless the task explicitly
  requires changing them.
- Build the guide with Hugo (the workflows pin **0.173.0**):

```bash
hugo --source user_guide_src --destination user_guide_src/build/html --cleanDestinationDir
```

- Do not commit `user_guide_src/build/`.
- The `Check User Guide` workflow verifies the Hugo build plus local links and
  anchors. Keep links valid and anchors present.

## CI and Releases

- `.github/workflows/tests.yml` runs PHPUnit on PRs and pushes to `main` across
  PHP 5.3–8.1. It ignores docs-only paths to save CI minutes.
- `.github/workflows/docs.yml` builds the user guide and checks local links and
  anchors for PRs affecting the guide.
- `.github/workflows/release.yml` builds releases from `X.Y.Z` tags. The tag must
  match `CI_VERSION` in `system/core/CodeIgniter.php`, and the release package
  includes the built user guide plus root files listed in its copy command.
- CI runs on free public-repository minutes. Keep workflows lightweight: use
  path filters, concurrency cancellation, least-privilege permissions, and
  `coverage: none` unless coverage is needed.
- If root release files are renamed or added, update the release packaging copy
  list and any relevant workflow path filters.
- Do not push commits, create tags, or publish releases unless explicitly asked.
- Only commit when requested. Before committing, run relevant checks and
  `git diff --check`.
