STREAMWAVE - OTT SUBSCRIPTION MANAGEMENT SYSTEM
FULL PHP + MYSQL ACADEMIC PROJECT

TECHNOLOGIES
- Frontend: HTML5, CSS3, JavaScript
- Backend: PHP 8+
- Database: MySQL / MariaDB
- Local server: XAMPP

FEATURES
1. User registration with unique email validation.
2. Secure login using PHP password_hash/password_verify.
3. Three database-driven plans: Mobile, Standard and Premium.
4. Subscription activation and plan change.
5. Subscription cancellation.
6. Payment history with unique demo transaction references.
7. Invoice generation and print option.
8. Session-based authentication, prepared SQL statements and CSRF token checks.

DATABASE TABLES
users                 - customer account details and password hashes
subscription_plans    - plan price, duration, quality and device limit
subscriptions         - customer plan and subscription dates/status
payments              - demo payment records and transaction references
invoices              - invoice number linked to a payment

INSTALLATION IN XAMPP
1. Extract this folder into C:\xampp\htdocs\
   The folder should be C:\xampp\htdocs\StreamWave_OTT_Full_Project\
2. Open XAMPP Control Panel and start Apache and MySQL.
3. Open http://localhost/phpmyadmin
4. Select Import, choose database.sql from this folder, and click Import.
   It creates the streamwave_ott database and inserts the three plans.
5. If your MySQL username/password is different, edit config/database.php.
   Default XAMPP values are user root and blank password.
6. Open:
   http://localhost/StreamWave_OTT_Full_Project/

HOW TO TEST
1. Click Join Now and create an account.
2. Choose a plan and click Create Account.
3. Confirm Demo Subscription. This activates the subscription and records a demo payment.
4. Dashboard shows the active plan and payment history.
5. Click View invoice to print the invoice.
6. Change Plan to activate another plan, or Cancel Subscription to cancel.

IMPORTANT PAYMENT NOTE
This is an academic demonstration. The Confirm Demo Subscription button does NOT
charge money, connect to a bank, or process a real payment. Never enter card or CVV
details. For real payment processing, integrate a provider such as Razorpay/Stripe
and verify the payment signature on the server before activating a subscription.

SECURITY / PRODUCTION NOTES
- Passwords are stored as hashes, not plain text.
- SQL uses PDO prepared statements.
- Forms use CSRF tokens.
- User-specific dashboard, payment and invoice records are access-controlled.
- For production, add HTTPS, rate limiting, email verification, password reset,
  stronger session/cookie configuration, audit logging and a real payment gateway.
