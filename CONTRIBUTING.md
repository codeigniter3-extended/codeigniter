# Contributing to CodeIgniter Extended

CodeIgniter Extended (CIE) is a community-maintained fork of CodeIgniter 3.
Contributions of code, documentation, bug reports, and issue triage are welcome
from everyone.

The full contributing guide is part of the user guide:

- [Support](user_guide_src/content/contributing/support.html)
- [Security](user_guide_src/content/contributing/security.html)
- [Tips for a Good Issue Report](user_guide_src/content/contributing/tips.html)
- [Contributing Code](user_guide_src/content/contributing/code.html)
- [Writing CodeIgniter Extended Documentation](user_guide_src/content/documentation/_index.html)

## Support and Issues

CodeIgniter Extended is not the official CodeIgniter distribution. Please use
the [CodeIgniter Extended issue tracker](https://github.com/codeigniter3-extended/codeigniter/issues)
for questions and bug reports about this project rather than upstream
CodeIgniter channels.

Before opening an issue:

- Search existing issues to avoid duplicates.
- Check the [Change Log](user_guide_src/content/changelog.html) and
  [releases](https://github.com/codeigniter3-extended/codeigniter/releases)
  to see whether the problem is already fixed.
- Include your CodeIgniter Extended version, PHP version, steps to reproduce
  the problem, expected and actual behavior, and any error messages or stack
  traces.
- Report one issue per report.

## Security

Please do not report security vulnerabilities through public issues. Report
them privately using GitHub's
[private vulnerability reporting](https://github.com/codeigniter3-extended/codeigniter/security/advisories/new)
form, with enough detail to reproduce and assess the issue.

## Contributing Code

1. Fork the [repository](https://github.com/codeigniter3-extended/codeigniter)
   on GitHub.
2. Create a new branch in your fork for the change.
3. Follow the [PHP Style Guide](user_guide_src/content/general/styleguide.html)
   and remain compatible with PHP 5.3.7 through 8.2.
4. Add or update tests under `tests/` and run them with PHPUnit before opening
   a pull request. Include a regression test when fixing a bug if possible.
5. Commit and push your branch, then open a pull request. Keep the branch
   focused on one patch so it is easier to review and merge.

If your change affects behavior, configuration, or public APIs, update the
user guide and add an entry to the [Change Log](user_guide_src/content/changelog.html)
where appropriate.

## Contributing Documentation

The user guide is built with Hugo 0.173.0 and lives under `user_guide_src/`.
Content pages are HTML files under `user_guide_src/content/`, with YAML front
matter for the title, breadcrumbs, and previous/next links. Sidebar navigation
is configured in `user_guide_src/data/navigation.yaml`.

Build the guide locally from the repository root:

```bash
hugo --source user_guide_src --destination user_guide_src/build/html
```

Alternatively, run `make html` from the `user_guide_src/` directory. See
[Writing CodeIgniter Extended Documentation](user_guide_src/content/documentation/_index.html)
for page structure, navigation registration, and markup conventions.

## AI-Assisted Contributions

Contributions prepared with the help of AI tools are welcome under the same
standards as any other contribution. Contributors remain responsible for
reviewing and understanding everything they submit, following project coding
and compatibility conventions, and running relevant tests before opening a pull
request. Do not submit unreviewed generated output. Coding agents should follow
[AGENTS.md](AGENTS.md).
