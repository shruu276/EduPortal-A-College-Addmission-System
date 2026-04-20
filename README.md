# EduPortal - College Admission Management System

EduPortal is a comprehensive and secure PHP-based web application designed to streamline the entire college admission process. It transforms the traditional paper-based admission routine into an automated, multi-step digital workflow that covers student registration, document uploading, course selection, and partial fee payments.

## 🚀 Key Features

### 👨‍🎓 Student Portal
- **Secure Registration & Login:** Password-protected accounts for student tracking.
- **Dynamic Multi-Step Admission Workflow:**
  1. **Registration:** Fill out personal identifiers and basic information.
  2. **Document Upload:** Secure upload of ID proofs (`.pdf`, `.jpg`, etc.) stored directly in a protected `/uploads/` directory with size and format verification.
  3. **Course Selection:** Dynamic tracking of available seats across various courses (e.g., BCA, B.Tech, MCA). Real-time enforcement prevents enrollment in full courses.
  4. **Flexible Fee Payments:** 
     - Choose from multiple payment methods (Cards, UPI, Cash).
     - **Installment Engine:** Students can confidently pay their fees in up to 4 custom installments.
     - Enforces a mandatory initial registration deposit of ₹30,000.
     - Real-time dynamic UI explicitly calculating and warning about their Projected Remaining Balance effortlessly as they type.
- **Printable Ledgers:** Secure, automated fee receipts that aggregate and itemize every single previous installment for official documentation.

### 🔐 Admin Control Panel
- **Comprehensive Dashboard:** A high-level overview detailing active enrollments, recent payments, pending document submissions, and fully completed admissions.
- **Verification Portal:** Admins intuitively process student credentials and document validity to securely flip states from *Submitted* to *Approved*.
- **Financial Auditing:** Instantly sort outstandings, partial balances, and exactly who is fully paid or in debt.

## 💻 Tech Stack
- **Frontend:** HTML5, modern CSS3 styling, Vanilla JavaScript for live state checking.
- **Backend:** Core PHP (API logic, session configuration, file handling, and RESTful routing).
- **Database:** SQLite3 for a lightweight, port-free relational data structure natively processing inside PHP. Built-in complex aggregations, subqueries, and foreign-key linking.
- **Architecture:** API-based REST endpoints interacting via non-blocking JavaScript `fetch` operations, avoiding clunky page reloads and providing instant feedback.

## 🛠️ How to Run Locally

You do not need heavy web servers (like XAMPP/WAMP) to test this. It relies on PHP's internal architecture natively!

### Prerequisites:
1. Ensure **PHP** (version 7.4 or newer) is installed and accessible in your System Path.
2. The `sqlite3` extension must be enabled (enabled by default in modern PHP on Windows).

### Getting Started:
1. Open up a terminal / command prompt.
2. Navigate directly to this folder.
3. Start the server using the mapped command:
   ```bash
   npm start
   ```
   *(Alternatively: `php -S localhost:8000`)*
4. Open your web browser and visit: [http://localhost:8000](http://localhost:8000).

## 🗃️ Database Initialization (SQLite)
The system operates securely on a configured SQLite database file. The schema orchestrates normalized tables to scale indefinitely:
- `users`: Tracks robust access credentials.
- `students`: Central repository for personal biodata.
- `admissions`: Connects application forms, dynamic statuses, and seat allocations.
- `documents`: Stores verification states and mapped paths to `/uploads/`.
- `courses`: Manages logic for course names, total fees, and mathematically tracking valid remaining seats.
- `payments`: A rigorous transaction ledger enabling the complex 4-part installment pipeline.

---

*Designed and engineered for robust institutional logic, live validation, and stress-free enrollment operations.*
