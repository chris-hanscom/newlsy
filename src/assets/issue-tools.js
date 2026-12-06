(function (wp) {
	'use strict';

	const { createBlock, serialize } = wp.blocks;
	const { __ } = wp.i18n;
	const domain = 'newsly';
	const templateText = {
		opening: __('Write a short note to your readers.', domain),
		articles: __('Insert your article cards here.', domain),
		closing: __('Add a closing link or sign-off.', domain),
	};

	function fragment(html) {
		const template = document.createElement('template');
		template.innerHTML = html || '';
		return template.content;
	}

	function plainText(html) {
		const content = fragment(html);
		content.querySelectorAll('script, style').forEach((node) => node.remove());
		return (content.textContent || '').replace(/\s+/g, ' ').trim();
	}

	function escapeText(text) {
		const node = document.createElement('span');
		node.textContent = text;
		return node.innerHTML;
	}

	function linkedText(url, text) {
		const link = document.createElement('a');
		link.setAttribute('href', url);
		link.textContent = text;
		return link.outerHTML;
	}

	function articleTitle(post) {
		return plainText(post.title?.rendered) || __('Untitled post', domain);
	}

	function articleSummary(post) {
		const summary = plainText(post.excerpt?.rendered).replace(/\s+(?:Read more|Continue reading)\s*[….]*$/i, '');
		const characters = Array.from(summary);
		if (characters.length <= 180) {
			return summary;
		}
		const start = characters.slice(0, 179).join('');
		return (start.lastIndexOf(' ') > 125 ? start.slice(0, start.lastIndexOf(' ')) : start) + '…';
	}

	function webUrl(value, base) {
		try {
			const url = new URL(value, base);
			return ['https:', 'http:'].includes(url.protocol) && !url.username && !url.password ? url : null;
		} catch {
			return null;
		}
	}

	function articleCard(post) {
		const blocks = [];
		const media = post._embedded?.['wp:featuredmedia']?.[0];
		const medium = media?.media_details?.sizes?.medium_large;
		const imageUrl = webUrl(medium?.source_url || media?.source_url);
		if (imageUrl) {
			blocks.push(createBlock('core/image', {
				id: Number(media.id) || undefined,
				url: imageUrl.href,
				alt: media.alt_text || '',
				sizeSlug: medium?.source_url ? 'medium_large' : 'full',
				linkDestination: 'none',
			}));
		}
		blocks.push(createBlock('core/heading', { level: 3, content: linkedText(post.link, articleTitle(post)) }));
		const summary = articleSummary(post);
		if (summary) {
			blocks.push(createBlock('core/paragraph', { content: escapeText(summary) }));
		}
		return createBlock('core/group', { className: 'newsly-article-card' }, blocks);
	}

	function articleLink(post) {
		return createBlock('core/paragraph', {
			className: 'newsly-article-link',
			content: linkedText(post.link, articleTitle(post)),
		});
	}

	function issueTemplate() {
		return [
			createBlock('core/paragraph', { content: escapeText(templateText.opening) }),
			createBlock('core/heading', { level: 2, content: escapeText(__('From the Articles', domain)) }),
			createBlock('core/paragraph', { className: 'newsly-article-placeholder', content: escapeText(templateText.articles) }),
			createBlock('core/paragraph', { content: escapeText(templateText.closing) }),
		];
	}

	function campaignSlug(title) {
		return title.normalize('NFKD').toLowerCase().replace(/\p{M}+/gu, '')
			.replace(/[^\p{L}\p{N}]+/gu, '-').replace(/^-+|-+$/g, '').slice(0, 80).replace(/-+$/, '');
	}

	function trackingInfo(href, base) {
		if (!href || href.startsWith('#')) {
			return null;
		}
		const url = webUrl(href, base);
		if (!url || url.origin !== new URL(base).origin) {
			return null;
		}
		const campaign = url.searchParams.get('utm_campaign');
		const newsly = url.searchParams.get('utm_source') === 'newsly' && url.searchParams.get('utm_medium') === 'email' && Boolean(campaign);
		const tagged = Array.from(url.searchParams.keys()).some((key) => key.toLowerCase().startsWith('utm_'));
		return { url, campaign, newsly, tagged };
	}

	function articleAnchors(blocks, inArticle, visit) {
		for (const block of blocks) {
			const classes = (block.attributes.className || '').split(/\s+/);
			const managed = inArticle || classes.includes('newsly-article-card') || classes.includes('newsly-article-link');
			const content = String(block.attributes.content || '');
			if (managed && content.includes('<a')) {
				const template = document.createElement('template');
				template.innerHTML = content;
				const anchors = Array.from(template.content.querySelectorAll('a[href]'));
				visit(block, template, anchors);
			}
			articleAnchors(block.innerBlocks, managed, visit);
		}
	}

	function trackingReport(blocks, base) {
		const report = { links: 0, tracked: 0, otherCampaigns: 0, campaigns: [] };
		const campaigns = new Set();
		articleAnchors(blocks, false, (block, template, anchors) => {
			for (const anchor of anchors) {
				const info = trackingInfo(anchor.getAttribute('href'), base);
				if (!info) {
					continue;
				}
				report.links++;
				if (info.newsly) {
					report.tracked++;
					campaigns.add(info.campaign);
				} else if (info.tagged) {
					report.otherCampaigns++;
				}
			}
		});
		report.campaigns = Array.from(campaigns);
		return report;
	}

	function trackingUpdates(blocks, base, campaign) {
		const updates = {};
		articleAnchors(blocks, false, (block, template, anchors) => {
			let changed = false;
			for (const anchor of anchors) {
				const info = trackingInfo(anchor.getAttribute('href'), base);
				if (!info || (campaign ? info.tagged && !info.newsly : !info.newsly)) {
					continue;
				}
				const { url } = info;
				if (campaign) {
					if (info.newsly && info.campaign === campaign) {
						continue;
					}
					url.searchParams.set('utm_source', 'newsly');
					url.searchParams.set('utm_medium', 'email');
					url.searchParams.set('utm_campaign', campaign);
				} else {
					for (const key of ['utm_source', 'utm_medium', 'utm_campaign']) {
						url.searchParams.delete(key);
					}
				}
				anchor.setAttribute('href', url.href);
				changed = true;
			}
			if (changed) {
				updates[block.clientId] = { content: wp.richText.RichTextData?.fromHTMLString(template.innerHTML) || template.innerHTML };
			}
		});
		return updates;
	}

	function usableLink(value, siteUrl) {
		const href = (value || '').trim();
		return href !== '#' && Boolean(href) && (/^(?:mailto|tel):\S+$/i.test(href) || Boolean(webUrl(href, siteUrl)));
	}

	function someBlock(blocks, predicate) {
		return blocks.some((block) => predicate(block) || someBlock(block.innerBlocks, predicate));
	}

	function inspectIssue(blocks, siteUrl) {
		const serialized = serialize(blocks);
		const html = fragment(serialized);
		const body = plainText(serialized);
		return {
			empty: !body && !html.querySelector('img[src], embed, iframe, video, audio')
				&& !someBlock(blocks, (block) => block.name === 'core/embed' && Boolean(block.attributes.url)),
			placeholder: Object.values(templateText).some((placeholder) => body.includes(placeholder)),
			badLink: Array.from(html.querySelectorAll('a, .wp-block-button__link')).some((link) => !usableLink(link.getAttribute('href'), siteUrl))
				|| Array.from(html.querySelectorAll('.wp-block-button')).some((button) => !button.querySelector('a[href]')),
			emptyImage: someBlock(blocks, (block) => block.name === 'core/image' && !block.attributes.url)
				|| Array.from(html.querySelectorAll('img')).some((image) => !(image.getAttribute('src') || '').trim() || !webUrl(image.getAttribute('src'), siteUrl)),
			more: someBlock(blocks, (block) => block.name === 'core/more'),
		};
	}

	window.newslyIssueTools = {
		articleTitle, articleSummary, articleCard, articleLink, issueTemplate, campaignSlug, trackingReport, trackingUpdates, inspectIssue, webUrl,
	};
})(window.wp);
