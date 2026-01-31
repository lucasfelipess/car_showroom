# Car Showroom (PHP + MySQL)

This is a PHP/MySQL car showroom web application built for a university assignment.
It includes an inventory page, enquiry form, finance calculator, contact page, and an admin page
restricted to a specific Google account.

## Requirements
- XAMPP (Apache + MySQL)
- Web browser
- Internet connection (only required for Google Sign-In and email sending)

## Setup (XAMPP)

1. Copy the project folder to:
   - Windows: C:\xampp\htdocs\car_showroom

2. Database import
   - Start Apache and MySQL in XAMPP
   - Open http://localhost/phpmyadmin
   - Create a database named: car_showroom
   - Import the SQL file (provided with the submission) into this database

3. Configuration files
   - Copy:
     - google_config.example.php  ->  google_config.php
     - email_config.example.php   ->  email_config.php
   - Open the new files and fill in your own credentials:
     - Google OAuth Client ID / Secret + redirect URL
     - SMTP settings (Gmail app password recommended)

4. Run the project
   - Open: http://localhost/car_showroom

## Notes
- Admin access is restricted to the configured admin Google account.
- Email sending depends on valid SMTP credentials and internet access.
