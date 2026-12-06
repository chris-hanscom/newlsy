(function (wp, tools, config) {
	'use strict';

	const { createElement: el, Fragment, useEffect, useMemo, useState } = wp.element;
	const { Button, CheckboxControl, Dashicon, PanelBody, SearchControl, Spinner, TextControl } = wp.components;
	const { __, _n, sprintf } = wp.i18n;
	const domain = 'newsly';
	const siteUrl = config.siteUrl;
	const sidebarIcon = el(Dashicon, { icon: 'email-alt2', 'aria-hidden': true });
	const EditorBackButton = wp.editPost?.__experimentalMainDashboardButton;

	function ArticlePicker() {
		const [search, setSearch] = useState('');
		const [results, setResults] = useState([]);
		const [picked, setPicked] = useState([]);
		const [loading, setLoading] = useState(true);
		const [error, setError] = useState(false);
		const { insertBlocks, replaceBlock } = wp.data.useDispatch('core/block-editor');
		const { createSuccessNotice, createWarningNotice } = wp.data.useDispatch('core/notices');

		useEffect(function () {
			const controller = new AbortController();
			setLoading(true);
			setError(false);
			const timer = window.setTimeout(async function () {
				const query = new URLSearchParams({
					status: 'publish', per_page: '8', _embed: 'wp:featuredmedia',
					_fields: 'id,link,title,excerpt,_links,_embedded',
				});
				if (search.trim()) {
					query.set('search', search.trim());
				}
				try {
					const posts = await wp.apiFetch({ path: '/wp/v2/posts?' + query.toString(), signal: controller.signal });
					if (!controller.signal.aborted) {
						setResults(posts.filter((post) => tools.webUrl(post.link)));
					}
				} catch {
					if (!controller.signal.aborted) {
						setError(true);
					}
				} finally {
					if (!controller.signal.aborted) {
						setLoading(false);
					}
				}
			}, 250);
			return function () {
				window.clearTimeout(timer);
				controller.abort();
			};
		}, [search]);

		function move(index, offset) {
			setPicked((current) => {
				const copy = current.slice();
				[copy[index], copy[index + offset]] = [copy[index + offset], copy[index]];
				return copy;
			});
		}

		function insertCards() {
			const cards = picked.map(tools.articleCard);
			const rootBlocks = wp.data.select('core/block-editor').getBlocks();
			const placeholder = rootBlocks.find((block) => block.attributes.className === 'newsly-article-placeholder');
			if (placeholder) {
				replaceBlock(placeholder.clientId, cards);
			} else {
				insertBlocks(cards, rootBlocks.length);
			}
			const currentBlocks = wp.data.select('core/block-editor').getBlocks();
			if (!cards.every((card) => currentBlocks.some((block) => block.clientId === card.clientId))) {
				createWarningNotice(__('The editor could not insert the cards here.', domain), { type: 'snackbar' });
				return;
			}
			setPicked([]);
			createSuccessNotice(__('Article cards added.', domain), { type: 'snackbar' });
		}

		return el(
			PanelBody, { title: __('Add articles', domain), initialOpen: false },
			el(SearchControl, {
				label: __('Search published posts', domain), value: search, onChange: setSearch,
				placeholder: __('Search published posts', domain),
			}),
			loading && el('div', { role: 'status', 'aria-label': __('Loading posts', domain) }, el(Spinner)),
			!loading && error && el('p', { role: 'alert' }, __('Could not load posts. Change the search to retry.', domain)),
			!loading && !error && results.length === 0 && el('p', null, __('No matching posts.', domain)),
			!loading && !error && results.length > 0 && el(
				'ul', null,
				results.map(function (post) {
					const title = tools.articleTitle(post);
					return el('li', { key: post.id },
						el(CheckboxControl, {
							label: title, checked: picked.some((item) => item.id === post.id),
							onChange: (checked) => setPicked((current) => checked ? [...current, post] : current.filter((item) => item.id !== post.id)),
						}),
						el(Button, {
							variant: 'link',
							'aria-label': sprintf(__('Insert link to %s', domain), title),
							onClick: () => insertBlocks(tools.articleLink(post)),
						}, __('Insert link only', domain))
					);
				})
			),
			picked.length > 0 && el(Fragment, null,
				el('h3', null, __('Selected articles', domain)),
				el('ol', null, picked.map((post, index) => {
					const title = tools.articleTitle(post);
					return el('li', { key: post.id },
						el('span', null, title),
						el('div', null,
							el(Button, { size: 'small', icon: 'arrow-up-alt2', label: sprintf(__('Move %s up', domain), title), disabled: index === 0, onClick: () => move(index, -1) }),
							el(Button, { size: 'small', icon: 'arrow-down-alt2', label: sprintf(__('Move %s down', domain), title), disabled: index === picked.length - 1, onClick: () => move(index, 1) }),
							el(Button, { size: 'small', icon: 'no-alt', label: sprintf(__('Remove %s', domain), title), onClick: () => setPicked((current) => current.filter((item) => item.id !== post.id)) })
						)
					);
				})),
				el(Button, { variant: 'primary', onClick: insertCards }, __('Insert article cards', domain))
			)
		);
	}

	function Templates({ blocks }) {
		const { insertBlocks, replaceBlocks } = wp.data.useDispatch('core/block-editor');
		const hasContent = blocks.length > 0 && !(blocks.length === 1 && blocks[0].name === 'core/paragraph' && !String(blocks[0].attributes.content || '').trim());
		return el(
			PanelBody, { title: __('Issue template', domain), initialOpen: false },
			el('p', null, __('Start with an opening note, an article section, and a sign-off.', domain)),
			el(Button, {
				variant: 'secondary', disabled: hasContent,
				onClick: () => blocks.length ? replaceBlocks([blocks[0].clientId], tools.issueTemplate()) : insertBlocks(tools.issueTemplate(), 0),
			}, __('Use From the Articles template', domain)),
			hasContent && el('p', null, __('The template is available when the issue body is empty.', domain))
		);
	}

	function CampaignTags({ blocks, title, id }) {
		const [name, setName] = useState(null);
		const [feedback, setFeedback] = useState('');
		const report = useMemo(() => tools.trackingReport(blocks, siteUrl), [blocks]);
		const { updateBlockAttributes } = wp.data.useDispatch('core/block-editor');
		const defaultCampaign = report.campaigns.length === 1 ? report.campaigns[0] : tools.campaignSlug(title) || 'issue-' + id;
		const campaign = tools.campaignSlug(name ?? defaultCampaign);

		function update(newCampaign) {
			const updates = tools.trackingUpdates(blocks, siteUrl, newCampaign);
			const ids = Object.keys(updates);
			if (ids.length) {
				updateBlockAttributes(ids, updates, { uniqueByBlock: true });
				setFeedback(newCampaign ? __('Campaign tags applied. Save the issue to keep them.', domain) : __('Newsly tags removed. Save the issue to keep the change.', domain));
			} else {
				setFeedback(__('The links already match this selection.', domain));
			}
		}

		return el(
			PanelBody, { title: __('Campaign tags', domain), initialOpen: false },
			el('p', null, sprintf(
				_n('%1$d of %2$d article link has a Newsly campaign tag.', '%1$d of %2$d article links have Newsly campaign tags.', report.links, domain),
				report.tracked, report.links
			)),
			report.campaigns.length > 0 && el('p', null, sprintf(__('Campaigns in this issue: %s', domain), report.campaigns.join(', '))),
			report.otherCampaigns > 0 && el('p', null, __('Links with tags from another campaign keep their existing tags.', domain)),
			el(TextControl, {
				label: __('Campaign name', domain), value: name ?? defaultCampaign,
				onChange: (value) => { setName(value); setFeedback(''); },
				help: __('Your site analytics can use these tags to attribute visits to an issue.', domain),
			}),
			el('div', null,
				el(Button, { variant: 'secondary', disabled: !campaign || report.links === report.otherCampaigns, onClick: () => update(campaign) }, __('Tag article links', domain)),
				report.tracked > 0 && el(Button, { variant: 'tertiary', onClick: () => update('') }, __('Remove Newsly tags', domain))
			),
			el('p', { role: 'status' }, feedback)
		);
	}

	function IssueChecks({ issue, settings }) {
		const checks = useMemo(() => tools.inspectIssue(issue.blocks, siteUrl), [issue.blocks]);
		const warnings = [];
		if (!issue.title.trim()) warnings.push(__('Add a title for the email subject.', domain));
		if (checks.empty) warnings.push(__('Add some newsletter content.', domain));
		if (checks.placeholder) warnings.push(__('Replace the remaining template instructions.', domain));
		if (checks.badLink) warnings.push(__('Review links with missing or invalid destinations.', domain));
		if (checks.emptyImage) warnings.push(__('Review image blocks with missing or invalid image URLs.', domain));
		if (settings?.featuredImage && !issue.featuredImage) warnings.push(__('Jetpack includes featured images. Set one in the post settings if you want a header image.', domain));
		if (settings?.emailFormat === 'excerpt') warnings.push(__('Jetpack is set to Excerpt. The email may show only a teaser, even if the full issue is in the editor.', domain));
		if (checks.more) warnings.push(__('A More block can cut the email at that point. Check the Jetpack preview.', domain));

		return el(Fragment, null,
			settings?.emailFormat && el('p', null,
				settings.emailFormat === 'excerpt' ? __('Jetpack email format: Excerpt', domain) : __('Jetpack email format: Full text', domain)
			),
			settings && !settings.newsletterActive && el('p', null, __('Jetpack Newsletter is inactive on this site.', domain)),
			!settings && el('p', null, __('Check the email format in Jetpack Newsletter Settings.', domain)),
			!warnings.length && el('p', null, __('No content issues found in these checks.', domain)),
			warnings.length > 0 && el('ul', { style: { listStyle: 'disc', paddingInlineStart: '1.2em' } },
				warnings.map((warning) => el('li', { key: warning }, warning))
			),
			el('p', null, __('Use Jetpack’s Preview email and Send test email to check the issue before sending.', domain))
		);
	}

	function NewsletterSidebar() {
		const issue = wp.data.useSelect(function (select) {
			const editor = select('core/editor');
			const meta = editor.getEditedPostAttribute('meta') || {};
			return {
				flagged: Boolean(meta._nlw_newsletter),
				id: editor.getCurrentPostId(),
				title: editor.getEditedPostAttribute('title') || '',
				featuredImage: editor.getEditedPostAttribute('featured_media'),
				prePublish: editor.isPublishSidebarOpened?.(),
				blocks: select('core/block-editor').getBlocks(),
			};
		}, []);
		const { editPost } = wp.data.useDispatch('core/editor');
		const [settings, setSettings] = useState(null);

		useEffect(function () {
			if (!issue.flagged || !issue.id) {
				return;
			}
			const controller = new AbortController();
			const refresh = () => wp.apiFetch({ path: '/newsly/v1/email-settings/' + issue.id, signal: controller.signal })
				.then((value) => { if (!controller.signal.aborted) setSettings(value); })
				.catch(() => { if (!controller.signal.aborted) setSettings(null); });
			refresh();
			window.addEventListener('focus', refresh);
			return () => {
				controller.abort();
				window.removeEventListener('focus', refresh);
			};
		}, [issue.flagged, issue.id, issue.prePublish]);

		return el(Fragment, null,
			issue.flagged && EditorBackButton && el(EditorBackButton, null,
				el(Button, {
					href: config.newsletterList,
					icon: wp.i18n.isRTL() ? 'arrow-right-alt2' : 'arrow-left-alt2',
					label: __('Back to Newsly', domain),
					showTooltip: true,
					tooltipPosition: 'bottom',
					size: 'compact',
				})
			),
			el(wp.editor.PluginSidebar,
				{ name: 'newsletter-tools', title: __('Newsletter Tools', domain), icon: sidebarIcon },
				el(PanelBody, { title: __('Newsletter visibility', domain), initialOpen: true },
					el(CheckboxControl, {
						label: __('Hide from website listings and Posts', domain), checked: issue.flagged,
						onChange: (value) => editPost({ meta: { _nlw_newsletter: value } }),
						help: __('Manage hidden posts under Newsly. The direct post link still works.', domain),
					})
				),
				issue.flagged && el(Fragment, null,
					el(Templates, { blocks: issue.blocks }),
					el(ArticlePicker),
					el(PanelBody, { title: __('Pre-send checks', domain), initialOpen: false }, el(IssueChecks, { issue, settings })),
					el(CampaignTags, { blocks: issue.blocks, title: issue.title, id: issue.id })
				)
			),
			issue.flagged && el(wp.editor.PluginPrePublishPanel,
				{ title: __('Newsly pre-send checks', domain), initialOpen: true },
				el(IssueChecks, { issue, settings })
			)
		);
	}

	wp.plugins.registerPlugin('newsletter-workspace', { render: NewsletterSidebar, icon: sidebarIcon });
})(window.wp, window.newslyIssueTools, window.newslyEditorSettings);
