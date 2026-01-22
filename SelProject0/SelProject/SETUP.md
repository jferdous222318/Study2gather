# Setup Guide

## Quick Start

1. **Install Dependencies**
   ```bash
   composer install
   ```

2. **Start MongoDB**
   - Make sure MongoDB is running on `localhost:27017`
   - Or update the connection string in `config/database.php`

3. **Initialize Database**
   ```bash
   php init_db.php
   ```
   This will create:
   - Default admin account (admin/admin123)
   - Default teacher account (teacher1/teacher123)
   - Default student account (student1/student123)
   - Sample subject (Mathematics)

4. **Configure Web Server**

   **For Apache:**
   - Point document root to project directory
   - Enable mod_rewrite
   - Ensure .htaccess is working

   **For PHP Built-in Server (Development):**
   ```bash
   php -S localhost:8000
   ```
   Then access: http://localhost:8000

5. **Update Configuration**
   - Edit `config/config.php` if needed
   - Update `BASE_URL` if using a different setup

## Testing

1. Login as Admin:
   - URL: http://localhost:8000/login.php
   - Username: `admin`
   - Password: `admin123`
   - Role: `admin`

2. Login as Teacher:
   - Username: `teacher1`
   - Password: `teacher123`
   - Role: `teacher`

3. Login as Student:
   - Username: `student1`
   - Password: `student123`
   - Role: `student`

## Common Issues

### MongoDB Connection Error
- Check if MongoDB service is running
- Verify connection string in `config/database.php`
- Check MongoDB logs

### Composer Autoload Error
- Run `composer dump-autoload`
- Ensure `vendor/` directory exists

### Session Issues
- Check PHP session configuration
- Ensure write permissions on session directory
- Check `php.ini` for session settings

### 404 Errors
- Check web server configuration
- Verify .htaccess is working (for Apache)
- Check BASE_URL in config.php

## Next Steps

After setup, you can:
1. Add more students/teachers via Admin panel
2. Create subjects with chapters and topics
3. Teachers can create CTs
4. Students can attend CTs
5. View performance analytics

## Production Deployment

Before deploying to production:
1. Change all default passwords
2. Enable error logging (disable display_errors)
3. Use secure MongoDB connection (with authentication)
4. Set up SSL/HTTPS
5. Configure proper file permissions
6. Set up regular database backups

