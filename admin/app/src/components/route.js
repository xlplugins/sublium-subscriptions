import GlobalCompPage from './page'
import GlobalComp from './globalComp';

const GlobalCompRoutes = () => {
	return [
		{
			path: [ '/global-components/textcontrol' ],
			render: () => <GlobalCompPage/>,
		},
		{
			path: [ '/global-components' ],
			render: () => <GlobalComp/>,
		}
	];
};

export default GlobalCompRoutes;
