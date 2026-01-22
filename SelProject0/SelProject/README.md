# Study2Gether System

A comprehensive Class Test Management System with AI/ML features built using HTML, CSS, PHP, and MongoDB.

## Features

### Admin Features
- Secure login
- Manage students and teachers
- Create subjects, chapters, and topics
- Schedule CTs
- System overview dashboard

### Teacher Features
- Secure login
- Create MCQ and Written CTs
- Add questions with chapter/topic tagging
- Auto-evaluate MCQ CTs
- Manual evaluation for Written CTs
- View student performance analytics
- Topic-wise and chapter-wise weakness analysis

### Student Features
- Secure login
- View CT schedule
- Attend CTs with timer
- Auto-submit on time completion
- View results and answer review
- Performance analysis (topic-wise, chapter-wise)
- CT-to-CT progress tracking

## Requirements

- PHP 7.4 or higher
- MongoDB 4.4 or higher
- Apache/Nginx web server
- Composer (for PHP dependencies)

## Installation

1. **Clone or download the project**
   ```bash
   cd SelProject
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Configure MongoDB**
   - Make sure MongoDB is running on `localhost:27017`
   - Or update the connection string in `config/database.php`

4. **Configure Web Server**
   - Set document root to project directory
   - Ensure mod_rewrite is enabled (for Apache)
   - Update `BASE_URL` in `config/config.php` if needed

5. **Initialize Database**
   - Run the initialization script: `php init_db.php`
   - Or manually create collections in MongoDB

6. **Set Permissions**
   ```bash
   chmod 755 -R .
   ```

## Default Login Credentials

After running `init_db.php`, you can use:

**Admin:**
- Username: `admin`
- Password: `admin123`
- Role: `admin`

**Teacher:**
- Username: `teacher1`
- Password: `teacher123`
- Role: `teacher`

**Student:**
- Username: `student1`
- Password: `student123`
- Role: `student`

## Project Structure

```
SelProject/
├── admin/              # Admin features
│   ├── dashboard.php
│   ├── students.php
│   ├── teachers.php
│   ├── subjects.php
│   └── schedule_ct.php
├── teacher/            # Teacher features
│   ├── dashboard.php
│   ├── create_ct.php
│   ├── add_questions.php
│   ├── my_cts.php
│   ├── evaluate.php
│   ├── students.php
│   └── student_performance.php
├── student/            # Student features
│   ├── dashboard.php
│   ├── ct_schedule.php
│   ├── attend_ct.php
│   ├── view_result.php
│   ├── my_results.php
│   └── performance.php
├── config/             # Configuration files
│   ├── config.php
│   └── database.php
├── includes/           # Common includes
│   ├── auth.php
│   ├── header.php
│   └── footer.php
├── assets/             # Static assets
│   └── css/
│       └── style.css
├── login.php
├── logout.php
├── index.php
├── composer.json
└── README.md
```

## MongoDB Collections

- `admins` - Admin users
- `teachers` - Teacher users
- `students` - Student users
- `subjects` - Subjects with chapters and topics
- `class_tests` - CT information and questions
- `ct_submissions` - Student submissions and results

## Usage

1. **Admin Setup:**
   - Login as admin
   - Add students and teachers
   - Create subjects with chapters and topics
   - Schedule CTs (optional - teachers can also create CTs)

2. **Teacher Workflow:**
   - Login as teacher
   - Create a new CT (MCQ or Written)
   - Add questions and tag with chapters/topics
   - Publish CT
   - After students submit, evaluate (auto for MCQ, manual for Written)
   - View student performance

3. **Student Workflow:**
   - Login as student
   - View CT schedule
   - Attend CT (timer-based, auto-submit)
   - View results and performance analysis

## Future Enhancements (AI/ML Features)

- AI-based personalized practice quizzes
- Mood-based study suggestions
- AI study planner
- Advanced analytics with visual charts
- Repeated mistake detection
- Speed vs accuracy analysis

## Security Notes

- Passwords are hashed using PHP's `password_hash()`
- Session-based authentication
- Role-based access control
- Input sanitization recommended for production

## Troubleshooting

1. **MongoDB Connection Error:**
   - Check if MongoDB is running
   - Verify connection string in `config/database.php`

2. **Composer Autoload Error:**
   - Run `composer dump-autoload`

3. **Session Issues:**
   - Check PHP session configuration
   - Ensure write permissions on session directory

## License

This project is for educational purposes.

