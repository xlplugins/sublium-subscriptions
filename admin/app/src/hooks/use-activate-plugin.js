/**
 * Wordpress dependencies
 */
import { useState } from '@wordpress/element';
import { noop, get } from 'lodash';

/**
 * Internal dependencies
 */
import { ajaxService } from 'SUBLIUM/api/apiServices';
import { useSnackbar } from 'SUBLIUM/components';
import { utilsDispatchers } from 'SUBLIUM/store/features/utils';
import { getPath, getPathWithQuery } from 'SUBLIUM/packages/navigation';
import { getAjaxUrl, getUpdatesNonce } from 'SUBLIUM/utils';

const useActivatePlugin = () => {
	const [isLoading, setLoading] = useState(false);
	const [error, setError] = useState(false);
	const { setPluginStatus } = utilsDispatchers();
	const { showSnackbar } = useSnackbar();

	/**
	 * Builds the proper admin redirect URL for WordPress plugin activation
	 *
	 * @param {string} customPath - Optional custom path to redirect to
	 * @return {string} Admin URL with proper format (relative path)
	 */
	const buildRedirectUrl = (customPath = '') => {
		// Use custom path or current path
		const path = customPath || getPath();

		// Build admin URL in format: admin.php?page=sublium&path=/plans
		const adminPath = getPathWithQuery({}, path, {});

		// Convert to full URL for window.location.href
		// If it's already a full URL, return as-is
		if (adminPath.startsWith('http://') || adminPath.startsWith('https://')) {
			return adminPath;
		}

		// Build full admin URL using current window location
		// Get the base URL (origin + path up to wp-admin)
		const wpAdminIndex = window.location.pathname.indexOf('/wp-admin');
		const baseUrl = wpAdminIndex !== -1
			? window.location.origin + window.location.pathname.substring(0, wpAdminIndex + 9)
			: window.location.origin + '/wp-admin';

		// Normalize the admin path
		let relativePath = adminPath;
		if (relativePath.startsWith('wp-admin/')) {
			relativePath = relativePath.substring(9);
		} else if (!relativePath.startsWith('admin.php')) {
			relativePath = `admin.php?page=sublium${path !== '/' ? `&path=${path}` : ''}`;
		}

		return `${baseUrl}/${relativePath}`;
	};

	/**
	 * Builds activation URL (no redirect storage needed since activation is via AJAX)
	 *
	 * @param {string} activationUrl - WordPress activation URL
	 * @return {string} Activation URL
	 */
	const buildActivationUrl = (activationUrl) => {
		return activationUrl || '';
	};

	/**
	 * Activates a plugin using WordPress's activate-plugin AJAX action
	 *
	 * @param {string} pluginBasename - Plugin basename (e.g., 'plugin-name/plugin.php')
	 * @param {string} pluginSlug - Plugin slug
	 * @param {string} pluginName - Plugin name
	 * @return {Promise<Object>} Activation result
	 */
	const activatePluginViaAjax = async (pluginBasename, pluginSlug, pluginName) => {
		const formData = new FormData();
		formData.append('action', 'activate-plugin');
		formData.append('plugin', pluginBasename);
		formData.append('slug', pluginSlug);
		formData.append('name', pluginName);
		formData.append('_ajax_nonce', getUpdatesNonce());

		const response = await fetch(getAjaxUrl(), {
			method: 'POST',
			body: formData,
			credentials: 'same-origin',
		});

		return await response.json();
	};

	/**
	 * Installs a plugin (activation is a separate action)
	 *
	 * @param {string|Array} slug - Plugin slug(s) to install
	 * @param {Function} callback - Callback function after installation
	 * @param {string} redirectUrl - URL to redirect to after activation (defaults to current page)
	 * @param {boolean} shouldRedirect - Whether to redirect to activation URL (default: true)
	 */
	const installPlugin = async (slug, callback = noop, redirectUrl = '', shouldRedirect = true) => {
		setLoading(true);
		setError(false);

		// Build proper redirect URL using navigation utilities
		const redirect = redirectUrl || buildRedirectUrl();

		try {
			// Handle array of slugs (for multiple plugins)
			const slugs = Array.isArray(slug) ? slug : [slug];

			// Get plugin info from localized gateways data
			const gateways = get(sublium_app_data, 'gateways', {});

			// Helper function to get WordPress.org slug from gateway data
			const getWpSlug = (internalSlug) => {
				const gateway = gateways[internalSlug];
				if (gateway && gateway.wp_slug) {
					return gateway.wp_slug;
				}
				// Fallback to internal slug if not found in gateways data
				return internalSlug;
			};

			// Helper function to check if plugin is already installed but not activated
			const needsActivationOnly = (internalSlug) => {
				const gateway = gateways[internalSlug];
				return gateway && gateway.status === 'installed' && gateway.plugin_basename;
			};

			// Helper function to activate an already-installed plugin
			const activateInstalledPlugin = async (internalSlug, shouldRedirectAfterActivation = false) => {
				const gateway = gateways[internalSlug];
				const wpSlug = getWpSlug(internalSlug);
				const pluginName = gateway?.title || internalSlug;
				const pluginBasename = gateway?.plugin_basename;

				if (!pluginBasename) {
					throw new Error(`Plugin basename not found for ${internalSlug}`);
				}

				try {
					const activateResult = await activatePluginViaAjax(pluginBasename, wpSlug, pluginName);
					if (activateResult.success) {
						setPluginStatus(internalSlug, 'activated');
						showSnackbar(`${pluginName} activated successfully`);

						// If redirect is requested, redirect after successful activation
						if (shouldRedirectAfterActivation && redirect) {
							showSnackbar('Redirecting...');
							window.location.href = redirect;
							return { success: true, is_activated: true, redirected: true };
						}

						return { success: true, is_activated: true };
					} else {
						throw new Error(activateResult.data?.errorMessage || 'Activation failed');
					}
				} catch (error) {
					showSnackbar(`${pluginName} activation failed: ${error.message || 'Unknown error'}`);
					throw error;
				}
			};

			// If multiple plugins, handle them sequentially
			if (slugs.length > 1) {
				const results = {};
				let firstActivationUrl = '';
				let hasErrors = false;
				let installedCount = 0;
				let activatedCount = 0;

				// Show initial progress message
				showSnackbar(`Processing ${slugs.length} plugins...`);

				for (const internalSlug of slugs) {
					const gateway = gateways[internalSlug];
					const pluginName = gateway?.title || internalSlug;

					// Check if plugin is already installed but not activated
					if (needsActivationOnly(internalSlug)) {
						try {
							const activateResult = await activateInstalledPlugin(internalSlug, false);
							// If redirect happened, stop processing
							if (activateResult.redirected) {
								return;
							}
							results[internalSlug] = {
								is_installed: true,
								is_activated: true,
								activation_url: '',
								plugin_slug: internalSlug,
								message: 'Plugin activated successfully',
							};
							activatedCount++;
							if (activatedCount < slugs.length) {
								showSnackbar(`Activated ${activatedCount} of ${slugs.length} plugins...`);
							}
							continue;
						} catch (error) {
							results[internalSlug] = {
								error: error.message || 'Activation failed',
							};
							hasErrors = true;
							continue;
						}
					}

					// Plugin needs installation
					const wpSlug = getWpSlug(internalSlug);

					try {
						// Use WordPress's install-plugin AJAX action
						const formData = new FormData();
						formData.append('action', 'install-plugin');
						formData.append('slug', wpSlug);
						formData.append('_ajax_nonce', getUpdatesNonce());

						const response = await fetch(getAjaxUrl(), {
							method: 'POST',
							body: formData,
							credentials: 'same-origin',
						});

						const result = await response.json();

						if (result.success) {
							const pluginBasename = result.data.file;
							const finalPluginName = result.data.pluginName || pluginName;
							const isActive = !result.data.activateUrl;
							let activationUrl = '';

							// Installation only - activation is a separate action
							if (!isActive) {
								// Plugin needs activation - provide activation URL
								activationUrl = result.data.activateUrl
									? buildActivationUrl(result.data.activateUrl)
									: '';
							}

							results[internalSlug] = {
								is_installed: true,
								is_activated: false, // Always false after installation - activation is separate
								activation_url: activationUrl,
								plugin_slug: internalSlug,
								message: 'Plugin installed successfully. Please activate it to continue.',
							};

							installedCount++;

							// Store the first activation URL for redirect
							if (activationUrl && !firstActivationUrl) {
								firstActivationUrl = activationUrl;
							}

							// Show progress
							if (installedCount < slugs.length) {
								showSnackbar(`Installed ${installedCount} of ${slugs.length} plugins...`);
							}
						} else {
							results[internalSlug] = {
								error: result.data?.errorMessage || 'Installation failed',
							};
							hasErrors = true;
							showSnackbar(`Failed to install ${internalSlug}: ${result.data?.errorMessage || 'Installation failed'}`);
						}
					} catch (error) {
						results[internalSlug] = {
							error: error.message || 'Installation failed',
						};
						hasErrors = true;
						showSnackbar(`Failed to install ${internalSlug}: ${error.message || 'Installation failed'}`);
					}

					// Small delay between installations to avoid overwhelming the server
					if (slugs.indexOf(internalSlug) < slugs.length - 1) {
						await new Promise(resolve => setTimeout(resolve, 500));
					}
				}

				// Format response similar to our custom handler
				const res = {
					results: results,
					activation_url: firstActivationUrl,
					has_errors: hasErrors,
				};

				// Handle multiple plugins response
				if (res.results && slugs.length > 1) {
					let allActivated = true;
					let hasActivationUrl = false;
					let firstActivationUrlFromResults = '';
					let successCount = 0;

					// Update status for all plugins
									slugs.forEach((pluginSlug) => {
										const pluginResult = res.results[pluginSlug];
										if (pluginResult) {
											if (pluginResult.error) {
												setError(pluginResult.error);
											} else {
												successCount++;
												// After installation, status is always 'installed' (not 'activated')
												setPluginStatus(pluginSlug, 'installed');
												if (!pluginResult.is_activated) {
													allActivated = false;
													if (!hasActivationUrl && pluginResult.activation_url) {
														hasActivationUrl = true;
														firstActivationUrlFromResults = pluginResult.activation_url;
													}
												}
											}
										}
									});

					// Show final status message
					if (hasErrors) {
						showSnackbar(`Installed ${successCount} of ${slugs.length} plugins. Some installations failed.`);
					} else {
						showSnackbar(`Successfully installed ${successCount} plugin(s).`);
					}

					// If any plugin needs activation and redirect is enabled
					if (hasActivationUrl && firstActivationUrlFromResults && shouldRedirect) {
						showSnackbar('Redirecting to activate plugins...');
						window.location.href = firstActivationUrlFromResults;
						return; // Don't call callback yet, redirect is happening
					}

					// If redirect is disabled or all activated, proceed with callback
					if (!shouldRedirect || allActivated || !hasActivationUrl) {
						callback();
					}
				}
			} else {
				// Single plugin handling
				const internalSlug = slugs[0];
				const gateway = gateways[internalSlug];
				const pluginName = gateway?.title || internalSlug;

				// Check if plugin is already installed but not activated
				if (needsActivationOnly(internalSlug)) {
					try {
						const activateResult = await activateInstalledPlugin(internalSlug, shouldRedirect);
						// If redirect happened, don't call callback or set loading
						if (activateResult.redirected) {
							return;
						}
						setPluginStatus(internalSlug, 'activated');
						callback();
						setLoading(false);
						return;
					} catch (error) {
						setError(error.message);
						showSnackbar(error.message);
						setLoading(false);
						callback();
						return;
					}
				}

				// Plugin needs installation - use WordPress's install-plugin AJAX action
				const wpSlug = getWpSlug(internalSlug);
				const formData = new FormData();
				formData.append('action', 'install-plugin');
				formData.append('slug', wpSlug);
				formData.append('_ajax_nonce', getUpdatesNonce());

				const response = await fetch(getAjaxUrl(), {
					method: 'POST',
					body: formData,
					credentials: 'same-origin',
				});

				const result = await response.json();

				if (result.success) {
					const pluginBasename = result.data.file;
					const finalPluginName = result.data.pluginName || pluginName;
					const isActive = !result.data.activateUrl;
					let activationUrl = '';

					// Installation only - activation is a separate action
					if (!isActive) {
						// Plugin needs activation - provide activation URL
						activationUrl = result.data.activateUrl
							? buildActivationUrl(result.data.activateUrl)
							: '';
					}

					const res = {
						is_installed: true,
						is_activated: false, // Always false after installation - activation is separate
						activation_url: activationUrl,
						plugin_slug: internalSlug,
						message: 'Plugin installed successfully. Please activate it to continue.',
					};

					// Handle single plugin response - after installation, status is always 'installed'
					setPluginStatus(internalSlug, 'installed');

					// If plugin is not activated and redirect is enabled
					if (!res.is_activated && res.activation_url && shouldRedirect) {
						showSnackbar('Plugin installed successfully. Redirecting to activate...');
						window.location.href = res.activation_url;
						return; // Don't call callback yet, redirect is happening
					}

					// If redirect is disabled or already activated, proceed normally
					callback();
				} else {
					throw new Error(result.data?.errorMessage || 'Installation failed');
				}
			}

			setLoading(false);
		} catch (e) {
			console.log(e.message);
			setError(e.message);
			showSnackbar(e.message);
			setLoading(false);
			callback();
		}
	};

	/**
	 * Activates an already-installed plugin
	 *
	 * @param {string|Array} slug - Plugin slug(s) to activate
	 * @param {Function} callback - Callback function after activation
	 * @param {string} redirectUrl - URL to redirect to after activation (defaults to current page)
	 * @param {boolean} shouldRedirect - Whether to redirect after activation (default: false)
	 */
	const activatePlugin = async (slug, callback = noop, redirectUrl = '', shouldRedirect = false) => {
		setLoading(true);
		setError(false);

		const redirect = redirectUrl || buildRedirectUrl();

		try {
			const slugs = Array.isArray(slug) ? slug : [slug];
			const gateways = get(sublium_app_data, 'gateways', {});

			const getWpSlug = (internalSlug) => {
				const gateway = gateways[internalSlug];
				if (gateway && gateway.wp_slug) {
					return gateway.wp_slug;
				}
				return internalSlug;
			};

			// Activate plugins sequentially
			for (const internalSlug of slugs) {
				const gateway = gateways[internalSlug];
				const pluginName = gateway?.title || internalSlug;
				const pluginBasename = gateway?.plugin_basename;

				if (!pluginBasename) {
					throw new Error(`Plugin basename not found for ${internalSlug}`);
				}

				const wpSlug = getWpSlug(internalSlug);
				const activateResult = await activatePluginViaAjax(pluginBasename, wpSlug, pluginName);

				if (activateResult.success) {
					setPluginStatus(internalSlug, 'activated');
					showSnackbar(`${pluginName} activated successfully`);

					// If redirect is requested, redirect after successful activation
					if (shouldRedirect && redirect) {
						showSnackbar('Redirecting...');
						window.location.href = redirect;
						return;
					}
				} else {
					throw new Error(activateResult.data?.errorMessage || 'Activation failed');
				}
			}

			setLoading(false);
			callback();
		} catch (e) {
			console.log(e.message);
			setError(e.message);
			showSnackbar(e.message);
			setLoading(false);
			callback();
		}
	};

	return {
		isLoading,
		installPlugin,
		activatePlugin,
		error,
	};
};

export default useActivatePlugin;
