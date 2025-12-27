const fs = require('fs');
const path = require('path');

const targetDir = path.join(__dirname, '..', 'highschool');

const replacements = [
    { old: /\bcurriculum_group_subjects\b/g, new: 'hs_curriculum_group_subjects' },
    { old: /\bgroup_subjects\b/g, new: 'hs_group_subjects' },
    { old: /\bstudent_subjects\b/g, new: 'student_hs_subjects' },
    { old: /\bpopular_subjects\b/g, new: 'popular_hs_subjects' },
    // Core tables - using word boundaries to avoid matching partials like hs_students
    // We avoid matching if already prefixed by hs_
    { old: /(?<!hs_)\badmins\b/g, new: 'hs_admins' },
    { old: /(?<!hs_)\bschools\b/g, new: 'hs_schools' },
    { old: /(?<!hs_)\bsubjects\b/g, new: 'hs_subjects' },
    { old: /(?<!hs_)\bstudents\b/g, new: 'hs_students' }
];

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

        for (const rule of replacements) {
            content = content.replace(rule.old, rule.new);
        }

        if (content !== originalContent) {
            fs.writeFileSync(filePath, content, 'utf8');
            console.log(`Updated: ${filePath}`);
        }
    } catch (err) {
        console.error(`Error processing ${filePath}:`, err);
    }
}

console.log("Starting batch table rename...");
walk(targetDir);
console.log("Done!");
