# passwords
admin
username:admin
password:password
students
username: 25-00-02
password: 25-00-02
A comprehensive web-based Student Management System designed to streamline academic administration. Built with modern web technologies, EduStream provides an intuitive interface for managing student records, grades, and analytics.

##  Features

### Core Functionality
- **Student Management**: Add, edit, delete, and search student records
- **Grade Management**: Record and track academic performance across subjects
- **Dashboard Analytics**: Real-time statistics and data visualization
- **CSV Import/Export**: Bulk operations for efficient data management
- **Responsive Design**: Mobile-friendly interface accessible on all devices

### Key Features
- **Secure Authentication**: Admin login system with session management
- **Real-time Charts**: Enrollment trends and grade distribution analytics
- **Auto-increment Student IDs**: Automated ID generation in XX-XX-XX format
- **Data Synchronization**: Automatic updates between student and grade records
- **Toast Notifications**: User-friendly feedback system
- **Pagination**: Efficient handling of large datasets
- **Search & Filter**: Quick access to specific records

## 🛠 Tech Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Libraries**:
  - Font Awesome 6.4.0 (Icons)
  - Google Fonts (Inter & Plus Jakarta Sans)
  - Chart.js (Data visualization)
- **Server**: Apache/Nginx with PHP support

##  Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- XAMPP/WAMP/MAMP (recommended for local development)

## 🔧 Installation

### 1. Clone the Repository
```bash
git clone https://github.com/yourusername/edustream.git
cd edustream
```

### 2. Database Setup
1. Create a new MySQL database named `studentdb`
2. Import the database schema:
   ```sql
   -- Run the contents of studentdb.sql in your MySQL client
   ```

### 3. Configuration
1. Update database credentials in `config/db.php`:
   ```php
   $host = "localhost";
   $user = "your_username";
   $pass = "your_password";
   $dbname = "studentdb";
   ```

### 4. Web Server Setup
- Place the project files in your web server's document root
- For XAMPP: Copy to `htdocs/StudentManagement`
- Ensure the web server can access the project directory

### 5. Access the Application
- Open your browser and navigate to: `http://localhost/StudentManagement`
- Default admin credentials: Contact system administrator

##  Usage

### Admin Panel Access
1. Visit the landing page
2. Click "Login" to access the admin panel
3. Use your admin credentials to log in

### Managing Students
- **Add Student**: Click "Add Student" and fill in the required details
- **Edit Student**: Click the edit icon next to any student record
- **Delete Student**: Click the delete icon and confirm the action
- **Import CSV**: Use the import feature to bulk add students
- **Export CSV**: Download student data for external use

### Managing Grades
- **Add Grade**: Select a student, subject, and enter the grade
- **Edit Grade**: Modify existing grade records
- **Delete Grade**: Remove grade entries as needed
- **Bulk Import**: Import grades from CSV files
- **Export Data**: Export grade reports

### Dashboard Overview
- View real-time statistics and analytics
- Monitor enrollment trends and grade distributions
- Access recent student enrollments

## 🗄 Database Schema

### Students Table
```sql
CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id VARCHAR(10) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    course VARCHAR(50) NOT NULL,
    year_level VARCHAR(10) NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Grades Table
```sql
CREATE TABLE grades (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    subject VARCHAR(100) NOT NULL,
    course VARCHAR(50) NOT NULL,
    grade DECIMAL(3,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);
```

##  Project Structure

```
StudentManagement/
├── index.php                 # Landing page
├── dashboard.php             # Admin dashboard
├── login.php                 # Login page (deprecated, use auth/login.php)
├── studentdb.sql             # Database schema
├── config/
│   └── db.php               # Database configuration
├── includes/
│   ├── header.php           # Common header with navigation
│   └── footer.php           # Common footer
├── auth/
│   ├── login.php            # Admin login
│   └── logout.php           # Logout functionality
├── students/
│   ├── index.php            # Student management
│   ├── delete.php           # Delete student
│   ├── export_students.php  # Export students to CSV
│   └── import_students.php  # Import students from CSV
├── grades/
│   ├── index.php            # Grade management
│   ├── delete.php           # Delete grade
│   ├── export_grades.php    # Export grades to CSV
│   └── import_grades.php    # Import grades from CSV
└── assets/
    ├── css/                 # Stylesheets
    └── js/                  # JavaScript files
```

##  Security Features

- **Session Management**: Secure admin authentication
- **Input Sanitization**: Protection against SQL injection
- **Password Hashing**: Secure password storage using bcrypt
- **CSRF Protection**: Form validation and secure POST handling
- **File Upload Security**: Safe CSV import with validation

##  Responsive Design

The application is fully responsive and optimized for:
- Desktop computers (1200px+)
- Tablets (768px - 1199px)
- Mobile devices (320px - 767px)

##  Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

##  License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

##  Author

**Dave** - *Initial work* - [Your GitHub Profile](https://github.com/davecaliamugos)

##  Acknowledgments

- Font Awesome for icons
- Google Fonts for typography
- Chart.js for data visualization
- The PHP and MySQL communities

---

**Made with for educational institutions**
