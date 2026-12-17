# Final_Project : School Internship Management Platform (PHP)

PHP and MySQL web application (XAMPP) to manage the internship process between the school, students, and companies.

=> Workflow
There are three entity : 
1. The School manages the student list, tracks internship search progress, and sends notifications/reminders to students who have not found an internship yet. At the end, it reviews the private offer and approves/rejects it before generating the internship agreement.
2. The Student logs in to enter their personal details and submits the contact details of the internship supervisor so that the latter can log in
3. The Company logs in and enters the specific details of the work placement offer (supervisor, location, salary, working hours...) to draw up the internship agreement

=> Team (3 Members)
- Member 1 : Agoapper
- Member 2 : muditbhatia01
- Member 3 : Kenrzq

=> Local setup 
- XAMPP :  (Apache + MySQL + PHP)
- A Brevo account (to send email notifications)

=> Project Structure
- school/ — School dashboard, user management (CRUD), and offer review
- student/ — Student dashboard and completed internships view
- info_SQL/ — Database schema and documentation
- API/ — External integrations



Steps : 
1. Clone / copy the repository into your XAMPP /htdocs folder
2. Start Apache and MySQL from the XAMPP Control Panel
3. Open phpMyAdmin http://localhost/phpmyadmin, create a database named db_internship_platform, and copy the file named " SQL_resume "
4. Create the file `API/mail_config.php` (this file is ignored by Git so API keys keep private) and add your Brevo credentials:
   <?php
// API/mail_config.php 

define('BREVO_API_KEY', 'your_brevo_api_key');
define('MAIL_SENDER_EMAIL', 'your_sender_email');
define('MAIL_SENDER_NAME', 'Internship Platform');

5. Create a seeds/ folder and add seeds_example.php with your own local passwords to create your school administrator




