import { Placeholder } from 'SUBLIUM/components';

const EmailNotificationPlaceholder = ({ count = 10 }) => {
	return (
		<div className="fk-email-notifs-list">
			{[...Array(count)].map((notif, i) => (
				<div
					className="fk-email-notifs-list-item"
					key={`notfi-placeholder-${i}`}
				>
					<div className="fk-email-notifs-list-item-l">
						<Placeholder h={20} w={150} />
						<Placeholder h={20} w={50} mt={4} />
					</div>
					<div className="last-updated">
						<Placeholder h={16} w={150} />
					</div>
					<div className="fk-email-notifs-list-item-r">
						<Placeholder h={30} w={200} br={8} />
					</div>
				</div>
			))}
		</div>
	);
};
export default EmailNotificationPlaceholder;
