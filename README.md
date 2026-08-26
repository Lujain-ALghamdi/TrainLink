# 🎓 TrainLink

![Language](https://img.shields.io/badge/language-PHP-777bb4)
![Database](https://img.shields.io/badge/database-MySQL%2FMariaDB-4479A1)
![License](https://img.shields.io/badge/license-MIT-lightgrey)

A multi-role web platform that connects students, universities, and companies around cooperative training placements — covering opportunity postings, applications, supervision visits, attendance, reports, and performance ratings, each behind a role-specific dashboard.

# 🌐 Live Website

Visit TrainLink Website

Experience the TrainLink platform live and explore its cooperative training features.

# 🖼️ Project Poster

<p align="center"> <img src="poster/poster.png" alt="TrainLink Project Poster" width="850"> </p>

## Overview

TrainLink coordinates the full lifecycle of a cooperative training (internship) program across four distinct roles: **students** browse and apply to opportunities, track their schedule, and submit reports; **training supervisors** (companies) post opportunities, review applications, and evaluate student performance; **academic supervisors** track assigned students, schedule visits, and review submissions; and **university administrators** manage student rosters, synchronization, and program-wide statistics and reporting.

I designed and built the system architecture, backend, frontend, and database for this project.

## Key Features

- **Role-based dashboards** for students, training supervisors, academic supervisors, and university administrators, each with its own scoped views and permissions
- **Opportunity management** — companies post training opportunities with requirements, goals, and learning outcomes; students browse and apply
- **Application workflow** — pending / interview / accepted / rejected states with per-application notes
- **Attendance and reporting** — weekly, midterm, and final report submission with evaluator scoring and feedback
- **Supervision visits** — academic supervisors schedule and track visits to training sites
- **Performance ratings** — students rate companies on quality, support, and environment; supervisors evaluate student reports
- **Notifications** — in-app notifications for account and workflow events
- **Student synchronization & statistics** — university-level tools to sync student records and view program-wide reports

## Technologies Used

| Category | Technology |
|---|---|
| Backend | PHP (PDO for database access) |
| Database | MySQL / MariaDB |
| Frontend | HTML, CSS, JavaScript (with Owl Carousel) |

## Project Structure

```
trainlink/
├── src/                        # Application source
│   ├── student/                 # Student dashboard & workflows
│   ├── trainning_supervisor/    # Company/training-supervisor dashboard
│   ├── academic_supervisor/     # Academic supervisor dashboard
│   ├── university/              # University administration dashboard
│   ├── database/db.php          # PDO database connection
│   ├── includes/                # Shared header/footer
│   ├── css/, js/, img/          # Static assets
│   └── *.php                    # Public pages (home, about, sign in/up, etc.)
├── database/
│   ├── trainlink_db.sql         # Schema + sanitized demo seed data
│   ├── erd.jpg / erd.svg / erd.pdf   # Entity-relationship diagram
├── diagrams/                   # Use-case diagrams (per role) + source .drawio file
├── poster/                     # Project poster (PNG/PDF)
├── docs/                       # Written documentation and setup notes
├── LICENSE
└── README.md
```

## Installation

**Prerequisites:** PHP 8+, MySQL/MariaDB, a local server stack (XAMPP, WAMP, Laragon, etc.).

1. Clone the repository and place `src/` in your server's web root.
2. Create a database named `trainlink_db` and import the schema:
   ```bash
   mysql -u root -p trainlink_db < database/trainlink_db.sql
   ```
3. Update `src/database/db.php` with your own database credentials if they differ from the local defaults (`root` with no password, matching a typical XAMPP/Laragon setup).
4. Serve `src/` through your local server (e.g. `http://localhost/trainlink/`) and open it in a browser.

> **Note on demo data:** the bundled `trainlink_db.sql` contains fictitious seed accounts and companies for demonstration only — no real people, companies, or institutions. The `password_hash` values are placeholders and are not valid credentials; create real accounts through the sign-up flow.

## Usage

- Visit the homepage to sign up as a student or sign in with an existing role account.
- **Students** can browse opportunities, apply, track their schedule, and submit reports from their dashboard.
- **Training supervisors** can post opportunities, review applications, and evaluate student reports.
- **Academic supervisors** can view their assigned students, schedule visits, and review submissions.
- **University administrators** can manage student records, synchronization, and view statistics.

## Demo

See `poster/poster.png` and `docs/TrainLink-Documentation.pdf` for a full walkthrough, and `diagrams/` for use-case diagrams per role. Recorded demo videos exist but are not included in this repository due to their file size.

## Future Improvements

- Move database credentials to environment variables / a `.env` file instead of a committed config
- Add automated tests for the application and evaluation workflows
- Add file-upload validation and size limits for report/CV submissions
- Modernize the frontend with a component-based framework
- Add pagination and search/filtering to the opportunity and student listings

## License

Released under the [MIT License](LICENSE).
