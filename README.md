# NetworkMan - Payment & Contract Management System

A comprehensive web-based payment and contract management system built with PHP, JavaScript, Bootstrap, and MySQL. NetworkMan helps you track customer payments, manage service contracts, and send automated payment reminders via SMS.

## Features

### Core Features
- **JWT-based Authentication**: Secure login with JWT tokens
- **Dashboard**: Real-time statistics and customer overview
  - Total customers count
  - Missing payments indicator
  - Scrollable data table with payment status highlighting
- **Customer Management**
  - View customer profiles
  - Manage customer devices/contracts
  - Track payment history per device
  - Add/remove devices
  - Update contract status with comments
- **Payment Tracking**
  - Record payments per device
  - Track payment methods (cash, cheque, bank transfer, mobile money)
  - View payment history and trends
- **SMS Reminders**
  - Send payment reminder SMS to customers
  - Customizable SMS templates stored in database
  - Template variable substitution

### Admin Features
- **User Management**
  - Add/remove users
  - Block/unblock users
  - Change user passwords
  - View active sessions
  - Role-based access (admin/user)
- **Contract Status Management**
  - Manage status lookup table
  - Add/remove contract statuses
  - Default statuses: Active (1 Device), Active (2 Devices), Inactive (Removed), Inactive (Stolen)
  - Status-specific color coding
- **Audit Logging**
  - Track all system changes
  - Log user actions (login, logout, create, update, delete)
  - Record before/after values for audits
- **Reports**
  - Payment history reports
  - Audit log viewer
  - Customer statistics
  - SMS sent logs

## Project Structure

```
networkman/
├── config.php                 # Database and app configuration
├── db_setup.sql              # Database schema and initialization
├── api/
│   ├── auth.php              # Login/logout endpoints
│   ├── customers.php         # Customer and device APIs
│   ├── admin.php             # Admin APIs (users, statuses, SMS)
│   ├── jwt.php               # JWT token handling
│   └── middleware.php        # Authentication and CORS middleware
├── public/
│   ├── login.html            # Login page
│   ├── dashboard.html        # Main dashboard
│   ├── customers.html        # Customer list and details
│   ├── payments.html         # Payment recording
│   ├── sms.html              # SMS template sending
│   ├── admin/
│   │   ├── users.html        # User management
│   │   ├── reports.html      # Reports
│   │   └── statuses.html     # Status lookup management
│   ├── js/
│   │   ├── utils.js          # Common utility functions
│   │   ├── auth.js           # Login page scripts
│   │   ├── dashboard.js      # Dashboard scripts
│   │   ├── customers.js      # Customer page scripts
│   │   └── admin-users.js    # Admin user management scripts
│   └── css/
│       └── style.css         # Main stylesheet
└── assets/                   # Static assets (images, etc.)
```

## Database Schema

### Key Tables
- **users**: System users with roles (admin/user)
- **customers**: Customer information
- **devices**: Customer service devices/contracts
- **contract_statuses**: Status lookup table
- **payments**: Payment records
- **device_status_history**: Track status changes with comments
- **sms_templates**: SMS template messages
- **sms_logs**: Log of SMS sent
- **audit_logs**: Complete audit trail
- **user_sessions**: Track active user sessions

## Installation

### Prerequisites
- PHP 7.4+
- MySQL 5.7+
- XAMPP (or similar PHP/MySQL environment)
- Bootstrap 5.1.3 CDN access

### Setup Steps

1. **Clone/Extract the project**
   ```bash
   # Copy the networkman folder to c:\xamppv2\htdocs\
   ```

