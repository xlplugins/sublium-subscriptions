/* eslint-disable jsx-a11y/no-static-element-interactions */
/* eslint-disable jsx-a11y/click-events-have-key-events */
/**
 * External dependencies
 */
import { size } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useState, useEffect, useContext } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import { SnackBarContext } from '../utils';
import SVGIcon from '../svg-icon';
import { greenTick } from './svg';

export const Snackbar = ({ data }) => {
	const [snackbarList, setSnackbarList] = useState([]);

	const handleSnackbarTimeout = (id) => {
		setTimeout(() => {
			removeSnackbar(id);
		}, 3000);
	};

	useEffect(() => {
		if (size(data)) {
			setSnackbarList(data.isHide ? [data] : [...snackbarList, data]);
			handleSnackbarTimeout(data.id);
		}
	}, [data]);

	const removeSnackbar = (id) => {
		setSnackbarList((prevSnackbars) =>
			prevSnackbars.filter((snackbar) => snackbar.id !== id)
		);
	};

	return (
		<div className="fk-snackbar-container">
			{snackbarList.map(
				({ id, msg, hasIcon = false, isClose = false, onAction }) => (
					<div key={id} className={'fk-snackbar'}>
						<div className="fk-display-flex gap-8">
							{hasIcon && greenTick}
							{msg}
						</div>
						{onAction && (
							<span
								className="fk-ml-24 fk-cursor-pointer"
								onClick={onAction}
							>
								{__('View details', 'sublium-subscriptions-for-woocommerce')}
							</span>
						)}
						{isClose && (
							<span
								className="fk-ml-10 fk-cursor-pointer"
								onClick={() => removeSnackbar(id)}
							>
								<SVGIcon icon="cross" color={'#fff'} />
							</span>
						)}
					</div>
				)
			)}
		</div>
	);
};

const useSnackbar = () => {
	const { setSnackbarData } = useContext(SnackBarContext);

	const showSnackbar = (msg, isHide = false) => {
		const id = Math.random().toString(36).substr(2, 9);
		setSnackbarData({ id, msg, isHide });
	};

	return { showSnackbar };
};

export default useSnackbar;
