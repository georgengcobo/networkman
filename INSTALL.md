# Installation Checklist

## Pre-Installation
- [ ] XAMPP installed and running
- [ ] PHP 7.4+ available
- [ ] MySQL running
- [ ] phpMyAdmin accessible

## Installation Steps

### 1. Project Setup
- [ ] networkman folder created at `c:\xamppv2\htdocs\networkman`
- [ ] All files extracted/copied correctly
- [ ] Folder structure verified

### 2. Database Setup
- [ ] MySQL running
- [ ] Open phpMyAdmin (http://localhost/phpmyadmin)
- [ ] Import `db_setup.sql`
- [ ] Verify networkman database created
- [ ] Verify all tables created
- [ ] Verify default data inserted (admin user, statuses)

### 3. Configuration
- [ ] Review `config.php`
- [ ] Update database credentials if needed (currently: root/no password)
- [ ] Update JWT_SECRET with strong random key
- [ ] Update SMS_API_ENDPOINT (if using SMS)

### 4. Access Test
- [ ] Navigate to: http://localhost/networkman/public/login.html
- [ ] Login page loads correctly
- [ ] Demo credentials work (admin/admin123)
- [ ] Redirects to dashboard after login

### 5. Core Features Test
- [ ] Dashboard loads
- [ ] Customer list displays
- [ ] Can view customer details
- [ ] Can record payment
- [ ] Can send SMS
- [ ] Admin pages load (if admin user)

### 6. Post-Installation
- [ ] Change admin password
- [ ] Create new admin user
- [ ] Review audit logs
- [ ] Backup database
- [ ] Document setup details

## Post-Installation Customization

### Database
- [ ] Add your first customer(s)
- [ ] Add customer devices
- [ ] Record initial payments
- [ ] Review status options

### Users
- [ ] Create additional users
- [ ] Set up roles appropriately
- [ ] Test role-based access

### SMS (Optional)
- [ ] Sign up for SMS provider (Twilio, etc.)
- [ ] Get API credentials
- [ ] Update config.php with credentials
- [ ] Implement API integration in admin.php
- [ ] Test SMS sending

### Customization
- [ ] Add custom contract statuses
- [ ] Create SMS templates
- [ ] Customize CSS colors if desired
- [ ] Update any branding/company info

## Production Deployment (When Ready)

### Security
- [ ] Change all default passwords
- [ ] Update JWT_SECRET
- [ ] Enable HTTPS/SSL
- [ ] Configure firewall rules
- [ ] Review CORS settings

### Database
- [ ] Set up automated backups
- [ ] Test backup/restore process
- [ ] Secure database credentials
- [ ] Create database user with limited permissions

### Server
- [ ] Update PHP configuration
- [ ] Enable security headers
- [ ] Set up error logging
- [ ] Configure log rotation
- [ ] Set up monitoring/alerts

### Testing
- [ ] Full user workflow test
- [ ] Payment recording flow
- [ ] SMS sending flow
- [ ] Admin functions
- [ ] Error handling
- [ ] Performance testing

## Troubleshooting During Setup

### Database Connection Error
```
Solution:
1. Verify MySQL is running (check XAMPP panel)
2. Verify credentials in config.php
3. Ensure networkman database was imported
```

### Page Not Loading
```
Solution:
1. Check Apache is running (XAMPP panel)
2. Verify file permissions
3. Clear browser cache
4. Check browser console for errors
```

### Login Not Working
```
Solution:
1. Verify admin user in database (phpMyAdmin > users table)
2. Check JWT_SECRET is set correctly
3. Clear cookies and try again
4. Check browser console for error details
```

### API Errors
```
Solution:
1. Check Authorization header in Network tab
2. Verify JWT token is valid
3. Check server error logs
4. Review API endpoint paths
```

## Files Included

### Core Application
- [✓] config.php - Database and app config
- [✓] db_setup.sql - Database schema

### API Files (api/)
- [✓] auth.php - Authentication
- [✓] customers.php - Customer/device/payment APIs
- [✓] admin.php - Admin and SMS APIs
- [✓] jwt.php - JWT token handling
- [✓] middleware.php - Auth/CORS middleware

### Frontend (public/)
- [✓] login.html - Login page
- [✓] dashboard.html - Main dashboard
- [✓] customers.html - Customer list/management
- [✓] payments.html - Payment recording
- [✓] sms.html - SMS sending
- [✓] admin/users.html - User management
- [✓] admin/reports.html - Reports
- [✓] admin/statuses.html - Status management
- [✓] css/style.css - Styling
- [✓] js/utils.js - Utility functions
- [✓] js/auth.js - Auth page scripts
- [✓] js/dashboard.js - Dashboard scripts
- [✓] js/customers.js - Customer page scripts
- [✓] js/admin-users.js - Admin scripts

### Documentation
- [✓] README.md - Full documentation
- [✓] QUICKSTART.md - Quick start guide
- [✓] INSTALL.md - This file

## Support

If you encounter issues:
1. Check the troubleshooting section above
2. Review error messages in browser console (F12)
3. Check XAMPP error logs
4. Review README.md for detailed info
5. Check database in phpMyAdmin

---

**Installation Complete!** ✅

You're ready to start tracking payments and contracts with NetworkMan!
