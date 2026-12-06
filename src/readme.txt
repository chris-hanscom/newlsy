=== Newsly ===
Requires at least: 6.8
Requires PHP: 7.4
Stable tag: 2.2.1
License: GPL-2.0-or-later

Write, test, and publish unlisted newsletters using Jetpack Newsletter.

== Installation ==

1. In WP Admin, go to Plugins → Add New Plugin → Upload Plugin.
2. Upload newsly-2.2.1.zip. For an existing Newsly installation, choose Replace current with uploaded.
3. Activate Newsly and confirm that Jetpack Newsletter is active on your connected site.

== Write and send ==

1. Open Newsly → Add Newsletter. The new post has “Hide from website listings and Posts” selected in Newsletter Tools. Save your draft as usual.
2. Open Jetpack’s Newsletter sidebar (the paper airplane). Use Preview email or Send test email to check the issue.
3. In Jetpack’s pre-publish panel, verify “Send this post to subscribers” and the audience. Publish when ready. Jetpack handles the send using your existing subscription settings.
4. Find the issue again under Newsly. To flag an existing post, use Newsletter Tools in the block editor and save the change. Flagging a previously published post does not trigger a new send.

== Compose and review ==

Open Newsletter Tools in the block editor:

* Issue template: On an empty issue, insert From the Articles for an opening note, article section, and sign-off.
* Add articles: Search published articles, select several, and set their order before inserting. Cards use editable WordPress blocks with the article title, featured image when available, and a short excerpt. Choose Insert link only for a plain link.
* Pre-send checks: Review the Jetpack email format, unfinished template text, missing links or images, and More blocks. The checks also appear in WordPress's pre-publish panel. Links are checked for a destination and usable format. Use Jetpack's test send to check how the issue renders.
* Campaign tags: Enter a campaign and choose Tag article links to apply UTM tags to same-site links inserted by Newsly. Apply the tags again after adding more articles. Save the issue to keep the tags.

To reuse an issue, find it on the Newsly screen and choose Duplicate as draft. The copy starts with the source content, excerpt, featured image, and article categories and tags. It starts as a fresh draft with its own publish date and campaign tags can be applied for the new issue.

== Analytics ==

Open Newsly → Analytics to compare published issues. The main Newsly list also shows the same metrics on each published issue if you have permission to view Jetpack Stats.

Views are Jetpack page views for the issue over the last 30 days. Sent, unique opens, and unique clicks are totals from Jetpack's recent email summary. Open rate and click rate divide the corresponding unique count by emails sent. A dash means the figure is unavailable. For older issues and details such as individual link clicks, use the Jetpack report link. Site analytics can also attribute visits from links that you tagged in the editor.

Use the editor’s Back to Newsly button to return to the newsletter list.

== Where newsletters appear ==

Flagged posts are excluded from WordPress post listings, including standard post-listing blocks used on article pages and the homepage, site search, built-in feeds, the standard sitemap, and the ordinary Posts admin list. Jetpack sitemap and related-post filters are also supported. The individual permalink stays accessible and asks search engines not to index it. WordPress.com Reader is managed by WordPress.com.

To verify on your site, publish a sample with Jetpack sending turned off on a test copy. Check your article listings, their next page, the homepage, and your feeds as a logged-out visitor. Compare against a normal post and confirm the sample appears in the Newsly menu. Clear your page or CDN cache if it still serves a prior version of the listings.
