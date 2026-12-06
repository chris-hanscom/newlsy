# Contributing to Newsly

Bug reports, documentation improvements and focused code contributions are welcome.

## Getting started

Fork the repository, clone your fork, and create a descriptive branch. Copy the contents of `src/` into `wp-content/plugins/newsly/` on a disposable WordPress development or staging site with the block editor and Jetpack Newsletter enabled. Enable Jetpack Stats when working on analytics. Do not use a production subscriber list for development or testing.

## Code changes

- Follow WordPress coding conventions and the existing PHP namespace and JavaScript organization.
- Maintain the declared PHP 7.4 minimum and WordPress 6.8 minimum unless a compatibility change is discussed.
- Use WordPress capabilities, nonces, sanitization, escaping and prepared SQL where appropriate.
- Keep changes focused and explain any behavior changes or dependencies.
- Do not include credentials, subscriber information, site exports or private data in commits or screenshots.

## Verification checklist

Run `php -l` on each PHP file and `node --check` on each JavaScript file in `src/`. These checks are also performed by the GitHub Actions workflow. Syntax checks are not a substitute for integration testing.

On a test site:

- Activate Newsly and create, edit, duplicate and trash a newsletter draft.
- Insert an issue template, article cards and campaign tags; save and reopen the draft.
- Review pre-send warnings, preview email and use a controlled Jetpack test send.
- Publish with subscriber sending disabled and compare the homepage, article listings, pagination, search, feeds, sitemaps and admin Posts list against a normal post.
- Confirm the newsletter permalink works and requests noindex.
- Confirm analytics and report links behave with and without Jetpack Stats or required permissions.
- Confirm the editor's Back to Newsly link returns to the workspace.

## Pull requests

Describe the issue, the solution, how it was tested, and any limitations. Include screenshots for UI changes when appropriate. By submitting a contribution, you agree that it may be distributed under the project's GPL-2.0-or-later license and confirm you have the right to submit it.
