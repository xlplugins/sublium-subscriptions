/**
 * External dependencies
 */
import { Component } from '@wordpress/element';
// import PropTypes from 'prop-types';
import { partial } from 'lodash';
import { getHistory } from '../../packages/navigation';

/**
 * Use `Link` to create a link to another resource. It accepts a type to automatically
 * create wp-admin links, fk links, wc-admin links, and external links.
 */
class Link extends Component {
	// @todo Investigate further if we can use <Link /> directly.
	// With React Router 5+, <RouterLink /> cannot be used outside of the main <Router /> elements,
	// which seems to include components imported from @woocommerce/components. For now, we can use the history object directly.
	FKLinkHandler(onClick, event) {
		event.preventDefault();

		// If there is an onclick event, execute it.
		const onClickResult = onClick ? onClick(event) : true;

		// Mimic browser behavior and only continue if onClickResult is not explicitly false.
		if (onClickResult === false) {
			return;
		}

		getHistory().push(event.target.closest('a').getAttribute('href'));

		// scroll to the top of the page
		window.scrollTo({
			top: 0,
			behavior: 'smooth', // Optional: Adds a smooth scroll animation
		});
	}

	render() {
		const { children, href, type = 'fk', ...props } = this.props;

		const passProps = {
			...props,
			'data-link-type': type,
		};

		if (type === 'fk') {
			passProps.onClick = partial(this.FKLinkHandler, passProps.onClick);
		}

		return (
			<a href={href} {...passProps}>
				{children}
			</a>
		);
	}
}

export default Link;
