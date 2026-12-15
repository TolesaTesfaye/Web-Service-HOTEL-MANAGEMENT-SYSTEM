# Authentication System Guide

## Quick Start

### 1. Access the System

**Homepage:**
```
http://localhost/HotelManagementSystem/index.php
```

**Login Page:**
```
http://localhost/HotelManagementSystem/auth/login.php
```

**Registration Page:**
```
http://localhost/HotelManagementSystem/auth/register.php
```

### 2. Demo Login Credentials

| Role | Username | Password | Redirect To |
|------|----------|----------|-------------|
| Admin | admin | admin123 | /admin/dashboard.php |
| Manager | manager1 | manager123 | /manager/dashboard.php |
| Customer | john_doe | customer123 | /customer/dashboard.php |

### 3. Register New Account

1. Visit registration page
2. Fill in:
   - Full Name (required)
   - Username (required, min 3 chars)
   - Email (required, valid format)
   - Phone (optional, Ethiopian format)
   - Password (required, min 6 chars)
   - Confirm Password (required, must match)
3. Submit → Redirected to login with success message
4. Login with your new credentials

## For Developers

### Protecting Pages

#### Require Any Logged-In User
```php
<?php
require_once '../includes/functions.php';
requireLogin();
// Rest of your page code
?>
```

#### Require Specific Role
```php
<?php
require_once '../includes/functions.php';
requireRole('admin'); // Only admins can access this page
?>
```

#### Check Role Conditionally
```php
<?php
require_once '../includes/functions.php';
requireLogin();

if (hasRole('admin')) {
    // Admin-specific content
} elseif (hasRole('manager')) {
    // Manager-specific content
} else {
    // Customer or other roles
}
?>
```

### Getting Current User Info

```php
<?php
$user = getCurrentUser();
if ($user) {
    echo "Welcome, " . htmlspecialchars($user['full_name']);
    echo "Role: " . $user['role'];
    echo "Email: " . $user['email'];
}
?>
```

### Flash Messages

**Set a message:**
```php
setFlashMessage('success', 'Operation completed successfully!');
setFlashMessage('error', 'Something went wrong!');
header('Location: some-page.php');
exit();
```

**Display message:**
```php
$flash = getFlashMessage();
if ($flash) {
    echo '<div class="alert alert-' . $flash['type'] . '">';
    echo htmlspecialchars($flash['message']);
    echo '</div>';
}
```

### Input Validation

```php
// Sanitize input
$username = sanitizeInput($_POST['username']);

// Validate email
if (!isValidEmail($email)) {
    $error = "Invalid email format";
}

// Validate Ethiopian phone
if (!isValidPhone($phone)) {
    $error = "Invalid phone number";
}
```

### Activity Logging

```php
logActivity(
    $userId, 
    'CREATE_BOOKING', 
    'User created booking #' . $bookingId
);
```

### CSRF Protection

**Generate token (in form):**
```php
<input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
```

**Verify token (in handler):**
```php
if (!verifyCsrfToken($_POST['csrf_token'])) {
    die('Invalid CSRF token');
}
```

## Session Variables

After successful login:
```php
$_SESSION['user_id']    // User's ID
$_SESSION['username']   // Username
$_SESSION['role']       // admin/manager/customer
$_SESSION['full_name']  // User's full name
$_SESSION['email']      // User's email
```

## API Endpoints

### Session Check
**Endpoint:** `/auth/session-check.php`  
**Method:** GET  
**Returns:**
```json
{
  "status": "success",
  "authenticated": true,
  "user": {
    "user_id": 1,
    "username": "admin",
    "role": "admin",
    "full_name": "System Administrator",
    "email": "admin@hotel.com"
  }
}
```

## User Roles

### Admin
- Full system access
- Manage users (create, edit, delete)
- Manage all hotels
- View all bookings
- Access system reports
- View activity logs

### Manager
- Manage assigned hotel
- Manage hotel's rooms
- View and manage hotel's bookings
- Cannot access other hotels
- Cannot manage users

### Customer
- Register and login
- Search hotels and rooms
- Make bookings
- View own bookings
- Cancel own bookings
- Write reviews

## Security Features

✅ **Password Security**
- Bcrypt hashing with PASSWORD_BCRYPT
- Minimum 6 characters required
- Never stored in plain text

✅ **Input Security**
- All inputs sanitized with htmlspecialchars
- SQL injection prevention via PDO prepared statements
- XSS protection on all outputs

✅ **Session Security**
- Secure session management
- Role-based access control
- Session destruction on logout

✅ **Activity Tracking**
- All login/logout events logged
- IP address recorded
- Timestamp for all actions

✅ **Validation**
- Email format validation
- Ethiopian phone format validation
- Username length requirements
- Password strength requirements
- Duplicate username/email prevention

## Testing

All authentication features have been tested:

✅ User login with valid credentials  
✅ User login with invalid credentials (rejected)  
✅ User registration with valid data  
✅ Duplicate username prevention  
✅ Duplicate email prevention  
✅ Email format validation  
✅ Phone format validation  
✅ Password hashing  
✅ Session creation  
✅ Session destruction on logout  
✅ Role-based redirection  
✅ Flash messages  
✅ Activity logging  
✅ Session check API  
✅ Input sanitization  
✅ XSS protection  

## Troubleshooting

### "Invalid username or password"
- Check credentials are correct
- User status must be 'active' in database
- Password must match the stored hash

### Session not persisting
- Ensure `session_start()` is called (use `initSession()`)
- Check PHP session configuration
- Clear browser cookies and try again

### Registration fails
- Check all required fields are filled
- Username must be unique
- Email must be unique and valid format
- Password must match confirmation
- Phone must be valid Ethiopian format (if provided)

### Cannot access protected pages
- Ensure you're logged in
- Check your role has permission
- Session may have expired - login again

## Next Steps

With authentication complete, you can now:

1. **Build Admin Panel** (Phase 6)
   - User management
   - Hotel management
   - System statistics
   
2. **Build Manager Panel** (Phase 7)
   - Hotel room management
   - Booking management
   
3. **Build Customer Panel** (Phase 8)
   - Hotel search
   - Booking creation
   - Booking history

Each panel will use the authentication functions to protect pages and provide role-appropriate features!
