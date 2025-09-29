# Queue Management System

A web-based queue management system built with PHP and MySQL for managing customer queues efficiently.

## Features

- Customer queue registration
- Real-time queue display
- Staff dashboard for queue management
- Admin panel for system administration
- Multiple service counters support

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- XAMPP (for local development)

## Installation

1. Clone this repository:
   ```bash
   git clone https://github.com/YOUR_USERNAME/queue-management-system.git
   ```

2. Move to your web server directory (e.g., `htdocs` for XAMPP)

3. Create a MySQL database and import the schema:
   ```bash
   mysql -u root -p < config/queue_management_schema.sql
   ```

4. Configure database connection:
   - Copy `config/db.php.example` to `config/db.php`
   - Update database credentials in `config/db.php`

5. Set up web server to point to the project directory

## Usage

- **Visitors**: Access `/visitor/` to join the queue
- **Staff**: Access `/staff/` for queue management
- **Admin**: Access `/admin/` for system administration
- **Display**: Access `/display/` for public queue display

## Project Structure

```
├── admin/          # Admin panel
├── api/            # API endpoints
├── assets/         # CSS, JS, images
├── auth/           # Authentication
├── config/         # Database configuration
├── database/       # SQL files and procedures
├── display/        # Public queue display
├── includes/       # Common PHP includes
├── staff/          # Staff dashboard
└── visitor/        # Visitor registration
```

## Contributing

1. Fork the repository
2. Create a feature branch
3. Commit your changes
4. Push to the branch
5. Create a Pull Request

## License

This project is open source and available under the [MIT License](LICENSE).