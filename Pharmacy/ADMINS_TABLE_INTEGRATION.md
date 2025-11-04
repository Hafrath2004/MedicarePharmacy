# Admins Table Integration

## Overview
The `admins` table has been successfully integrated into the system to manage pharmacy-specific information separately from the general `users` table.

## Table Structure
```sql
admins (
    admin_id - Primary Key, auto-increment
    user_id - Foreign Key linked to users table
    pharmacy_name - Name of the pharmacy
    created_at - Timestamp for when the admin record was created
)
```

## Integration Points

### 1. **Setup Script** (`setup/pharmacy_user.php`)
- Now creates entries in both `users` and `admins` tables
- Uses database transactions to ensure data consistency
- Creates pharmacy user with pharmacy name "City Pharmacy" (default)

### 2. **Pharmacy Login** (`pharmacy/login.php`)
- Joins `users` and `admins` tables during login
- Stores `pharmacy_name` and `admin_id` in session
- Allows access to pharmacy information throughout the session

### 3. **Pharmacy Dashboard** (`pharmacy/dashboard.php`)
- Displays pharmacy name from session
- Shows "Pharmacy Name - Dashboard" as heading
- Welcome message shows admin name

### 4. **Helper Functions** (`config/functions.php`)
Added two new helper functions:
- `getPharmacyInfo($conn, $user_id)` - Retrieves pharmacy information from admins table
- `isAdmin($conn, $user_id)` - Checks if a user has an admin record

## Session Variables
When a pharmacy user logs in, the following session variables are set:
- `$_SESSION['user_id']` - User ID from users table
- `$_SESSION['name']` - Admin name from users table
- `$_SESSION['email']` - Email from users table
- `$_SESSION['role']` - Role (pharmacy)
- `$_SESSION['pharmacy_name']` - Pharmacy name from admins table
- `$_SESSION['admin_id']` - Admin ID from admins table

## Usage
1. **Create Pharmacy Admin**: Run `setup/pharmacy_user.php` to create pharmacy user with admin record
2. **Login**: Pharmacy login automatically fetches pharmacy information from admins table
3. **Display**: Pharmacy name is displayed in dashboard and throughout the system

## Database Relationship
```
users (user_id, name, email, password, role='pharmacy', ...)
    ↓ (Foreign Key)
admins (admin_id, user_id, pharmacy_name, created_at)
```

The `user_id` in the `admins` table references the `user_id` in the `users` table, creating a one-to-one relationship where each pharmacy user can have one admin record.

## Notes
- The system still works with users who have `role='pharmacy'` in the users table
- The admins table provides additional pharmacy-specific information
- All existing functionality remains intact
- The system gracefully handles cases where an admin record might not exist (uses LEFT JOIN)

