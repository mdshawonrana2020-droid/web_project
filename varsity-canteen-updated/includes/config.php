<?php
// ---------- Database (XAMPP defaults: user "root", empty password) ----------
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'varsity_canteen');

// ---------- Gmail SMTP (sends the verification codes) ----------
// Easiest way: open http://localhost/varsity-canteen/setup.html on this computer and save
// the App Password there. (Or paste it below as SMTP_PASS.)
define('SMTP_HOST', 'ssl://smtp.gmail.com');
define('SMTP_PORT', 465);
define('SMTP_USER', 'mdshawonrana24@gmail.com');
define('SMTP_PASS', 'eeffmfgyfyvylziy');

// ---------- Staff registration key ----------
// A person must know this key to create a STAFF account. Change it before your demo!
define('STAFF_KEY', 'CANTEEN-STAFF-2026');

// ---------- Developer mode ----------
// false = real emails only. true = if SMTP is not configured, codes are written to includes/mail_log.txt.
define('DEV_MODE', false);
