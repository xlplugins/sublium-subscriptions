const path = require('path');
const webpack = require('webpack');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');
const DependencyExtractionWebpackPlugin = require('@wordpress/dependency-extraction-webpack-plugin');
const ReactRefreshWebpackPlugin = require('@pmmmwh/react-refresh-webpack-plugin');
const WebpackRTLPlugin = require('webpack-rtl-plugin');
const sassGlobImporter = require('node-sass-glob-importer');
const defaultConfig = require('@wordpress/scripts/config/webpack.config');
module.exports = {
	mode: 'development',
	devtool: 'source-map',
	entry: {
		main: './admin/app/src/index.js',
	},
	output: {
		path: path.resolve('admin/app/dist'),
		filename: '[name].js',
		publicPath: 'http://localhost:9044/',
		devtoolModuleFilenameTemplate: 'file:///[absolute-resource-path]',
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
		new MiniCssExtractPlugin({
			filename: '[name].css',
			ignoreOrder: true,
		}),
		new webpack.DefinePlugin({ envMode: 'development' }),
		new DependencyExtractionWebpackPlugin({ injectPolyfill: true }),
		new ReactRefreshWebpackPlugin(),
		new WebpackRTLPlugin({
			filename: '[name]-rtl.css',
			minify: false,
			diffOnly: true,
		}),
		new webpack.ProvidePlugin({
			Buffer: ['buffer', 'Buffer'],
			process: 'process/browser',
		}),
	],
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
	devServer: {
		port: 9044,
		allowedHosts: ['all'],
		headers: {
			'Access-Control-Allow-Origin': '*',
			'Access-Control-Allow-Methods':
				'GET, POST, PUT, DELETE, PATCH, OPTIONS',
			'Access-Control-Allow-Headers':
				'X-Requested-With, content-type, Authorization',
		},
	},
};
