/**
 * External dependencies
 */
import { Component, createRef } from '@wordpress/element';

class ScrollTo extends Component {
	constructor(props) {
		super(props);
		this.scrollTo = this.scrollTo.bind(this);
	}

	componentDidMount() {
		setTimeout(this.scrollTo, window.location.hash ? 100 : 250);
	}

	scrollTo() {
		const { offset = '0' } = this.props;

		// Check if the URL has an ID
		const elementId = window.location.hash
			? window.location.hash.substring(1)
			: null;

		const targetElement = document.getElementById(elementId);
		if (targetElement) {
			const elementPosition =
				targetElement.getBoundingClientRect().top + window.pageYOffset;
			window.scrollTo({
				top: elementPosition - parseInt(offset, 10),
				behavior: 'smooth',
			});
			return;
		}
		// Fallback to scroll to the component's ref if no ID is found or if ID element doesn't exist
		if (this.ref.current) {
			window.scrollTo({
				top: 0,
				behavior: 'smooth',
			});
		} else {
			setTimeout(this.scrollTo, 250);
		}
	}

	render() {
		const { children } = this.props;
		this.ref = createRef();
		return <div ref={this.ref}>{children}</div>;
	}
}

export default ScrollTo;
