/**
 * Internal dependencies
 */
import Placeholder from '../placeholder';

const NotificationBannerPlaceholder = () => {
	return (
		<div
			className={
				'fk-notification-banner is-placeholder fk-p-16 fk-br-12 fk-flex fk-g16 fk-align-start fk-mb-24'
			}
		>
			<Placeholder h={48} w={48} br={'50%'} />
			<div className="fk-notification-banner__content">
				<Placeholder w={'60%'} h={24} br={8} />
				<Placeholder w={'80%'} h={20} br={8} mt={8} />
				<div className="fk-flex fk-g12 fk-mt-16">
					<Placeholder w={80} h={30} br={8} />
					<Placeholder w={80} h={30} br={8} />
				</div>
			</div>
		</div>
	);
};

export default NotificationBannerPlaceholder;
