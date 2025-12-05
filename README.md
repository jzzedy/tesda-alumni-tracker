# TESDA Alumni Tracker System

A comprehensive web-based system for tracking TESDA (Technical Education and Skills Development Authority) alumni, managing job postings, and monitoring employment outcomes.

## Features

### For Alumni
- Profile management with complete personal information
- View and apply for job opportunities
- Track job applications
- Upload certificates and resumes
- Update employment status and records

### For Administrators
- Manage alumni profiles
- Post and manage job opportunities
- View employment statistics and analytics
- Generate reports on alumni outcomes
- Track training programs and certifications

### For Superadmin
- Manage admin accounts
- System-wide settings and configuration
- Complete oversight of all system operations

## Tech Stack

- **Backend:** PHP 8.x
- **Database:** MySQL
- **Frontend:** Bootstrap 5.3.0, JavaScript
- **Icons:** Bootstrap Icons
- **Charts:** Chart.js

## Local Development Setup

### Prerequisites
- XAMPP (or any PHP 8.x + MySQL stack)
- Web browser

### Installation

1. Clone this repository to your XAMPP htdocs folder:
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/YOUR_USERNAME/tesda-alumni-tracker.git
   ```

2. Start Apache and MySQL in XAMPP Control Panel

3. Create the database:
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create a new database named `tesda_alumni_db`
   - Import `tesda_alumni_db.sql`

4. Access the system:
   - URL: http://localhost/tesda-alumni-tracker

### Default Login Credentials

**Superadmin:**
- Email: superadmin@tesda.gov.ph
- Password: superadmin123

**Admin:**
- Email: admin@tesda.gov.ph
- Password: admin123

**Alumni (Test Account):**
- Email: test@gmail.com
- Password: password123

**⚠️ IMPORTANT:** Change these passwords immediately after first login!

## Deployment

See [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md) for detailed deployment instructions for:
- Railway.app (Recommended)
- InfinityFree
- 000webhost
- DigitalOcean

## Project Structure

```
tesda-alumni-tracker/
├── admin/              # Admin dashboard and features
├── alumni/             # Alumni portal
├── assets/             # CSS, JS, images
├── config/             # Database configuration
├── includes/           # Shared PHP includes
├── superadmin/         # Superadmin panel
├── uploads/            # User uploaded files
├── vendor/             # Third-party libraries
├── login.php           # Login page
├── register.php        # Alumni registration
└── index.php           # Landing page
```

## Security Features

- Password hashing with bcrypt
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- Role-based access control
- Session management
- File upload validation

## Contributing

This is a student project. Contributions and suggestions are welcome!

## License

This project is developed for educational purposes.

## Support

For issues and questions, please open an issue on GitHub.
