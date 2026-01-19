# Dance Academy Management System

## 📋 Project Overview

A comprehensive web-based Dance Academy Management System with video module, built using PHP, HTML, CSS, MySQL, and XAMPP. Features separate portals for Admin, Instructors, and Students with Netflix-inspired UI.

## 🎯 Features

### Admin Portal

- Dashboard with KPIs (total videos, students, watch hours, top students, progress metrics)
- Master Data Management (categories, instructors, students)
- Class/Video Upload with category assignment and student access control
- Student Registration Approval System
- Performance Analytics (detailed student progress and attendance)
- Video Comment Moderation
- User Data Management (edit student details, change categories)
- Forgot Password with Email OTP

### Instructor Portal

- View assigned classes and students
- Upload tutorial/performance videos
- Mark student attendance
- Update class progress
- View and respond to video comments
- Forgot Password with Email OTP

### Student Portal

- Registration with category selection
- Secure Login with Forgot Password (Email OTP)
- Dashboard showing personal progress and attendance
- Video streaming (no download)
- Comment on videos
- View class schedules and notices
- Category-filtered class access

## 📁 Project Structure

```
dance_academy/
├── config/
│   ├── database.php          # Database connection
│   ├── smtp_config.php       # Email configuration
│   └── constants.php         # App constants
├── includes/
│   ├── header.php            # Common header
│   ├── footer.php            # Common footer
│   └── functions.php         # Utility functions
├── assets/
│   ├── css/
│   │   └── style.css         # Main stylesheet
│   ├── js/
│   │   └── main.js           # JavaScript functions
│   └── images/
│       └── logo.png          # Logo and images
├── uploads/
│   └── videos/               # Uploaded video files
├── admin/
│   ├── index.php             # Admin login
│   ├── dashboard.php         # Admin dashboard
│   ├── master_data.php       # Category & user management
│   ├── upload_video.php      # Video upload
│   ├── approve_students.php  # Student approval
│   ├── performance.php       # Performance analytics
│   ├── manage_students.php   # Edit student data
│   └── forgot_password.php   # Password reset
├── instructor/
│   ├── index.php             # Instructor login
│   ├── dashboard.php         # Instructor dashboard
│   ├── upload_video.php      # Upload videos
│   ├── attendance.php        # Mark attendance
│   └── forgot_password.php   # Password reset
├── student/
│   ├── index.php             # Student login
│   ├── register.php          # Student registration
│   ├── dashboard.php         # Student dashboard
│   ├── watch_video.php       # Video player
│   ├── profile.php           # View profile
│   └── forgot_password.php   # Password reset
├── api/
│   ├── send_otp.php          # OTP generation & email
│   ├── verify_otp.php        # OTP verification
│   ├── submit_comment.php    # Video comments
│   └── mark_attendance.php   # Attendance API
├── index.php                 # Landing page
└── logout.php                # Logout handler
```

## 🗄️ Database Schema

### Tables (as per your images)

1. **users** - Main user authentication
2. **students** - Student-specific data
3. **instructors** - Instructor-specific data
4. **classes** - Class/Video information
5. **enrollments** - Student-class relationships
6. **categories** - Video categories
7. **attendance** - Attendance records
8. **comments** - Video comments
9. **watch_history** - Video viewing tracking
10. **otp_tokens** - Password reset tokens

## 🚀 Installation Guide

### Prerequisites

- XAMPP (Apache + MySQL + PHP 7.4+)
- Modern web browser
- SMTP email account (Gmail recommended)

### Step 1: Install XAMPP

1. Download and install XAMPP from https://www.apachefriends.org
2. Start Apache and MySQL services

### Step 2: Setup Database

1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Create database: `dance_academy`
3. Import the SQL file: `database/dance_academy.sql`

### Step 3: Configure Application

