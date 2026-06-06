/**
 * Fallback dashboard shell using wp-api-fetch (no React bundle required).
 */
(function () {
	'use strict';

	const root = document.getElementById('wpsmart-admin-dashboard');
	if (!root || typeof window.wp === 'undefined' || !window.wp.apiFetch) {
		return;
	}

	const apiFetch = window.wp.apiFetch;
	const config = window.wpsmartWorkspace || {};

	apiFetch.use(apiFetch.createNonceMiddleware(config.nonce));

	root.innerHTML =
		'<div class="wpsmart-dashboard__loading">' +
		'<p>Loading workspace intelligence…</p>' +
		'</div>';

	Promise.all([
		apiFetch({ path: '/wp-smart/v1/dashboard/stats' }),
		apiFetch({
			path: '/wp-smart/v1/tasks?per_page=8&page=1',
		}),
	])
		.then(function (responses) {
			const stats = responses[0];
			const tasks = responses[1];

			const status = stats.task_status || {};
			const rows = Array.isArray(tasks)
				? tasks
						.map(function (task) {
							return (
								'<tr>' +
								'<td>' +
								escapeHtml(task.title || '') +
								'</td>' +
								'<td>' +
								escapeHtml(task.status || '') +
								'</td>' +
								'<td>' +
								escapeHtml(task.priority || '') +
								'</td>' +
								'<td>' +
								escapeHtml(String(task.assigned_user || 0)) +
								'</td>' +
								'</tr>'
							);
						})
						.join('')
				: '';

			root.innerHTML =
				'<div class="wpsmart-dashboard">' +
				'<div class="wpsmart-dashboard__kpis">' +
				kpi('Projects', stats.projects) +
				kpi('Tasks', stats.tasks) +
				kpi('Todo', status.todo) +
				kpi('In progress', status.in_progress) +
				kpi('Review', status.review) +
				kpi('Done', status.done) +
				'</div>' +
				'<h2>Quick tasks</h2>' +
				'<table class="widefat striped">' +
				'<thead><tr><th>Title</th><th>Status</th><th>Priority</th><th>Assignee</th></tr></thead>' +
				'<tbody>' +
				(rows || '<tr><td colspan="4">No tasks found.</td></tr>') +
				'</tbody>' +
				'</table>' +
				'</div>';
		})
		.catch(function () {
			root.innerHTML =
				'<div class="notice notice-error"><p>Unable to load workspace data. Verify REST permissions.</p></div>';
		});

	function kpi(label, value) {
		return (
			'<div class="wpsmart-kpi"><span class="wpsmart-kpi__label">' +
			escapeHtml(label) +
			'</span><strong class="wpsmart-kpi__value">' +
			escapeHtml(String(value ?? 0)) +
			'</strong></div>'
		);
	}

	function escapeHtml(text) {
		const div = document.createElement('div');
		div.appendChild(document.createTextNode(text));
		return div.innerHTML;
	}
})();
