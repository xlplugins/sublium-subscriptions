import Wizard from './index';

const WizardRoutes = [
	{
		path: ['/user-setup', '/user-setup/:step'],
		render: () => <Wizard />,
	},
];

export default WizardRoutes;
