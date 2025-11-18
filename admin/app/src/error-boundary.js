/**
 * Wordpress dependencies
 */
import { Component } from '@wordpress/element';

/**
 * Internal dependencies
 */
import TechError from './components/tech-error';

class ErrorBoundary extends Component {
	constructor(props) {
		super(props);
		this.state = {
			error: '',
			isOffline: !navigator.onLine,
		};
	}

	static getDerivedStateFromError(error) {
		// Update state so the next render will show the fallback UI.
		return { error };
	}

	componentDidMount() {
		this.handleOffline = () => {
			this.setState({ isOffline: true });
		};

		this.handleOnline = () => {
			this.setState({ isOffline: false });
		};

		window.addEventListener('offline', this.handleOffline);
		window.addEventListener('online', this.handleOnline);
	}

	componentWillUnmount() {
		window.removeEventListener('offline', this.handleOffline);
		window.removeEventListener('online', this.handleOnline);
	}

	componentDidUpdate(prevProps, prevState) {
		if (this.state.isOffline !== prevState.isOffline) {
			this.setState({ error: '' });
		}
	}

	render() {
		const { error } = this.state;

		if (error) {
			return (
				<>
					<TechError errorMessage={error.message} />
				</>
			);
		}

		return this.props.children;
	}
}

export default ErrorBoundary;
