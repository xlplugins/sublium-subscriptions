#!/usr/bin/env node

const fs = require('fs');
const path = require('path');

/**
 * Find files matching a glob pattern
 */
function findFiles(dir, pattern) {
    const files = [];
    
    function scanDirectory(currentDir) {
        try {
            const entries = fs.readdirSync(currentDir, { withFileTypes: true });
            
            for (const entry of entries) {
                const fullPath = path.join(currentDir, entry.name);
                
                if (entry.isDirectory()) {
                    scanDirectory(fullPath);
                } else if (entry.isFile()) {
                    const relativePath = path.relative(dir, fullPath);
                    if (matchesPattern(entry.name, pattern)) {
                        files.push(relativePath);
                    }
                }
            }
        } catch (error) {
            // Ignore directories we can't read
        }
    }
    
    scanDirectory(dir);
    return files;
}

/**
 * Check if filename matches pattern
 */
function matchesPattern(filename, pattern) {
    // Convert glob pattern to regex
    const regexPattern = pattern
        .replace(/\./g, '\\.')  // Escape dots
        .replace(/\*/g, '.*');   // Convert * to .*
    
    const regex = new RegExp(`^${regexPattern}$`);
    return regex.test(filename);
}

/**
 * Clean up development files using glob patterns
 */
function cleanupDevFiles() {
    const assetsDir = path.resolve(__dirname, '..');
    
    // Patterns to match development files
    const patterns = [
        '*.dev.css',           // Any .dev.css file
        '*.dev.css.map',       // Any .dev.css.map file  
        '*-rtl.dev.css',       // Any RTL .dev.css file
        '*.dev.js',            // Any .dev.js file
        '*.dev.js.map'         // Any .dev.js.map file
    ];

    console.log('\n🧹 Cleaning up development files...');
    
    let cleaned = 0;
    const foundFiles = new Map(); // Use Map to avoid duplicates by file path
    
    // Search in css and js directories
    const searchDirs = [
        path.join(assetsDir, 'css'),
        path.join(assetsDir, 'js')
    ];
    
    searchDirs.forEach(searchDir => {
        if (fs.existsSync(searchDir)) {
            patterns.forEach(pattern => {
                const files = findFiles(searchDir, pattern);
                files.forEach(file => {
                    const fullPath = path.join(searchDir, file);
                    const relativePath = path.relative(assetsDir, fullPath);
                    foundFiles.set(fullPath, relativePath); // Use fullPath as key to avoid duplicates
                });
            });
        }
    });
    
    // Delete found files
    foundFiles.forEach((relativePath, fullPath) => {
        try {
            if (fs.existsSync(fullPath)) { // Double-check file exists before deleting
                fs.unlinkSync(fullPath);
                console.log(`   ✓ Deleted: ${relativePath}`);
                cleaned++;
            }
        } catch (error) {
            console.log(`   ✗ Failed to delete: ${relativePath}`, error.message);
        }
    });

    if (cleaned === 0) {
        console.log('   ℹ️  No development files found to clean');
    } else {
        console.log(`\n✨ Cleaned up ${cleaned} development file(s)`);
    }
}

// If called directly (not imported)
if (require.main === module) {
    cleanupDevFiles();
}

module.exports = { cleanupDevFiles };