1. Extract project to `C:\xampp\htdocs\dance_academy\`
2. Edit `config/database.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'dance_academy');
   ```
3. Edit `config/smtp_config.php` with your email credentials

### Step 4: Access Application

- Landing Page: http://localhost/dance_academy/
- Admin Login: http://localhost/dance_academy/admin/
- Instructor Login: http://localhost/dance_academy/instructor/
- Student Login: http://localhost/dance_academy/student/

### Default Login Credentials

**Admin:**

- Username: admin
- Password: admin123

## ⚙️ Configuration

### SMTP Email Setup (Gmail)

```php
// config/smtp_config.php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
define('SMTP_FROM', 'your-email@gmail.com');
define('SMTP_FROM_NAME', 'Dance Academy');
```

**Gmail App Password Setup:**

1. Enable 2-Factor Authentication
2. Generate App Password: https://myaccount.google.com/apppasswords
3. Use generated password in SMTP_PASS

### Video Upload Settings

```php
// config/constants.php
define('MAX_VIDEO_SIZE', 500 * 1024 * 1024); // 500MB
define('ALLOWED_VIDEO_TYPES', ['mp4', 'avi', 'mov', 'wmv']);
define('VIDEO_UPLOAD_PATH', '../uploads/videos/');
```

## 🎨 Theme & Design

### Color Scheme (Blue & White - Netflix Style)

- Primary Blue: #0066cc
- Dark Blue: #003d7a
- Light Blue: #4d94ff
- Background: #141414 (dark sections)
- White: #ffffff
- Light Gray: #f5f5f5

### Key UI Components

- Netflix-style video thumbnails
- Responsive grid layouts
- Modal dialogs for forms
- Progress bars for watch tracking
- Card-based dashboards

## 🔐 Security Features

1. **Password Encryption**: bcrypt hashing
2. **SQL Injection Prevention**: Prepared statements
3. **XSS Protection**: htmlspecialchars()
4. **CSRF Protection**: Token validation
5. **Session Security**: Secure session handling
6. **OTP Authentication**: Time-limited OTPs (10 minutes)
7. **Video Protection**: No direct download links

## 📊 Database Indexes

For optimal performance:

- Primary Keys: All ID fields
- Foreign Keys: user_id, student_id, class_id, instructor_id
- Indexes: email, username, status, category_id

## 🧪 Testing

### Test Accounts

Create test accounts for each role:

1. Admin: admin / admin123
2. Instructor: instructor1 / pass123
3. Student: student1 / pass123

### Test Scenarios

- [ ] Admin can approve student registrations
- [ ] Admin can upload videos and assign to categories
- [ ] Student sees only their category videos
- [ ] Video streaming works (no download)
- [ ] Comments system functions
- [ ] Attendance marking works
- [ ] OTP email delivery successful
- [ ] Password reset flow complete
- [ ] Dashboard KPIs accurate
- [ ] Performance analytics display correctly

## 📱 Browser Compatibility

- Chrome 90+ ✅
- Firefox 88+ ✅
- Safari 14+ ✅
- Edge 90+ ✅

## 🐛 Troubleshooting

### Common Issues

**Email not sending:**

- Check SMTP credentials
- Enable "Less secure app access" for Gmail
- Verify firewall settings

**Video upload fails:**

- Check PHP upload_max_filesize in php.ini
- Verify folder permissions (uploads/videos/)
- Ensure sufficient disk space

**Database connection error:**

- Verify MySQL is running
- Check database credentials
- Ensure database exists

**Session issues:**

- Clear browser cookies
- Check session.save_path in php.ini

## 📈 Future Enhancements

- [ ] Live streaming classes
- [ ] Video quality selection
- [ ] Subtitle support
- [ ] Mobile app integration
- [ ] Payment gateway
- [ ] Certificate generation
- [ ] Push notifications
- [ ] Social media sharing

## 👨‍💻 Development Guidelines

### Code Standards

- Use meaningful variable names
- Comment complex logic
- Follow PSR-12 coding standards
- Sanitize all user inputs
- Use prepared statements for queries

### Git Workflow

```bash
git clone [repository-url]
git checkout -b feature/new-feature
# Make changes
git commit -m "Add: new feature description"
git push origin feature/new-feature
```

## 📄 License

This project is developed for educational purposes.

## 🤝 Support

For issues and questions:

- Create an issue in the repository
- Email: support@danceacademy.com

## 🙏 Credits

- Netflix UI inspiration
- Video.js for video player
- PHPMailer for email functionality

---

**Version:** 1.0.0  
**Last Updated:** January 2026  
**Developer:** [Your Name]