2. **Create the database**
   - Open phpMyAdmin (usually at http://localhost/phpmyadmin)
   - Import the `db_setup.sql` file to create the database and tables
   - OR run the SQL manually:
   ```sql
   mysql -u root -p < db_setup.sql
   ```

3. **Configure the application**
   - Edit `config.php` and update database credentials if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', ''); // Your MySQL password
   define('DB_NAME', 'networkman');
   ```

4. **Set JWT Secret**
   - Update `config.php` with a strong JWT secret:
   ```php
   define('JWT_SECRET', 'your_super_secret_jwt_key_change_this_in_production');
   ```

5. **Access the application**
   - Navigate to: `http://localhost/networkman/public/login.html`

### Default Credentials
- **Username**: `admin`
- **Password**: `admin123`

⚠️ **Security Note**: Change the admin password immediately after first login!

## API Endpoints

### Authentication
- `POST /api/auth.php` - Login
- `POST /api/auth.php?action=logout` - Logout

### Customers & Devices
- `GET /api/customers.php` - Get all customers
- `GET /api/customers.php?id={id}` - Get customer details
- `POST /api/customers.php?action=device` - Add device
- `PUT /api/customers.php?action=device_status&id={id}` - Update device status
- `DELETE /api/customers.php?action=device&id={id}` - Delete device

### Payments
- `POST /api/customers.php?action=payment` - Record payment
- `GET /api/customers.php?action=payment_history&device_id={id}` - Get payment history

### Admin Functions
- `GET /api/admin.php?action=users` - Get all users
- `POST /api/admin.php?action=add_user` - Add user
- `PUT /api/admin.php?action=update_user&id={id}` - Update user
- `POST /api/admin.php?action=send_sms` - Send SMS

## Usage Guide

### Recording a Payment
1. Go to **Payments** page
2. Select customer and device
3. Enter payment date, amount, and method
4. Submit to record payment

### Sending SMS Reminders
1. Go to **Send SMS** page
2. Select customer and device
3. Choose SMS template
4. Review message preview
5. Send SMS

### Managing Users (Admin Only)
1. Go to **Admin > User Management**
2. View all users and active sessions
3. Add new users, change passwords, block/unblock users

### Managing Contract Statuses (Admin Only)
1. Go to **Admin > Status Lookup**
2. Add new statuses or delete existing ones
3. Set color codes for visual identification

## SMS Integration

The SMS sending feature is currently set to log messages to the database. To enable actual SMS delivery:

1. Update the `send-sms` endpoint in `api/admin.php`
2. Add your SMS API integration (Twilio, AWS SNS, etc.)
3. Update the SMS_API_ENDPOINT and SMS_API_KEY in `config.php`

Example integration template:
```php
// In api/admin.php, replace the TODO comment with:
$response = file_get_contents(SMS_API_ENDPOINT, false, stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/json\r\nAuthorization: Bearer ' . SMS_API_KEY,
        'content' => json_encode([
            'phone' => $device['phone'],
            'message' => $message
        ])
    ]
]));
```

## Security Features

- **JWT Token Authentication**: All endpoints except login require valid JWT
- **Password Hashing**: User passwords hashed with bcrypt
- **Audit Logging**: Track all changes and user actions
- **Session Management**: Track active user sessions
- **CORS Protection**: Configurable allowed origins
- **SQL Injection Prevention**: Prepared statements throughout
- **Role-Based Access Control**: Admin-only functions protected

## Customization

### Adding New Statuses
Statuses can be added through the admin interface without code changes. They automatically populate the dropdown menus.

### Modifying SMS Templates
Add or modify SMS templates in the admin panel. Support variables:
- `{customer_name}` - Customer name
- `{amount}` - Device monthly amount
- `{status}` - Current device status
- `{due_date}` - Due date (add if needed)

### Styling Changes
Edit `public/css/style.css` to customize colors, fonts, and layouts.

### Database Backups
Regularly backup your database:
```bash
mysqldump -u root -p networkman > backup_$(date +%Y%m%d_%H%M%S).sql
```

## Troubleshooting

### Login Issues
- Check database connection in `config.php`
- Verify MySQL is running
- Clear browser cache and cookies
- Check JWT_SECRET is set correctly

### API Errors
- Check browser console for detailed error messages
- Verify authentication token is valid
- Check API response in Network tab
- Review server error logs

### Payment Not Recording
- Ensure device status is active
- Verify payment date is valid
- Check user permissions
- Review audit logs for errors

## Future Enhancements

- [ ] Advanced reporting with charts
- [ ] Bulk SMS sending
- [ ] Email notifications
- [ ] Invoice generation
- [ ] Payment plan tracking
- [ ] Customer communication history
- [ ] Multi-language support
- [ ] Mobile app
- [ ] Automated payment reminders (scheduled)
- [ ] Integration with popular SMS providers

## Support

For issues or feature requests, please document:
1. Steps to reproduce
2. Expected behavior
3. Actual behavior
4. Browser and PHP version
5. Relevant error messages from logs

## License

This project is provided as-is for use in your business.

## Notes

- Ensure XAMPP or equivalent is running before accessing the application
- The default admin account should be changed immediately
- Regularly review audit logs for security
- Keep the system updated with the latest PHP and MySQL versions
- Always test changes in a development environment first

---

**Version**: 1.0.0  
**Last Updated**: January 2026
