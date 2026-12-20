# Campus Complaint and Maintenance Management System

COMSATS University Islamabad, Sahiwal Campus. CSE-494 Software Project Management, final-term lab.

Students report campus problems and follow their progress. Administrators manage the complaints and produce a summary report.

**Built with:** HTML, CSS, JavaScript, PHP (PDO) and MySQL on XAMPP. No frameworks, external APIs or downloads.

## Run it

1. Copy this folder to XAMPP's `htdocs` folder and name it `campus-complaints`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open <http://localhost/campus-complaints/database/setup.php> once. It creates the database and demo data, and changes nothing if accounts already exist.
4. Open <http://localhost/campus-complaints/>.

To run it without copying, start MySQL and run this from the project folder, then open <http://localhost:8000>:

```powershell
D:\xampp\php\php.exe -S localhost:8000
```

Students and admins use the same sign-in page. Choose **Student** or **Admin** there first.

| Demo account | Email | Password |
| --- | --- | --- |
| Admin | `admin@comsats.edu.pk` | `admin123` |
| Student | `student@comsats.edu.pk` | `student123` |

## Files

```
index.html          Sign in and registration
student.html        Submit and track complaints
admin.html          Manage complaints and view the report
api/
  config.php        Database connection and shared helpers
  auth.php          Module 1: accounts and sign in
  complaints.php    Module 2: submit and track complaints
  admin.php         Module 3: manage complaints and summary report
assets/
  style.css         All styling
  common.js         Code shared by the pages
  login.js, student.js, admin.js
  logo.png, campus.svg, icons.svg
database/
  schema.sql        The 3 tables
  setup.php         Creates the database and demo data
docs/
  TEST_CASES.md, api_test.php, PROGRESS_LOG.md
```

## Project limits

| Limit | This project |
| --- | --- |
| At most 3 modules | Authentication, student complaints, admin management |
| At most 2 user roles | `student`, `admin` |
| One database type | MySQL |
| At most 5 tables | 3: `users`, `categories`, `complaints` |
| At most 2 additional features | 2: list filters (status, category) and admin remarks |
| No AI, payments, external APIs or cloud | None used |
| At least 3 test cases, 1 negative | Automated test suite |

## Tests

With MySQL running:

```powershell
D:\xampp\php\php.exe docs\api_test.php
```

The tests use a temporary database, so your data is not affected.

## Security

- Passwords are hashed, and all queries use prepared statements.
- The server checks the user's role on every request. Registration can only create students.
- Text from users is escaped before it is shown on a page.