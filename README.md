# Newsly

**A dedicated newsletter workspace for WordPress and Jetpack Newsletter.**

[![Version](https://img.shields.io/badge/version-2.2.1-blue)](CHANGELOG.md) [![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)](LICENSE)

Newsly lets you compose, test and publish newsletters through Jetpack while keeping newsletter issues separate from ordinary website post listings. It uses standard WordPress posts and the block editor, so you can work with familiar publishing tools and your existing Jetpack subscriber settings.

## Features

- Dedicated Newsly admin workspace and newsletter list, with draft duplication and a return-to-workspace link in the editor.
- Newsletter Tools sidebar with an issue template, reusable section pattern and article search, selection and ordering.
- Editable article cards with titles, excerpts and featured images when available, or simple article links.
- Pre-send checks for unfinished template text, links, images, More blocks and Jetpack email settings.
- Campaign tracking tags (UTM) for same-site article links inserted through Newsly.
- Unlisted newsletter posts excluded from standard post listings, search, feeds, sitemaps and the ordinary Posts admin list.
- Jetpack Stats integration showing 30-day views, sends, unique opens, unique clicks, open rate and click rate when available.

## Requirements

| Component | Requirement |
| --- | --- |
| WordPress | 6.8 or newer (declared minimum) |
| PHP | 7.4 or newer (declared minimum) |
| Editor | WordPress block editor |
| Email delivery | Active Jetpack Newsletter on a connected site |
| Analytics | Jetpack Stats and appropriate permissions |

Compatibility with every theme, hosting environment and Jetpack version is not guaranteed. Test on a staging site before sending real newsletters.

## Installation

1. Download the installable `newsly-<version>.zip` from the latest release under **Releases** on the repository page. Do not use GitHub’s automatically generated Source code ZIP.
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**.
3. Upload the ZIP, install and activate Newsly.
4. Confirm Jetpack Newsletter is active and configured on your site.

For an existing Newsly installation, back up your site and select **Replace current with uploaded** when installing the updated ZIP.

## Write and send a newsletter

1. Go to **Newsly → Add Newsletter**. The draft is flagged to hide it from ordinary website listings and Posts.
2. Open **Newsletter Tools** in the block editor. Compose the issue, add articles and review pre-send checks.
3. Open Jetpack's Newsletter sidebar (paper airplane). Preview the email or send a test email using Jetpack.
4. In the Jetpack pre-publish panel, confirm the send option and audience before publishing.
5. Return to Newsly to manage the issue or review available analytics.

Newsly does not operate a separate mailing service or manage subscriber lists. Jetpack handles email delivery and subscription settings. Newsly reads Jetpack email-format settings for its checks; it does not force full-text delivery or override the configured featured-image behavior. Flagging an already published post does not initiate another send.

## Visibility and privacy

Unlisted does not mean private. Published newsletter permalinks remain accessible and request `noindex`. Newsly filters standard WordPress queries and supported Jetpack sitemap and related-post hooks, but custom queries, third-party plugins, caching and the WordPress.com Reader may behave differently. Verify visibility on your own site before relying on it. Do not publish confidential content using the unlisted flag as an access-control mechanism.

Newsly stores its newsletter flag in WordPress post metadata and uses existing posts, content and Jetpack services. Its analytics integration requests existing Jetpack statistics using site configuration and authorized WordPress requests. It does not introduce a separate subscriber database.

## Analytics

Use **Newsly → Analytics** or the main newsletter list. Views cover the previous 30 days; email metrics come from Jetpack's recent email summary (up to 100 issues). Rates divide unique opens or clicks by sends. A dash means a metric is unavailable. Use the Jetpack report link for additional details and older issues. Availability depends on permissions, connectivity and compatible Jetpack Stats interfaces.

## Development

The plugin is written in PHP and JavaScript and uses WordPress APIs and editor packages. There is no required package installation or compilation step for the supplied source files.

```text
src/
├── newsly.php
├── includes/
│   ├── admin.php
│   ├── analytics.php
│   ├── reporting.php
│   └── visibility.php
├── assets/
│   ├── analytics.js
│   ├── editor.js
│   └── issue-tools.js
└── readme.txt
```

### Building and releasing

The plugin source lives in `src/`. For local WordPress development, copy the contents of `src/` into `wp-content/plugins/newsly/`.

To build locally, run `python3 scripts/build-release.py v2.2.1` from the repository root (use the current version). The installable ZIP is written to `build/`, which is ignored by Git.

To publish a release, update the version in `src/newsly.php` (both the plugin header and `VERSION` constant), `src/readme.txt` (Stable tag and version references), and the changelog and README version badge. Commit and push, then create and push a matching tag such as `v2.2.2`. GitHub Actions validates the code, packages it as `newsly/<plugin files>` and publishes the ZIP as a release asset. Check the Actions tab for the result. No committed ZIP or `dist/` folder is needed.

See [CONTRIBUTING.md](CONTRIBUTING.md) for development and testing guidance and [CHANGELOG.md](CHANGELOG.md) for release information. Report reproducible issues through GitHub Issues. For security concerns, see [SECURITY.md](SECURITY.md).

## License

Newsly is licensed under the GNU General Public License, version 2 or (at your option) any later version, consistent with its plugin header. See [LICENSE](LICENSE) for the GPLv2 text.

Newsly is an independent plugin and is not an official WordPress, Jetpack or Automattic product.
