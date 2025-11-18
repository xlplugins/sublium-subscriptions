#!/usr/bin/env node

const spawn = require('cross-spawn');
const { cleanupDevFiles } = require('./cleanup-dev');

console.log('🚀 Starting Sublium development server...\n');

// Start webpack in development mode with watch
const webpack = spawn('npx', ['webpack', '--mode', 'development', '--config', 'webpack.config.js', '--watch'], {
    stdio: 'inherit',
    cwd: process.cwd()
});

// Handle cleanup on various exit scenarios
const cleanup = () => {
    console.log('\n\n🛑 Development server stopped');
    cleanupDevFiles();
    process.exit(0);
};

// Handle different ways the process might exit
process.on('SIGINT', cleanup);    // Ctrl+C
process.on('SIGTERM', cleanup);   // Kill command
process.on('exit', cleanup);      // Normal exit

// Handle webpack process exit
webpack.on('close', (code) => {
    console.log(`\n📦 Webpack process exited with code ${code}`);
    cleanupDevFiles();
    process.exit(code);
});

webpack.on('error', (error) => {
    console.log('❌ Webpack process error:', error);
    cleanupDevFiles();
    process.exit(1);
});

console.log('💡 Press Ctrl+C to stop the development server and clean up files\n');
