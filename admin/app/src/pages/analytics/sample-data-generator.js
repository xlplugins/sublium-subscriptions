import { currencyFactory } from 'SUBLIUM/utils';
// Helper function to generate random integer
const randomInt = () => Math.floor(Math.random() * (2000 - 200 + 1) + 200);

// Helper function to generate random currency value
const randomCurrency = () => {
	const value = Math.random() * (2000 - 200) + 200;
	return currencyFactory.formatAmount(Math.floor(value));
};

// Helper function to generate random percentage value
const randomPercentage = () => {
	const value = Math.random() * 100;
	return `${value.toFixed(2)}%`;
};

// Helper function to extract numeric value from currency string
const extractNumericValue = (currencyStr) => {
	if (typeof currencyStr === 'string') {
		const numericValue = parseFloat(currencyStr.replace(/[^0-9.-]+/g, ''));
		return currencyStr.includes('k') ? numericValue * 1000 : numericValue;
	}
	return currencyStr;
};

// Base generator function
export function generateMetricsFromTemplate(template) {
	return template.map((item) => {
		let currentValue, previousValue;

		if (item.isCurrency) {
			currentValue = randomCurrency();
			previousValue = randomCurrency();
		} else if (item.isPercentage) {
			currentValue = randomPercentage();
			previousValue = randomPercentage();
		} else {
			currentValue = randomInt();
			previousValue = randomInt();
		}

		const currentNumeric = extractNumericValue(currentValue);
		const previousNumeric = extractNumericValue(previousValue);

		const delta = Number(
			(
				((currentNumeric - previousNumeric) / previousNumeric) *
				100
			).toFixed(2)
		);

		return {
			...item,
			value: currentValue,
			delta,
			previous_value: previousValue,
			label: item.label === '' ? '' : `${previousValue} - Previous Week`,
		};
	});
}

export function generateChartData(subtotalKeys = ['revenue']) {
	// Helper function to format date to YYYY-MM-DD
	const formatDateInterval = (date) => {
		const year = date.getFullYear();
		const month = String(date.getMonth() + 1).padStart(2, '0');
		const day = String(date.getDate()).padStart(2, '0');
		return `${year}-${month}-${day}`;
	};

	// Helper function to format datetime
	const formatDateTime = (date) => {
		const year = date.getFullYear();
		const month = String(date.getMonth() + 1).padStart(2, '0');
		const day = String(date.getDate()).padStart(2, '0');
		const hours = String(date.getHours()).padStart(2, '0');
		const minutes = String(date.getMinutes()).padStart(2, '0');
		const seconds = String(date.getSeconds()).padStart(2, '0');
		return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
	};

	// Generate random revenue between 500 and 2000
	const generateRevenue = () =>
		Math.floor(Math.random() * (2000 - 500 + 1) + 500);

	const chartData = [];
	const currentDate = new Date();

	// Generate last 30 days data
	for (let i = 29; i >= 0; i--) {
		const date = new Date(currentDate);
		date.setDate(currentDate.getDate() - i);

		// Create start date (13:54:04) and end date (23:59:59)
		const startDate = new Date(date);
		startDate.setHours(13, 54, 4);

		const endDate = new Date(date);
		endDate.setHours(23, 59, 59);

		// Create GMT dates (5:30 hours behind)
		const startGMT = new Date(startDate);
		startGMT.setHours(
			startDate.getHours() - 5,
			startDate.getMinutes() - 30
		);

		const endGMT = new Date(endDate);
		endGMT.setHours(endDate.getHours() - 5, endDate.getMinutes() - 30);

		// Generate subtotals based on provided keys
		const subtotals = {};
		subtotalKeys.forEach((key) => {
			subtotals[key] = generateRevenue();
		});

		chartData.push({
			interval: formatDateInterval(date),
			start_date: formatDateTime(startDate),
			end_date: formatDateTime(endDate),
			date_start_gmt: formatDateTime(startGMT),
			end_date_gmt: formatDateTime(endGMT),
			subtotals,
		});
	}

	return chartData;
}
