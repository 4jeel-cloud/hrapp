# HR Management System

A comprehensive HR Management System built using multiple technologies (PHP, HTML, JavaScript, and Java).

## Features

- User authentication (Admin and Candidate roles)
- Admin dashboard for managing candidates, job postings, and applications
- Candidate dashboard for browsing jobs and tracking applications
- Secure registration with admin access control
- Profile management for candidates

## Technologies Used

- **Front-end:** HTML, CSS, JavaScript
- **Back-end:** PHP, Java
- **Database:** MySQL

## Installation Instructions

### Prerequisites

- Web server (Apache/Nginx)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Java JDK 8 or higher

### Setup Instructions

1. **Clone the repository**
   ```
   git clone https://your-repository-url/hr-management.git
   cd hr-management
   ```

2. **Database Setup**
   - Create a MySQL database named `hr_management`
   - Import the database structure from `database.sql`
   ```
   mysql -u root
   source E:/xampp/htdocs/hrapp/database.sql
   ```

3. **Configure Database Connection**
   - Open `src/php/config.php`
   - Update the database connection details:
   ```php
   $host = "localhost";
   $dbname = "hr_management";
   $username = "your_username";
   $password = "your_password";
   ```

4. **Web Server Configuration**
   - Configure your web server to point to the project directory
   - Ensure that the web server has write permissions for the uploads directory

5. **Access the Application**
   - Open your browser and navigate to `http://localhost/your-project-path`
   - Use the following default admin credentials (after creating your first admin user):
     - Username: admin
     - Password: admin123

## Admin Access

To create an admin account, use the signup page and check the "Admin Account" checkbox.
Enter the admin access code: `ADMIN123`

## Usage

1. **Admin Functions:**
   - Manage job postings
   - Review applications
   - Schedule interviews
   - Generate reports

2. **Candidate Functions:**
   - Browse available jobs
   - Submit applications
   - Track application status
   - Update profile information

## Security Notes

- Change the default admin access code in production
- The system uses password hashing for security
- Input validation is implemented to prevent SQL injection

## License

This project is licensed under the MIT License. 