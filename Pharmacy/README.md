# Medical Prescription Upload System

A web-based system for users to upload medical prescriptions and for pharmacies to create and manage quotations.

## Features

- **User Registration & Login**: Users can register with name, email, address, contact number, date of birth, and password
- **Prescription Upload**: Users can upload up to 5 prescription images with optional notes, delivery address, and time slot
- **Pharmacy Dashboard**: Pharmacy admin can view all uploaded prescriptions
- **Quotation Management**: Pharmacy can create quotations with drug names, quantities, and prices
- **Quotation Acceptance/Rejection**: Users can accept or reject quotations
- **Notifications**: In-app notifications for both users and pharmacy
- **Email Notifications**: Email alerts for quotation creation and responses

## Database Setup

The system uses MySQL database named `pharmacy` with the following tables:

- `users` - User accounts (user_id, name, email, password, address, contact_no, dob, role, created_at)
- `prescriptions` - Prescription uploads (prescription_id, user_id, note, delivery_address, delivery_time, image1-image5, status, uploaded_at)
- `quotations` - Quotations (quotation_id, prescription_id, drug_name, quantity, unit_price, amount, created_at)
- `notifications` - Notifications (notification_id, user_id, message, is_read, created_at)

## Installation

1. **Place files in XAMPP htdocs**:
   ```
   D:\xampp\htdocs\Pharmacy\
   ```

2. **Configure Database**:
   - Edit `config/database.php` if your MySQL credentials differ
   - Default: localhost, root, no password, database: pharmacy

3. **Create Pharmacy Admin User**:
   - Navigate to: `http://localhost/Pharmacy/setup/pharmacy_user.php`
   - Default credentials:
     - Email: `pharmacy@example.com`
     - Password: `pharmacy123`
   - **IMPORTANT**: Change password after first login and delete the setup file

4. **Set Permissions**:
   - Ensure `uploads/` folder has write permissions (777 on Linux/Mac)

## Project Structure

```
Pharmacy/
├── config/
│   ├── database.php          # Database connection
│   └── functions.php          # Helper functions
├── user/
│   ├── register.php          # User registration
│   ├── login.php             # User login
│   ├── dashboard.php         # User dashboard
│   ├── upload_prescription.php # Prescription upload
│   ├── accept_quotation.php  # Accept quotation
│   ├── reject_quotation.php  # Reject quotation
│   ├── notifications.php    # User notifications
│   └── logout.php            # Logout
├── pharmacy/
│   ├── login.php             # Pharmacy login
│   ├── dashboard.php         # Pharmacy dashboard
│   ├── create_quotation.php  # Create quotation
│   ├── notifications.php    # Pharmacy notifications
│   └── logout.php            # Logout
├── uploads/                  # Prescription images storage
├── assets/
│   └── css/
│       └── style.css         # Stylesheet
├── setup/
│   └── pharmacy_user.php     # Pharmacy user setup (delete after use)
└── index.php                 # Home page
```

## Usage

### For Users:
1. Register a new account at `/user/register.php`
2. Login at `/user/login.php`
3. Upload prescriptions from the dashboard
4. View and accept/reject quotations

### For Pharmacy:
1. Login at `/pharmacy/login.php` (use credentials from setup)
2. View all uploaded prescriptions
3. Create quotations for pending prescriptions
4. View notifications for user responses

## Security Notes

- All passwords are hashed using PHP's `password_hash()`
- File uploads are restricted to image formats
- SQL injection protection using prepared statements
- Input sanitization for all user inputs
- Session-based authentication

## Email Configuration

Email notifications use PHP's `mail()` function. For production:
- Configure SMTP settings in `config/functions.php`
- Use PHPMailer or similar library for better email delivery

## Browser Compatibility

- Chrome (recommended)
- Firefox
- Edge
- Safari

## Troubleshooting

1. **Database connection error**: Check MySQL is running and credentials in `config/database.php`
2. **Image upload fails**: Check `uploads/` folder permissions
3. **Email not sending**: Configure SMTP or check PHP mail settings
4. **Session issues**: Ensure PHP sessions are enabled

## License

This project is created for CodeGen Competition 2025 (BCAS Kalmunai Campus).

