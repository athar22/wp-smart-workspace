/**
 * React dashboard bundle entrypoint (optional build).
 *
 * npm install && npm run build
 */
import { createElement, render } from '@wordpress/element';

function DashboardApp() {
	return createElement(
		'div',
		{ className: 'wpsmart-react-dashboard' },
		createElement(
			'p',
			null,
			'React shell loaded — extend with @wordpress/components data views.'
		)
	);
}

const mount = document.getElementById('wpsmart-admin-dashboard');

if (mount) {
	render(createElement(DashboardApp), mount);
}
