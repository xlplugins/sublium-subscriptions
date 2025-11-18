const path = require('path');
const fs = require('fs');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');
const TerserPlugin = require('terser-webpack-plugin');
const WebpackRTLPlugin = require('webpack-rtl-plugin');

// Custom plugin to remove unwanted JS files for CSS-only entries
class RemoveCSSOnlyJSPlugin {
	constructor(options = {}) {
		this.cssOnlyEntries = options.cssOnlyEntries || [];
	}

	apply(compiler) {
		compiler.hooks.afterEmit.tap('RemoveCSSOnlyJSPlugin', (compilation) => {
			const outputPath = compilation.outputOptions.path;
			const isDevelopment = compiler.options.mode === 'development';
			const suffix = isDevelopment ? 'dev' : 'min';

			this.cssOnlyEntries.forEach(entryName => {
				const jsFile = path.join(outputPath, `js/${entryName}.${suffix}.js`);
				const jsMapFile = path.join(outputPath, `js/${entryName}.${suffix}.js.map`);

				// Remove JS file if it exists and is empty or nearly empty
				if (fs.existsSync(jsFile)) {
					const stats = fs.statSync(jsFile);
					if (stats.size < 100) { // Less than 100 bytes (basically empty)
						fs.unlinkSync(jsFile);
						console.log(`   ✓ Removed empty JS file: js/${entryName}.${suffix}.js`);
					}
				}

				// Remove source map file if it exists
				if (fs.existsSync(jsMapFile)) {
					fs.unlinkSync(jsMapFile);
					console.log(`   ✓ Removed JS map file: js/${entryName}.${suffix}.js.map`);
				}
			});
		});
	}
}

module.exports = (env, argv) => {
	const isProduction = argv.mode === 'production';
	const isDevelopment = argv.mode === 'development';

	return {
		entry: {
			'my-account': path.resolve(__dirname, './src/js/my-account.js'),
			'my-account-styles': path.resolve(
				__dirname,
				'./src/scss/my-account.scss'
			),
      'frontend': path.resolve(__dirname, './src/js/frontend.js'),
      'single-product': path.resolve(__dirname, './src/scss/single-product.scss'),
      'payment-methods': path.resolve(__dirname, './src/js/payment-methods.js'),
		},

		output: {
			path: path.resolve(__dirname, '..'),
			filename: (pathData) => {
				const suffix = isDevelopment ? 'dev' : 'min';
				return `js/[name].${suffix}.js`;
			},
			clean: false, // Don't clean other files
		},

		externals: {
			jquery: 'jQuery',
			'wp-api': 'wp.api',
		},

		module: {
			rules: [
				{
					test: /\.js$/,
					exclude: /node_modules/,
					use: {
						loader: 'babel-loader',
						options: {
							presets: ['@babel/preset-env'],
							plugins: ['@babel/plugin-syntax-dynamic-import'],
						},
					},
				},
				{
					test: /\.scss$/,
					use: [
						{
							loader: MiniCssExtractPlugin.loader,
						},
						{
							loader: 'css-loader',
							options: {
								sourceMap: isDevelopment,
							},
						},
						{
							loader: 'postcss-loader',
							options: {
								postcssOptions: {
									plugins: [
										// Autoprefixer disabled - add vendor prefixes manually when needed
									],
								},
								sourceMap: isDevelopment,
							},
						},
						{
							loader: 'sass-loader',
							options: {
								sourceMap: isDevelopment,
                additionalData: `
                  @import "${path.resolve(__dirname, './src/scss/abstract/_variables.scss')}";
                  @import "${path.resolve(__dirname, './src/scss/abstract/_mixins.scss')}";
                `,
							},
						},
					],
				},
			],
		},

		plugins: [
			new MiniCssExtractPlugin({
				filename: (pathData) => {
					const suffix = isDevelopment ? 'dev' : 'min';
					const chunkName = pathData.chunk.name;

					if (chunkName === 'my-account-styles') {
						return `css/my-account.${suffix}.css`;
					} else if (chunkName === 'single-product') {
						return `css/single-product.${suffix}.css`;
					}

					// Fallback for other CSS entries
					return `css/[name].${suffix}.css`;
				},
			}),
			new WebpackRTLPlugin({
				filename: `css/[name]-rtl.${isDevelopment ? 'dev' : 'min'}.css`,
				options: {
					autoRename: false,
					autoRenameStrict: false,
					blacklist: {},
					clean: true,
					greedy: false,
					processUrls: false,
					stringMap: [],
				},
				plugins: [],
				diffOnly: true,
			}),
			new RemoveCSSOnlyJSPlugin({
				cssOnlyEntries: ['my-account-styles', 'single-product']
			}),
		],

		optimization: {
			minimize: isProduction,
			minimizer: [
				new TerserPlugin({
					extractComments: false, // Disable license file generation
					terserOptions: {
						compress: {
							drop_console: false, // Keep console.log for debugging
						},
						mangle: {
							reserved: [
								'jQuery',
								'$',
								'wp',
								'SubliumUtils',
								'SubliumEventEmitter',
								'SUBLIUM_WCS_EVENTS',
							],
						},
					},
				}),
			],
		},

		devtool: isDevelopment ? 'source-map' : false,

		stats: {
			colors: true,
			modules: false,
			children: false,
			chunks: false,
			chunkModules: false,
		},
	};
};
