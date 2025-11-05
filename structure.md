student_portal/
│
├── admin/
    └── admin_add_student.php
├── config/
│   └── config.php               # Database connection and constants
    └── Database.md
    └── db.php.md
│
├── public/
│   ├── index.php                # Landing page (redirects to login if not logged in)
│   ├── login.php                # Login form
│   ├── register.php             # Registration form
│   ├── dashboard.php            # Main student dashboard
│   ├── logout.php               # Logout script
    ├── forgot_password.php
    ├── reset_password.php
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css
│   │   ├── js/
│   │   │   └── script.js
│   │   └── images/
│   └── uploads/                 # Profile pics or documents (if any)
│
├── includes/
│   ├── header.php               # Common HTML head and navbar
│   ├── footer.php               # Footer
│   ├── functions.php            # Utility functions (validation, etc.)
│   └── session_check.php        # Check if user is logged in
│
├── models/
│   ├── User.php                 # Handles user registration, login, profile
│   └── AIModel.php              # Placeholder for the AI integrations later
│
├── ai/
│   ├── recommender.py           # Example Python AI file for recommendations
│   └── chatbot.py               # Chatbot script (connected via API or shell)
│
├── database/
│   └── schema.sql               # Database schema (tables for users, courses, etc.)
│
└── README.md
└── structure.md
