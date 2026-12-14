# Contributing to exp_ip_login

Thank you for helping. This guide covers how to propose changes so they can be merged quickly and keep working
for years.

## Before you start

- For a bug, open an issue with the version, the PHP version, the proxy setup and the steps.
- For a behavior change or a new setting, open an issue first: settings, the link format and the console
  commands are public interface.
- Security problems: never in an issue, see [SECURITY.md](SECURITY.md).

## Working on the code

```bash
git clone https://github.com/se7enxweb/exp_ip_login.git
cd exp_ip_login
php tests/run.php
for f in $(find . -name '*.php'); do php -l "$f"; done
```

Then install your clone on a test site (Composer `path` repository or a symlink into `extension/`) and go through
a sign-in by address (a range with only your test machine's address), a signed link and a sign-out.

## Rules of the code

- PHP 7.4 syntax as the floor (no `match`, no constructor promotion, no union types, no nullsafe operator); no
  function deprecated in the newest PHP. Lint with 7.4 and the newest release.
- The link format (`expiplogin-v1`) never changes meaning; a new format gets a new version string.
- Nothing kept in a static between requests that depends on the visitor (persistent PHP workers).
- Templates: no `<style>` blocks and no `style` attributes; admin pages use the shared admin components and
  tokens, the public pages the `--expiplogin-*` custom properties, light and dark.
- Every visible string through `i18n( 'extension/exp_ip_login' )`.
- A new check of addresses, links or Referer hosts comes with tests in `tests/run.php`.

## Commits and pull requests

Commit titles start with `Added:`, `Updated:`, `Removed:` or `Renamed:` and say what changed and why. One topic per
pull request; the tests pass on PHP 7.4 and the newest PHP.
