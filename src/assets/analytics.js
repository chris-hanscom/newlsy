(function (wp) {
	'use strict';

	const table = document.getElementById('newsly-analytics-table');
	const status = document.getElementById('newsly-stats-status');
	const rows = Array.from(table?.querySelectorAll('[data-newsly-issue]') || []);
	if (!status || !rows.length) {
		return;
	}

	const { __ } = wp.i18n;
	const domain = 'newsly';
	const number = new Intl.NumberFormat();
	const percent = new Intl.NumberFormat(undefined, { style: 'percent', maximumFractionDigits: 1 });
	const query = new URLSearchParams();
	rows.forEach((row) => query.append('ids[]', row.dataset.newslyIssue));

	async function load(kind, metricNames) {
		const result = await wp.apiFetch({ path: '/newsly/v1/analytics/' + kind + '?' + query.toString() })
			.catch(() => ({ state: 'unavailable', issues: {} }));
		let missing = false;
		for (const row of rows) {
			const issue = result.issues?.[row.dataset.newslyIssue];
			for (const metric of metricNames) {
				const cell = row.querySelector('[data-newsly-metric="' + metric + '"]');
				const value = issue?.[metric];
				if (cell && typeof value === 'number' && Number.isFinite(value)) {
					cell.textContent = (metric.endsWith('_rate') ? percent : number).format(value);
				} else if (cell) {
					cell.setAttribute('aria-label', __('No figure available', domain));
					cell.title = result.state !== 'ready'
						? __('Jetpack data unavailable', domain)
						: __('No figure was returned for this issue', domain);
					missing ||= metric === 'sent' || metric === 'views';
				}
			}
		}
		return { state: result.state, missing };
	}

	status.textContent = __('Loading Jetpack stats…', domain);
	Promise.all([load('views', ['views']), load('email', ['sent', 'opens', 'open_rate', 'clicks', 'click_rate'])])
		.then(([views, email]) => {
			if (views.state === 'inactive' && email.state === 'inactive') {
				status.textContent = __('Activate Jetpack Stats to load newsletter analytics.', domain);
				return;
			}
			if ([views.state, email.state].includes('disconnected')) {
				status.textContent = __('Connect Jetpack to WordPress.com to load newsletter analytics.', domain);
				return;
			}
			const messages = [];
			if (views.state !== 'ready') {
				messages.push(__('Website views are temporarily unavailable.', domain));
			} else if (views.missing) {
				messages.push(__('Jetpack has no view count for some of these issues.', domain));
			}
			if (email.state !== 'ready') {
				messages.push(__('Email stats are temporarily unavailable.', domain));
			} else if (email.missing) {
				messages.push(__('Some issues are outside Jetpack’s recent email summary or have no recorded send. Open the issue’s Jetpack report for details.', domain));
			}
			status.textContent = messages.join(' ');
		});
})(window.wp);
