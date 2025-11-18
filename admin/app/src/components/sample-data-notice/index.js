/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useEffect, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import Tag from '../tag';
import './style.scss';
import UpgradeProCTA from '../upgrade-pro/cta';

const SampleDataNotice = ({ title, content, ...rest }) => {
	const [showBtn, setShowBtn] = useState(false);

	useEffect(() => {
		const target = document.querySelector(
			'body:not(.modal-open) .fk-header-menu .fk-upgrade-pro-cta'
		);

		if (!target) {
			setShowBtn(true);
			return;
		}
		const handleIntersection = (entries) => {
			entries.forEach((entry) => {
				if (entry.isIntersecting) {
					setShowBtn(false);
				} else {
					setShowBtn(true);
				}
			});
		};
		const options = {
			root: null,
			rootMargin: '0px',
			threshold: 0.1, // Adjust as needed
		};

		const observer = new IntersectionObserver(handleIntersection, options);

		observer.observe(target);

		return () => {
			observer.disconnect();
		};
	}, []);

	return (
		<div className="fk-sample-data-notice fk-flex fk-space-between fk-g16">
			<div>
				<div className="fk-flex fk-g8 fk-mb-4">
					<span className="fk-heading-3">{title}</span>
					<Tag content={__('Sample Data', 'sublium-subscriptions-for-woocommerce')} type="black" />
				</div>
				{content}
			</div>
			{showBtn && (
				<UpgradeProCTA
					className="is-small"
					showAfterText={false}
					showBeforeText={false}
					{...rest}
				/>
			)}
		</div>
	);
};

export default SampleDataNotice;
