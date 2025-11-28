# School Event Calendar CMS

A comprehensive Content Management System for managing school events with a user-friendly calendar interface. Built with modern web technologies and designed for educational institutions.

## 🚀 Technologies Used

- **Backend:** PHP 7.4+, MySQL 5.7+
- **Frontend:** HTML5, CSS3, JavaScript (ES6+)
- **Database:** MySQL with PDO for secure database operations
- **Security:** CSRF protection, password hashing, session management
- **UI Framework:** Custom CSS with responsive design principles
- **Icons:** Font Awesome for modern iconography
- **Server:** Apache/Nginx compatible

## 📋 Project Overview

The School Event Calendar CMS is a robust web application designed to streamline event management for educational institutions. It provides administrators with powerful tools to create, organize, and manage school events while offering students, staff, and parents an intuitive calendar interface to view and search for upcoming events.

The system features a clean, modern design that works seamlessly across all devices, from desktop computers to mobile phones. Built with security in mind, it includes comprehensive authentication, input validation, and protection against common web vulnerabilities.

## ✨ Key Features

### 🔐 Secure Authentication System
- Administrator registration and login with password hashing
- Session management with CSRF protection
- Rate limiting for login attempts
- Secure logout functionality

### 📅 Comprehensive Event Management
- Create, edit, and delete events with rich details
- Event categorization with color coding
- Date and time management with validation
- Location tracking and description fields
- Soft delete functionality for data integrity

### 🗓️ Interactive Calendar Interface
- Monthly calendar view with event display
- Mobile-responsive design for all screen sizes
- Event details modal popup
- Today highlighting and month navigation
- Touch-friendly interface elements

### 🔍 Advanced Search & Filtering
- Real-time search by event title and description
- Filter by event category and date ranges
- Location-based search functionality
- Sort results by multiple criteria

### 📱 Responsive & Modern Design
- Mobile-first responsive design approach
- Clean, professional interface
- Smooth animations and transitions
- Consistent color scheme and typography
- Font Awesome icon integration

## 👥 User Roles

### **Administrators**
- **Full Access:** Create, edit, delete events and categories
- **User Management:** Register new admin accounts
- **System Control:** Access to dashboard and all management features
- **Data Management:** Oversee all calendar content and settings

### **Public Users (Students, Staff, Parents)**
- **View Access:** Browse calendar and view event details
- **Search Capability:** Use search and filter functions
- **Read-Only:** No modification permissions
- **Mobile Access:** Full functionality on mobile devices

## 📁 Project Structure

```
school-event-calendar/
├── admin/                  # Admin panel files
│   ├── dashboard.php      # Admin dashboard
│   ├── login.php          # Admin login
│   ├── register.php       # Admin registration
│   ├── events.php         # Event management
│   ├── add-event.php      # Add new event
│   ├── edit-event.php     # Edit event
│   ├── categories.php     # Category management
│   └── logout.php         # Logout functionality
├── css/                   # Stylesheets
│   └── style.css          # Main stylesheet
├── includes/              # PHP includes
│   └── config.php         # Configuration file
├── database/              # Database files
│   └── setup.sql          # Database schema
├── index.php              # Main calendar page
└── README.md              # Project documentation
```

## 🛠️ Setup Instructions

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Modern web browser

### 1. Download and Setup
1. Download or clone the project files
2. Upload to your web server directory (e.g., `htdocs/school-event-calendar/` or `www/school-event-calendar/`)
3. Ensure proper file permissions (755 for directories, 644 for files)
4. Access the application at `http://localhost/school-event-calendar/` (replace `school-event-calendar` with your actual folder name)

**Note:** The project is configured to work with `http://localhost/project_name`. If you access it via `http://localhost:8080/project_name`, it will automatically redirect to the standard port 80 URL.

### 2. Database Configuration
1. Create a MySQL database:
```sql
CREATE DATABASE school_event_calendar;
```

2. Import the database schema:
```bash
mysql -u username -p school_event_calendar < database/setup.sql
```

