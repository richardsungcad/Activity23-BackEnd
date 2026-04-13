# Activity23 - Improved Laravel API

## Overview
This is an improved Laravel-style API built with modern PHP practices. It replaces the original PHP API with better architecture, error handling, and maintainability.

## Features
- ✅ RESTful API architecture
- ✅ User registration with email verification
- ✅ Email-based authentication with password reset
- ✅ JWT token-based auth for profile management
- ✅ Input validation on all endpoints
- ✅ Better error handling and response formatting
- ✅ CORS support for frontend integration
- ✅ MySQL database integration
- ✅ PHPMailer for email notifications

## API Endpoints

### Authentication
- **POST** `/register` - User registration
- **POST** `/login` - User login
- **GET** `/verify-email` - Verify email address
- **POST** `/forgot-password` - Request password reset
- **POST** `/reset-password` - Reset password with code

### User Profile
- **GET** `/profile` - Get current user profile (requires auth)
- **PUT** `/profile` - Update profile (requires auth)

## Installation

### Prerequisites
- PHP 8.0+
- MySQL or compatible database
- Composer (optional for dependency management)

### Setup

1. **Configure Environment Variables**
   - Edit `.env` file in the `laravel-api` directory
   - Update database credentials to match your setup
   - Update Gmail credentials for email notifications

2. **Start the Server**
   ```bash
   php -S localhost:5000 -t laravel-api
   ```
   Or run the VS Code task: "Start Laravel API Server"

3. **Update Frontend**
   - Frontend files are in the root directory and automatically connect to `http://localhost:5000`
   - All existing frontend functionality remains unchanged

## Database

The API automatically creates the required `user` table with:
- User credentials (name, email, password)
- Email verification system
- Password reset functionality
- Profile customization (phone, picture)

## API Response Format

### Success Response
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### Error Response
```json
{
  "success": false,
  "message": "Error description",
  "errors": {}
}
```

## Security Features
- Password hashing with BCRYPT
- JWT tokens for authenticated endpoints
- Email verification for new accounts
- Password reset codes with expiration
- CORS protection
- Input validation on all endpoints

## Architecture

### Directory Structure
```
laravel-api/
├── app/
│   ├── Http/Controllers/     # API controllers
│   ├── Models/               # Data models
│   ├── Mail/                 # Email services
│   ├── Database.php          # Database connection
│   ├── Response.php          # Response formatter
│   ├── Router.php            # Route dispatcher
│   └── Validator.php         # Input validator
├── config/
│   └── database.php          # Database configuration
├── routes/
│   └── api.php               # Route definitions
├── bootstrap/
│   └── app.php               # Application bootstrap
├── .env                      # Environment variables
└── index.php                 # Entry point
```

### Key Components

**Database.php** - Singleton pattern for database connection
**Response.php** - Unified response formatting
**Validator.php** - Input validation rules engine
**AuthController.php** - All authentication logic
**MailService.php** - Email sending functionality
**Router.php** - Simple but effective routing mechanism

## Configuration

All configuration can be done via the `.env` file:
- Database: `DB_*` variables
- Email: `MAIL_*` variables
- JWT: `JWT_*` variables
- App settings: `APP_*` variables

## Improvements Over Previous API

1. **Better Architecture**: Separation of concerns with controllers, models, and services
2. **Improved Validation**: Centralized validation with clear error messages
3. **Enhanced Error Handling**: Proper HTTP status codes and error responses
4. **JWT Support**: Token-based authentication for API security
5. **Database Abstraction**: Model classes for easier database operations
6. **Code Organization**: Clear directory structure following Laravel conventions
7. **Better Mail Service**: Centralized email handling with reusable methods
8. **CORS Support**: Proper cross-origin resource sharing headers

## Testing Endpoints

### Register
```bash
POST http://localhost:5000/register
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

### Login
```bash
POST http://localhost:5000/login
Content-Type: application/json

{
  "email": "john@example.com",
  "password": "password123"
}
```

### Get Profile (with auth token)
```bash
GET http://localhost:5000/profile
Authorization: Bearer <token>
```

## License
MIT License - Open source and free to use
