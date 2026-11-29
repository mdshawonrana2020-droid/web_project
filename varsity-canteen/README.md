# Varsity Canteen Pre-Order System (XAMPP / PHP + MySQL)

## Setup
1. Install XAMPP. Open the XAMPP Control Panel and START both **Apache** and **MySQL**.
2. Copy this whole folder to `C:\xampp\htdocs\varsity-canteen`
   (Mac/Linux: `/Applications/XAMPP/htdocs/` or `/opt/lampp/htdocs/`).
3. Open http://localhost/varsity-canteen/  (if Apache uses port 8080: http://localhost:8080/varsity-canteen/)
   The database `varsity_canteen`, its tables and the 8 seed menu items are created automatically.
4. Register a student account -> enter the emailed code -> log in -> order.
5. Staff dashboard: http://localhost/varsity-canteen/staff.html  (PIN 1234)

## Gmail SMTP verification (sender: mdshawonrana24@gmail.com)
1. Turn on 2-Step Verification for that Google account.
2. Google Account > Security > App passwords > create one (16 characters).
3. Paste it into `includes/config.php` as `SMTP_PASS`.
If SMTP_PASS is empty or there is no internet, codes are written to `includes/mail_log.txt` so the demo still works.
