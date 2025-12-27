const fs = require('fs');
const path = require('path');

const tableRenames = {
    'hs_area_requirements': 'hs_area_requirements',
    'hs_counseling_records': 'hs_counseling_records',
    'hs_curriculums': 'hs_curriculums',
    'hs_curriculum_groups': 'hs_curriculum_groups',
    'hs_curriculum_group_subjects': 'hs_curriculum_group_subjects',
    'hs_graduation_requirements': 'hs_graduation_requirements',
    'hs_group_subjects': 'hs_group_subjects',
    'hs_password_reset_tokens': 'hs_password_reset_tokens',
    'hs_school_admins': 'hs_school_admins',
    'hs_school_subject_credits': 'hs_school_subject_credits',
    'hs_student_activity_logs': 'hs_student_activity_logs',
    'hs_student_auth': 'hs_student_auth',
    'hs_student_selections': 'hs_student_selections',
    'hs_student_selection_details': 'hs_student_selection_details',
    'hs_student_submissions': 'hs_student_submissions',
    'hs_student_submission_details': 'hs_student_submission_details',
    'hs_student_temp_selections': 'hs_student_temp_selections',
    'hs_student_temp_selection_details': 'hs_student_temp_selection_details',
    'hs_subject_groups': 'hs_subject_groups',
    'hs_submission_review_history': 'hs_submission_review_history',
    'hs_submission_statistics': 'hs_submission_statistics',
    'hs_submission_summary': 'hs_submission_summary',
    'hs_system_settings': 'hs_system_settings',
    'hs_teacher_notifications': 'hs_teacher_notifications',
    'hs_upload_logs': 'hs_upload_logs'
};

const baseDir = __dirname;
const sqlFile = path.join(baseDir, '..', 'hkwjyvcgfttivj9r_highschool-credit-system.sql');

function processFile(filePath) {
    try {
        let content = fs.readFileSync(filePath, 'utf8');
        let originalContent = content;

        for (const [oldName, newName] of Object.entries(tableRenames)) {
            // Regex to match table names in SQL or PHP strings
            // Matches: `oldName`, "oldName", 'oldName', or \soldName\s
            // Negative lookbehind for hs_ to avoid double prefixing
            const regex = new RegExp(`(?<!hs_)\\b${oldName}\\b`, 'g');
            content = content.replace(regex, newName);
        }

        if (content !== originalContent) {
            fs.writeFileSync(filePath, content, 'utf8');
            console.log(`Updated: ${filePath}`);
        }
    } catch (err) {
        console.error(`Error processing ${filePath}:`, err);
    }
}

function walkDir(dir) {
    const files = fs.readdirSync(dir);
    for (const file of files) {
        const fullPath = path.join(dir, file);
        const stat = fs.statSync(fullPath);
        if (stat.isDirectory()) {
            if (file !== 'node_modules' && file !== '.git' && file !== 'vendor') {
                walkDir(fullPath);
            }
        } else {
            const ext = path.extname(file);
            if (['.php', '.js', '.sql'].includes(ext)) {
                processFile(fullPath);
            }
        }
    }
}

console.log('Starting comprehensive table rename...');

// Process SQL file separately if it's in the parent dir
if (fs.existsSync(sqlFile)) {
    processFile(sqlFile);
}

// Process all files in the highschool directory
walkDir(baseDir);

console.log('Renaming complete.');
