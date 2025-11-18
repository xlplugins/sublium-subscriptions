/**
 * External dependencies
 */
import { noop } from 'lodash';
import { useEffect, useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import SVGIcon from '../svg-icon';
import { DANGER_COLOR } from '../utils/colors';
import './style.scss';
import { __ } from '@wordpress/i18n';

const ToastMessages = ({ toastMessages: items = [], onRemove = noop }) => {
	const DEFAULT_TTL_MS = 10000;
	const EXIT_ANIMATION_MS = 200;

	const [closingById, setClosingById] = useState({});
	const timersRef = useRef({});

	const startClose = (id) => {
		if (timersRef.current[id]) {
			clearTimeout(timersRef.current[id]);
			delete timersRef.current[id];
		}
		setClosingById((prev) => ({ ...prev, [id]: true }));
		setTimeout(() => {
			onRemove(id);
		}, EXIT_ANIMATION_MS);
	};

	useEffect(() => {
		items.forEach((item) => {
			if (closingById[item.id]) {
				return;
			}
			if (timersRef.current[item.id]) {
				return;
			}
			const ttlBase =
				typeof item.duration === 'number'
					? item.duration
					: DEFAULT_TTL_MS;
			if (ttlBase <= 0) {
				return;
			}

			const createdAt =
				typeof item.createdAt === 'number' ? item.createdAt : 0;
			const now = Date.now();
			const elapsed = createdAt > 0 ? Math.max(0, now - createdAt) : 0;
			const remaining = Math.max(0, ttlBase - elapsed);

			if (remaining === 0) {
				startClose(item.id);
				return;
			}
			timersRef.current[item.id] = setTimeout(() => {
				startClose(item.id);
			}, remaining);
		});

		// Clean timers for items that no longer exist
		Object.keys(timersRef.current).forEach((id) => {
			if (!items.find((it) => String(it.id) === String(id))) {
				clearTimeout(timersRef.current[id]);
				delete timersRef.current[id];
			}
		});

		return () => {
			// On unmount
			Object.values(timersRef.current).forEach((t) => clearTimeout(t));
			timersRef.current = {};
		};
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [items]);

	const renderToastMessage = (item) => {
		const isLeaving = !!closingById[item.id];
		return (
			<div
				key={item.id}
				className={`fk-toast-message  fk-p-12-16 fk-br-8 is-${item.type || 'default'}${
					isLeaving ? ' is-leaving' : ''
				}`}
			>
				<div className="fk-toast-message__content">
					<div className="fk-toast-message__title fk-flex fk-space-between fk-g16">
						<div className="fk-flex fk-g8">
							<SVGIcon
								icon="cross-filled"
								size={16}
								color={DANGER_COLOR}
							/>
							{item.title}
						</div>
						{item.dismissable && (
							<div
								className="fk-toast-message__dismiss fk-cursor-pointer"
								onClick={() => startClose(item.id)}
							>
								<SVGIcon
									icon="cross"
									size={16}
									color={'#ffffff'}
								/>
							</div>
						)}
					</div>
					<div className="fk-toast-message__content fk-mt-8">
						{item.reasons && (
							<>
								{__('Following are the reasons', 'sublium-subscriptions-for-woocommerce')}
								<ol className="fk-toast-message__reasons">
									{item.reasons.map((reason) => (
										<li key={reason}>{reason}</li>
									))}
								</ol>
							</>
						)}
						{item.content}
					</div>
				</div>
			</div>
		);
	};

	return (
		<div className="fk-toast-messages">
			{items.map((item) => renderToastMessage(item))}
		</div>
	);
};

export default ToastMessages;