### 3. Application Configuration
1. Edit `includes/config.php` and update database settings:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'school_event_calendar');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```

2. Update timezone if needed:
```php
define('TIMEZONE', 'America/New_York');
```

3. Configure the base URL to match your project folder name:
```php
// If your project is in http://localhost/school-event-calendar/, set to '/school-event-calendar'
// If in root directory, set to '' or '/'
define('BASE_URL', '/school-event-calendar');
```

**Important:** The `.htaccess` file is configured to automatically redirect from `http://localhost:8080/project_name` to `http://localhost/project_name`. Make sure your Apache server has `mod_rewrite` enabled.

### 4. Default Login Credentials
- **Username:** admin
- **Password:** admin123
- **Important:** Change these credentials immediately after first login!

## 📖 Usage

### For Administrators

#### Accessing the Admin Panel
1. Navigate to `/admin/login.php`
2. Enter your credentials
3. Access the dashboard to manage events

#### Managing Events
1. **Add Event:** Click "Add New Event" from dashboard
2. **Edit Event:** Click the edit button next to any event
3. **Delete Event:** Click the delete button (soft-delete)
4. **Categories:** Manage event categories from Categories page

#### Event Management Fields
- **Title:** Required, up to 200 characters
- **Description:** Optional, detailed event information
- **Date:** Required, event date
- **Start/End Time:** Optional, event timing
- **Location:** Optional, event venue
- **Category:** Optional, for organization and filtering

### For Public Users

#### Viewing Events
1. Visit the main calendar page (`index.php`)
2. Navigate between months using arrow buttons
3. Click on events to view details

#### Searching Events
1. Use the search box on the main page for quick searches
2. Filter by category or date range
3. View events in chronological order

## 🎯 Intended Use

This School Event Calendar CMS is specifically designed for:

### **Educational Institutions**
- **Schools:** Elementary, middle, and high schools
- **Colleges & Universities:** Higher education institutions
- **Training Centers:** Professional development and training facilities

### **Event Management Scenarios**
- **Academic Events:** Exams, parent-teacher conferences, school meetings
- **Sports & Activities:** Games, practices, tournaments, club meetings
- **Cultural Events:** Performances, exhibitions, celebrations
- **Administrative:** Staff meetings, professional development, holidays

### **User Groups**
- **Administrators:** School staff, IT personnel, event coordinators
- **Students:** Access to event schedules and information
- **Parents:** Stay informed about school activities
- **Staff:** View and manage department events
- **Public:** Community access to public school events

## 🔒 Security Features

### Authentication Security
- Password hashing using PHP's `password_hash()`
- CSRF token protection on all forms
- Session regeneration on login
- Login attempt rate limiting

### Input Validation
- All user inputs are sanitized
- SQL injection prevention using prepared statements
- XSS protection with `htmlspecialchars()`
- Server-side validation for all forms

### Session Management
- Secure session configuration
- Session timeout handling
- Proper session cleanup on logout

## 🎨 Customization

### Styling
- Edit `css/style.css` to customize appearance
- Modify color scheme in CSS variables
- Adjust responsive breakpoints

### Functionality
- Add new event fields by modifying database schema
- Extend search functionality
- Add new user roles by extending authentication system

## 📄 License

**License for RiverTheme**

RiverTheme makes this project available for demo, instructional, and personal use. You can ask for or buy a license from [RiverTheme.com](https://RiverTheme.com) if you want a pro website, sophisticated features, or expert setup and assistance. A Pro license is needed for production deployments, customizations, and commercial use.

**Disclaimer**

The free version is offered "as is" with no warranty and might not function on all devices or browsers. It might also have some coding or security flaws. For additional information or to get a Pro license, please get in touch with [RiverTheme.com](https://RiverTheme.com).

## 🤝 Support

For support and questions:
- Check the troubleshooting section
- Review server error logs
- Ensure all requirements are met
- Verify configuration settings
- Contact RiverTheme

---

**Note:** This is a complete, production-ready Content Management System for school events. All security best practices have been implemented, and the system is designed to be easily maintainable and extensible.

