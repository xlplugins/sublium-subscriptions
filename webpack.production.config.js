const path = require('path');
const webpack = require('webpack');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');
const DependencyExtractionWebpackPlugin = require('@wordpress/dependency-extraction-webpack-plugin');
const { CleanWebpackPlugin } = require('clean-webpack-plugin');
const TerserPlugin = require('terser-webpack-plugin');
const defaultConfig = require('@wordpress/scripts/config/webpack.config');
const BundleAnalyzerPlugin =
	require('webpack-bundle-analyzer').BundleAnalyzerPlugin;
const { basename, dirname } = require('path');
const WebpackRTLPlugin = require('webpack-rtl-plugin');
const sassGlobImporter = require('node-sass-glob-importer');

module.exports = {
	mode: 'production',
	entry: {
		main: './admin/app/src/index.js',
	},
	output: {
		path: path.resolve('admin/app/dist'),
		filename: '[name].js',
		chunkFilename: `[id].[contenthash].js`,
	},
	resolve: {
		alias: {
			SUBLIUM: path.resolve(__dirname, 'admin/app/src/'),
		},
		fallback: {
			...(defaultConfig.resolve ? defaultConfig.resolve.fallback : {}),
			crypto: require.resolve('crypto-browserify'),
			stream: require.resolve('stream-browserify'),
			buffer: require.resolve('buffer/'),
			vm: require.resolve('vm-browserify'),
		},
		extensions: ['.js'],
	},
	plugins: [
		new CleanWebpackPlugin({ cleanStaleWebpackAssets: false }),
		new MiniCssExtractPlugin({
			filename: '[name].css',
			ignoreOrder: true,
			chunkFilename: '[id].[contenthash].css',
		}),
		// new BundleAnalyzerPlugin(),
		new DependencyExtractionWebpackPlugin({ injectPolyfill: true }),
		new webpack.DefinePlugin({ envMode: 'production' }),
		new webpack.ProvidePlugin({
			Buffer: ['buffer', 'Buffer'],
			process: 'process/browser',
		}),
		// new WebpackRTLPlugin({
		// 	filename: '[name]-rtl.css',
		// 	minify: { safe: true },
		// 	diffOnly: true,
		// }),
	],
	optimization: {
		minimizer: [
			new TerserPlugin({
				parallel: true,
				terserOptions: {
					output: {
						comments: /translators:/i,
					},
					compress: {
						passes: 2,
					},
					mangle: {
						reserved: ['__', '_n', '_nx', '_x'],
					},
				},
				extractComments: false,
			}),
		],
		splitChunks: {
			automaticNameDelimiter: '--',
		},
	},
	module: {
		rules: [
			{
				test: /\.jsx?$/,
				loader: 'babel-loader',
				exclude: /node_modules/,
				options: {
					plugins: ['lodash'],
					presets: ['@wordpress/babel-preset-default'],
				},
			},
			{
				test: /\.svg$/i,
				loader: 'html-loader',
			},
			{
				test: /\.s?css$/,
				use: [
					MiniCssExtractPlugin.loader,
					'css-loader',
					{
						loader: 'sass-loader',
						options: {
							sassOptions: {
								includePaths: [
									'./admin/app/src/assets/css/abstracts',
									'./node-modules',
								],
								importer: sassGlobImporter(),
							},
							additionalData:
								'@use "sass:math";' +
								'@import "_colors"; ' +
								'@import "_variables"; ' +
								'@import "_breakpoints"; ' +
								'@import "_mixins"; ',
						},
					},
				],
			},
		],
	},
};
