SECONDARY SCHOOL MANAGEMENT SYSTEM (PHP + MySQL + XAMPP)

REQUIREMENTS
- Windows with XAMPP (Apache and MySQL)
- A browser and a code editor such as VS Code

INSTALLATION
1. Extract this project folder into C:\xampp\htdocs\secondary_school
2. Start Apache and MySQL from XAMPP Control Panel.
3. Open http://localhost/phpmyadmin/
4. Click SQL and import/run database/schema.sql. If using the SQL tab, open schema.sql in VS Code, copy its contents, paste into the SQL tab, and click Go.
5. Check config/database.php. Default XAMPP often uses user root and a blank password. If yours is different, update these values.
6. Open http://localhost/secondary_school/setup_director.php
7. Create the director account using a strong unique password.
8. IMPORTANT: Delete setup_director.php after the director account is created.
9. Open http://localhost/secondary_school/auth/login.php and log in.
10. In Director dashboard, add students, subjects, and manage the academic year.
11. Enter results under Manage subjects and results.
12. Give each student their unique initial credentials privately. Students must change their password on first login.

MAIN RULES
- Public student sign-up is not provided; director creates student records and login accounts.
- Student ID and username must be unique.
- Student passwords are stored using PHP password_hash().
- A student can register only when enrollment_status is active and only once per academic year.
- The director controls which academic year is current.
- Students can view only their own results.
- Grades are limited to 9, 10, 11 and 12.

IMPORTANT SECURITY NOTES
- This starter project is for local development and learning. Before putting it on a public hosting service, configure HTTPS, a dedicated MySQL account with a strong password and limited permissions, backups, secure session cookie settings, access logging, and a review of all security requirements.
- Do not upload real student personal data to a public repository.
- Keep setup_director.php deleted after setup.
- Protect access to the XAMPP/phpMyAdmin administration pages.
- The database CHECK constraints require a modern MySQL/MariaDB version. XAMPP's recent versions support them.


UPGRADE: STUDENT PROFILE, FAYDA DOCUMENTS, COMPLAINTS, CLASS DIRECTORY
1. BACK UP your management_school database in phpMyAdmin before upgrading.
2. Copy the updated project files into C:\xampp\htdocs\secondary_school (keep config/database.php values for management_school).
3. In phpMyAdmin select management_school > SQL and import/run database/upgrade_student_features.sql ONCE. It adds nullable profile columns and a complaints table; it does not delete existing student/account/result rows.
4. Ensure PHP extensions fileinfo and openssl are enabled.
5. Keep storage/private_uploads outside public access. The included .htaccess denies direct web access on Apache. Do not move uploaded files into public folders.
6. Replace config/app_key.php key with your own random 64-character hex key before real use and keep a secure backup. Do not change it after Fayda numbers have been saved or they cannot be decrypted.
7. Login as Director. Use Student directory by class to search and print; Complaints and feedback to reply. Student users use registration to submit details and Fayda front/back photos; Complaints/feedback to message the Director.
SECURITY: Fayda IDs and student identity documents are highly sensitive. This is a local-development feature set, not a certified Fayda verification integration. It collects information and documents; it does not verify the ID against a government service. For real deployment use HTTPS, hardened server configuration, access audits, backups, consent and retention policies, and security review.

PHASE 1 - TEACHER MANAGEMENT (NEW)
==================================
This update adds teacher profiles, optional teacher login creation, teacher login routing, and teacher activation/deactivation. Existing student/director pages and records are retained.

IMPORTANT DATABASE STEP
1. Back up the management_school database in phpMyAdmin (Export > Quick > SQL).
2. Start Apache and MySQL in XAMPP.
3. Open http://localhost/phpmyadmin/ and select management_school.
4. Open the SQL tab, open database/upgrade_teacher_management.sql in a text editor, copy all its SQL, paste it into the SQL tab, and click Go.
5. Run this migration only once. It changes the users.role enum and adds teacher_record_id. Do not run it again if it has already completed successfully.
6. Confirm that a teachers table exists and users.role includes director, student, teacher.

INSTALL / UPDATE
- Extract this ZIP into C:\\xampp\\htdocs\\secondary_school.
- If Windows asks whether to replace files, choose Replace for files in this update. Do not delete your existing project folder or database.
- Keep config/app_key.php unchanged. Changing the encryption key can make existing protected Fayda data unreadable.
- Keep config/database.php pointing to your existing management_school database.

USE
- Log in as Director and open Teacher management from the Director dashboard.
- Add a teacher. Teacher code, first name and last name are required.
- To create a login at the same time, provide a unique username and an initial password of at least 8 characters. The teacher must change it on first login.
- You can also add the teacher profile first, then use Edit and provide username + password to create the login later.
- Deactivate / Activate disables / enables the linked login without deleting teacher records.
- Teachers sign in through the existing login page and are routed to their Teacher dashboard.

CURRENT SCOPE
This update implements the first Teacher Management step only. Teacher-to-subject/class assignment and attendance are subsequent Phase 1 steps and are not yet included. The teacher dashboard displays profile information until those modules are added.

SECURITY
Use HTTPS and a hardened database account before public hosting. Do not share student or teacher passwords. Give each teacher a unique login.
