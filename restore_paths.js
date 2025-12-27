const fs = require('fs');
const path = require('path');

const targetDir = path.join(__dirname, '..', 'highschool');

const replacements = [
    { old: /api\/hs_subjects\//g, new: 'api/subjects/' },
    { old: /api\/hs_schools\//g, new: 'api/schools/' }, // Note: check if it's highschool/api/school or schools
    { old: /api\/hs_students\//g, new: 'api/student/' }, // Core dir is student/ not students/
    { old: /api\/hs_admins\//g, new: 'api/auth/' },     // Admins likely use auth/
];

// Let's verify the actual directory names first
const apiDir = path.join(targetDir, 'api');
const actualDirs = fs.readdirSync(apiDir).filter(f => fs.statSync(path.join(apiDir, f)).isDirectory());
console.log('Actual API directories:', actualDirs);

function walk(dir) {
    const files = fs.readdirSync(dir);
    for (const file of files) {
        const fullPath = path.join(dir, file);
        if (fs.statSync(fullPath).isDirectory()) {
            if (file !== '.git' && file !== 'node_modules') {
                walk(fullPath);
            }
        } else if (file.endsWith('.php') || file.endsWith('.js') || file.endsWith('.sql')) {
            processFile(fullPath);
        }
    }
}

function processFile(filePath) {
    try {
        let content = fs.readFileSync(filePath, 'utf8');
        let originalContent = content;

        // Custom path fixes based on actual directory structure
        content = content.replace(/api\/hs_subjects/g, 'api/subjects');
        content = content.replace(/api\/hs_students/g, 'api/student');
        content = content.replace(/api\/hs_schools/g, 'api/school');
        content = content.replace(/api\/hs_admins/g, 'api/auth');

        if (content !== originalContent) {
            fs.writeFileSync(filePath, content, 'utf8');
            console.log(`Path Restored: ${filePath}`);
        }
    } catch (err) {
        console.error(`Error processing ${filePath}:`, err);
    }
}

console.log("Restoring directory paths...");
walk(targetDir);
console.log("Done!");
