# NetworkMan - Quick Start Guide

## Getting Started in 5 Minutes

### Step 1: Import Database
```sql
-- Open phpMyAdmin and paste this SQL or import db_setup.sql
-- The script will create:
-- ✓ networkman database
-- ✓ All required tables
-- ✓ Default statuses
-- ✓ Admin user (admin/admin123)
```

### Step 2: Access the Application
1. Start XAMPP (Apache + MySQL)
2. Navigate to: `http://localhost/networkman/public/login.html`

### Step 3: Login
- **Username**: `admin`
- **Password**: `admin123`

### Step 4: Explore Core Features

#### Dashboard
- View total customers and missing payments
- See customer list with payment status
- Click on customer row to see details

#### Add Your First Customer
1. Go to **Customers** page
2. (In future version, there will be an "Add Customer" button - for now, add via admin interface or SQL)

#### Record a Payment
1. Go to **Payments** page
2. Select customer and device
3. Enter amount and date
4. Submit payment

#### Send SMS Reminder
1. Go to **Send SMS** page
2. Select customer
3. Choose pre-built template
4. Send message (integrates with your SMS provider)

#### Admin Features
- **User Management**: Add/remove/block users
- **Status Lookup**: Customize contract statuses
- **Reports**: View payment history and audit logs

---

## Key Concepts

### Contract Statuses
The system includes 4 default statuses:
1. **Active - 1 Device** (Tracked for payments)
2. **Active - 2 Devices** (Tracked for payments)
3. **Inactive - Removed** (NOT tracked)
4. **Inactive - Stolen** (NOT tracked)

Only **active** statuses are flagged for missing payments.

### Payment Workflow
1. Customer has a device/service (device)
2. Each device has a monthly amount due
3. Payments are recorded per device
4. System shows which customers have outstanding payments
5. Send SMS reminders for overdue payments

### User Roles
- **Admin**: Full access + user/status management
- **User**: Can view customers, record payments, send SMS

### Audit Trail
Every action is logged:
- User login/logout
- Payment recorded
- Status changed (with comment)
- Device added/removed
- User added/removed

---

## Common Tasks

### Add a Customer
Currently, you need to add customers via:
1. **Option A**: Direct SQL insert (recommended for bulk)
2. **Option B**: Through admin interface (add later)

**SQL Example**:
```sql
INSERT INTO customers (name, phone, email, account_number, city, postal_code)
VALUES ('John Smith', '2551234567', 'john@example.com', 'ACCT001', 'City', '12345');
```

### Add a Device to Customer
1. Go to **Customers**
2. Click "View" on customer
3. Click "Add Device" button
4. Enter device name and monthly amount
5. Submit

### Change Device Status
1. Go to **Customers**
2. Click "View" on customer
3. In devices table, click the status change icon
4. Enter comment and new status
5. Status change is logged with comment and timestamp

### Send Payment Reminder
1. Go to **Send SMS**
2. Select customer → device → template
3. Review preview
4. Click "Send SMS"
5. Message is logged (ready for SMS provider integration)

### View Payment History
1. Go to **Customers**
2. Click "View" on customer
3. In devices table, click history icon
4. See all payments for that device with dates and amounts

### Create New User
1. Go to **Admin > User Management**
2. Click "Add User"
3. Enter username, password, email, full name
4. Select role (admin or user)
5. Click "Add User"

### Block/Unblock User
1. Go to **Admin > User Management**
2. In user table, click lock/unlock icon
3. User can/cannot login depending on block status

### Add New Contract Status
1. Go to **Admin > Status Lookup**
2. Click "Add Status"
3. Enter status name, description
4. Check "Is Active Contract" if payments should be tracked
5. Select color for visual identification
6. Save

---

## API Reference

All endpoints except login require Authorization header:
```
Authorization: Bearer {jwt_token}
```

### Authentication
```
POST /api/auth.php
{
  "username": "admin",
  "password": "admin123"
}

Response:
{
  "success": true,
  "data": {
    "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "user": { "id": 1, "username": "admin", "role": "admin" }
  }
}
```

### Get Dashboard Stats
```
GET /api/customers.php (path: dashboard/stats)
Authorization: Bearer {token}

Response:
{
  "total_customers": 15,
  "total_missing_payments": 3,
  "timestamp": "2026-01-16 10:30:00"
}
```

### Get All Customers
```
GET /api/customers.php
Authorization: Bearer {token}

Response: [
  {
    "id": 1,
    "name": "John Smith",
    "phone": "2551234567",
    "account_number": "ACCT001",
    "device_count": 2,
    "amount_due": 500.00,
    "latest_status": "Active - 1 Device"
  }
]
```

### Record Payment
```
POST /api/customers.php (path: payments)
Authorization: Bearer {token}

{
  "device_id": 1,
  "payment_date": "2026-01-16",
  "amount": 100.00,
  "payment_method": "cash",
  "reference_number": "REF123",
  "notes": "Payment received"
}
```

### Send SMS
```
POST /api/admin.php (path: send-sms)
Authorization: Bearer {token}

{
  "device_id": 1,
  "template_id": 1
}

Response:
{
  "sms_id": 15,
  "message": "Hello John Smith, amount due: $100.00",
  "phone": "+2551234567"
}
```

---

## Security Setup

### Change Admin Password
1. Login with admin/admin123
2. Go to **Admin > User Management**
3. Find admin user
4. Click the lock icon to change password
5. Enter new strong password

### Change JWT Secret
Edit `config.php`:
```php
// Change this to a strong random string
define('JWT_SECRET', 'your_super_secret_jwt_key_change_this_in_production');
```

### Database Backup
```bash
# Windows command line
mysqldump -u root -p networkman > backup_2026_01_16.sql
```

### Enable HTTPS in Production
Update allowed origins in `config.php`:
```php
define('ALLOWED_ORIGINS', ['https://yourdomain.com']);
```

---

## Troubleshooting

### "Database connection failed"
- Check MySQL is running
- Verify credentials in `config.php`
- Ensure networkman database exists

### "Invalid or expired token"
- Login again to get new token
- Check JWT_SECRET hasn't changed
- Clear browser cache

### SMS not sending
- SMS feature logs to database only
- Implement your SMS API provider
- See SMS Integration section in README

### Login page appears blank
- Check browser console (F12)
- Ensure public/login.html is accessible
- Verify JavaScript is enabled

### Customers table is empty
- You need to add customers (see "Add a Customer" above)
- Database is ready but has no customer data yet

---

## Next Steps

1. ✅ Set up database
2. ✅ Login and explore
3. ⬜ Add your first customer
4. ⬜ Add devices to customer
5. ⬜ Record a payment
6. ⬜ Create additional users
7. ⬜ Integrate SMS provider
8. ⬜ Customize status list for your business
9. ⬜ Set up backups
10. ⬜ Move to production

---

## Support Resources

- **README.md**: Full feature documentation
- **Database Schema**: See db_setup.sql
- **API Endpoints**: See individual API PHP files
- **Browser Console**: (F12) for JavaScript errors
- **Server Logs**: Check XAMPP error logs

---

Happy tracking! 🚀
