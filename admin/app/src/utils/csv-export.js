/**
 * External dependencies
 */
import { get, isObject, isString } from 'lodash';
import { renderToStaticMarkup } from 'react-dom/server';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Escape CSV field value
 * Handles special characters, quotes, and commas
 */
const escapeCSVField = (field) => {
	if (field === null || field === undefined) {
		return '';
	}

	// Convert to string
	let value = String(field);

	// If value contains comma, newline, or double quote, wrap in quotes and escape quotes
	if (value.includes(',') || value.includes('\n') || value.includes('"')) {
		value = '"' + value.replace(/"/g, '""') + '"';
	}

	return value;
};

/**
 * Extract text content from React elements or complex objects
 */
const extractTextContent = (value) => {
	if (value === null || value === undefined) {
		return '';
	}

	// If it's a string, return as is
	if (isString(value)) {
		return value;
	}

	// If it's a number or boolean, convert to string
	if (typeof value === 'number' || typeof value === 'boolean') {
		return String(value);
	}

	// If it's a React element, render to static markup and strip HTML
	if (isObject(value) && value.$$typeof) {
		try {
			const html = renderToStaticMarkup(value);
			// Strip HTML tags
			return html.replace(/<[^>]*>/g, '').trim();
		} catch (e) {
			return '';
		}
	}

	// If it's an object, try to get a meaningful value
	if (isObject(value)) {
		if (value.display) {
			return extractTextContent(value.display);
		}
		if (value.value !== undefined) {
			return extractTextContent(value.value);
		}
		// Last resort: stringify
		return JSON.stringify(value);
	}

	return String(value);
};

/**
 * Generate CSV content from data and headers
 *
 * @param {Array} data - Array of row data
 * @param {Array} headers - Array of header objects with key and label
 * @returns {string} CSV content
 */
export const generateCSV = (data, headers) => {
	if (!Array.isArray(data) || data.length === 0) {
		return '';
	}

	// Generate header row
	const headerRow = headers
		.map((header) => escapeCSVField(header.label))
		.join(',');

	// Generate data rows
	const dataRows = data.map((row) => {
		return headers
			.map((header) => {
				const cellData = row[header.key];
				const textContent = extractTextContent(cellData);
				return escapeCSVField(textContent);
			})
			.join(',');
	});

	// Combine header and data rows
	return [headerRow, ...dataRows].join('\n');
};

/**
 * Download CSV content as a file
 *
 * @param {string} csvContent - CSV content to download
 * @param {string} filename - Name of the file
 */
export const downloadCSV = (csvContent, filename) => {
	// Add BOM for proper UTF-8 encoding in Excel
	const BOM = '\uFEFF';
	const blob = new Blob([BOM + csvContent], {
		type: 'text/csv;charset=utf-8;',
	});

	// Create download link
	const link = document.createElement('a');
	const url = URL.createObjectURL(blob);

	link.setAttribute('href', url);
	link.setAttribute('download', filename);
	link.style.visibility = 'hidden';

	document.body.appendChild(link);
	link.click();
	document.body.removeChild(link);

	// Clean up
	URL.revokeObjectURL(url);
};

/**
 * Get formatted timestamp for filename
 *
 * @returns {string} Formatted timestamp
 */
const getTimestamp = () => {
	const now = new Date();
	const year = now.getFullYear();
	const month = String(now.getMonth() + 1).padStart(2, '0');
	const day = String(now.getDate()).padStart(2, '0');
	const hours = String(now.getHours()).padStart(2, '0');
	const minutes = String(now.getMinutes()).padStart(2, '0');

	return `${year}-${month}-${day}-${hours}-${minutes}`;
};

/**
 * Transform field value based on field type
 *
 * @param {string} key - Field key
 * @param {*} value - Field value
 * @returns {string} Transformed value
 */
const transformFieldValue = (key, value) => {
	// Handle status field - convert to Active/Draft
	if (key === 'status') {
		return parseInt(value) === 1
			? __('Active', 'sublium-subscriptions-for-woocommerce')
			: __('Draft', 'sublium-subscriptions-for-woocommerce');
	}

	// Handle created_at and date fields - keep as is
	if (key === 'created_at' || key === 'updated_at' || key.includes('date')) {
		return value;
	}

	return value;
};

/**
 * Export table data to CSV
 *
 * @param {Array|Object} selectedIds - Array of selected IDs or object with ID keys
 * @param {Object} items - Object containing all items with ID as key
 * @param {Array} headers - Array of header configurations
 * @param {string} baseFilename - Base name for the CSV file
 * @returns {Object} Result object with success status and message
 */
export const exportTableToCSV = (
	selectedIds,
	items,
	headers,
	baseFilename = 'export'
) => {
	try {
		// Convert selectedIds to array if it's an object
		let idsArray = selectedIds;
		if (isObject(selectedIds) && !Array.isArray(selectedIds)) {
			idsArray = Object.keys(selectedIds).filter(
				(id) => selectedIds[id]
			);
		}

		if (!Array.isArray(idsArray) || idsArray.length === 0) {
			return {
				success: false,
				message: __('No items selected for export', 'sublium-subscriptions-for-woocommerce'),
			};
		}

		// Filter headers to exclude non-exportable columns
		const exportableHeaders = headers.filter(
			(header) =>
				header.key !== 'menu' &&
				header.key !== 'action' &&
				header.key !== 'delete'
		);

		if (exportableHeaders.length === 0) {
			return {
				success: false,
				message: __('No exportable columns found', 'sublium-subscriptions-for-woocommerce'),
			};
		}

		// Get selected items data first
		const selectedItems = idsArray
			.map((id) => items[id])
			.filter((item) => item !== undefined && item !== null);

		if (selectedItems.length === 0) {
			return {
				success: false,
				message: __('No valid items found for export', 'sublium-subscriptions-for-woocommerce'),
			};
		}

		// Check if created_at field exists in any of the items
		const hasCreatedAt = selectedItems.some((item) => 
			item.hasOwnProperty('created_at') && item.created_at !== null && item.created_at !== undefined
		);

		// Add ID column as the first column
		const headersWithId = [
			{
				key: 'id',
				label: __('ID', 'sublium-subscriptions-for-woocommerce'),
			},
			...exportableHeaders,
		];

		// Add created_at column if it exists in the data
		if (hasCreatedAt) {
			headersWithId.push({
				key: 'created_at',
				label: __('Created Date', 'sublium-subscriptions-for-woocommerce'),
			});
		}

		// Transform items to match header keys
		const exportData = selectedItems.map((item) => {
			const row = {};
			headersWithId.forEach((header) => {
				const rawValue = get(item, header.key, '');
				row[header.key] = transformFieldValue(header.key, rawValue);
			});
			return row;
		});

		// Generate CSV
		const csvContent = generateCSV(exportData, headersWithId);

		if (!csvContent) {
			return {
				success: false,
				message: __('Failed to generate CSV content', 'sublium-subscriptions-for-woocommerce'),
			};
		}

		// Download CSV
		const filename = `${baseFilename}-${getTimestamp()}.csv`;
		downloadCSV(csvContent, filename);

		return {
			success: true,
			message: __(
				`Successfully exported ${selectedItems.length} items`,
				'sublium-subscriptions-for-woocommerce'
			),
		};
	} catch (error) {
		console.log('CSV Export Error:', error);
		return {
			success: false,
			message: __('Failed to export data', 'sublium-subscriptions-for-woocommerce'),
		};
	}
};

