# Varsity Canteen Pre-Order System v2 (XAMPP: PHP + MySQL)

## Run
1. XAMPP Control Panel -> start **Apache** and **MySQL**.
2. Copy the `varsity-canteen` folder to `C:\xampp\htdocs\`.
3. Open http://localhost/varsity-canteen/setup.html  (on the XAMPP computer) and save the Gmail
   App Password for mdshawonrana24@gmail.com, then press "Send test email".
4. Open http://localhost/varsity-canteen/login.html

## Roles
- **Student**: register as Student -> email code -> login -> order food, track orders.
- **Staff**: register as Staff using the Staff Access Key (see includes/config.php, STAFF_KEY) -> email code -> login.
  Staff dashboard: Orders, Menu, Purchases, Reports (daily / weekly / monthly sales & purchase history).
Students cannot open the staff dashboard and staff cannot place student orders; the server checks the role on every request.
