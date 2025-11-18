import { defaults } from 'lodash';

const withDefaultProps = (Component, defaultProps) => {
	return (props) => {
		const combinedProps = defaults({}, props, defaultProps);
		return <Component {...combinedProps} />;
	};
};

export default withDefaultProps;
