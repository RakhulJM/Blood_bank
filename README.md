# Blood Bank Management System

A comprehensive web-based blood bank management system built with PHP and MySQL.

## Features

- **Donor Management**: Registration, login, and profile management for blood donors
- **Hospital Management**: Hospital registration and blood request management
- **Admin Dashboard**: Complete system administration
- **Blood Request System**: Real-time blood request posting and tracking
- **Donation Tracking**: Complete donation history and analytics
- **Responsive Design**: Modern, mobile-friendly interface

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- XAMPP/WAMP/LAMP (recommended for local development)

## Installation

### 1. Download and Setup

1. Download or clone this project to your web server directory
2. For XAMPP: Place the project in `C:\xampp\htdocs\Blood_bank\Blood_bank\`
3. For WAMP: Place the project in `C:\wamp\www\Blood_bank\Blood_bank\`

### 2. Database Setup

1. Start your XAMPP/WAMP server
2. Open phpMyAdmin (usually at `http://localhost/phpmyadmin`)
3. **Option A - Using the setup script (Recommended):**
   - Navigate to `http://localhost/Blood_bank/Blood_bank/setup_database.php`
   - The script will automatically create the database and tables
   
4. **Option B - Manual setup:**
   - Create a new database named `bloodbank`
   - Import the `database_setup.sql` file into the database

### 3. Configuration

1. Open `config.php` and verify the database settings:
   ```php
   $servername = "localhost";
   $username = "root";
   $password = "root"; // Change this to your MySQL password
   $dbname = "bloodbank";
   ```

2. If your MySQL password is different, update the `$password` variable in `config.php`

### 4. Access the Application

1. Open your web browser
2. Navigate to `http://localhost/Blood_bank/Blood_bank/`
3. You should see the Blood Bank homepage

## Default Login Credentials

### Admin
- **Username:** admin
- **Password:** admin123
- **Email:** admin@bloodbank.com

### Sample Donors
- **Email:** john@example.com, jane@example.com, mike@example.com
- **Password:** password

### Sample Hospitals
- **Email:** info@citygeneral.com, contact@metromedical.com, admin@regionalhealth.com
- **Password:** password

## User Types

### 1. Donors
- Register and create donor accounts
- View blood requests matching their blood group
- Accept or reject donation requests
- Track donation history
- Manage profile information

### 2. Hospitals
- Register hospital accounts
- Post blood requests
- Track request status
- View donor information
- Manage hospital settings

### 3. Admin
- Manage all donors and hospitals
- View system analytics
- Process blood requests
- System administration

## File Structure

```
Blood_bank/
├── index.php                 # Homepage
├── config.php               # Database configuration
├── database_setup.sql       # Database structure
├── setup_database.php       # Database setup script
├── donor_register.php       # Donor registration
├── donor_login.php          # Donor login
├── donor_dashboard.php      # Donor dashboard
├── hospital_register.php    # Hospital registration
├── hospital_login.php       # Hospital login
├── hospital_dashboard.php   # Hospital dashboard
├── admin_login.php          # Admin login
├── admin_dashboard.php      # Admin dashboard
├── logout.php               # Logout functionality
└── README.md               # This file
```

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check if MySQL is running
   - Verify database credentials in `config.php`
   - Ensure the `bloodbank` database exists

2. **Page Not Found (404)**
   - Check if Apache/Nginx is running
   - Verify the project is in the correct web directory
   - Check file permissions

3. **Permission Denied**
   - Ensure web server has read access to project files
   - Check file permissions (755 for directories, 644 for files)

4. **PHP Errors**
   - Check PHP error logs
   - Ensure PHP version is 7.4 or higher
   - Verify all required PHP extensions are installed

### Getting Help

If you encounter any issues:
1. Check the error logs in your web server
2. Verify all requirements are met
3. Ensure database setup was completed successfully
4. Check file permissions

## Security Notes

- Change default passwords after installation
- Use strong passwords for production
- Keep the system updated
- Regular database backups recommended

## License

This project is open source and available under the MIT License.

## Support

For support or questions, please check the troubleshooting section or create an issue in the project repository.

