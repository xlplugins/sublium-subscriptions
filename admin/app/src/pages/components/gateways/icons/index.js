import { BrandsIcon } from 'SUBLIUM/components/svg-icon';

const GatewayIcon = ({ icon, isMini = false }) => {
	const iconsMap = {
		fkwcs_stripe: <BrandsIcon icon={isMini ? 'stripe-mini' : 'stripe'} />,
		fkwcppcp_paypal: <BrandsIcon icon={isMini ? 'paypal-mini' : 'paypal'} />,
		fkwcsq_square: <BrandsIcon icon={isMini ? 'square-mini' : 'square'} />,
	};

	return iconsMap[icon] || '';
};

export default GatewayIcon;
