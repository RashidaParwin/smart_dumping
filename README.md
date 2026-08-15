# Smart Illegal Dumping Spot Reporter & Environmental Monitoring System

## Overview
A full‑stack web application for Sri Lanka that enables citizens to report illegal garbage dumping, allows environmental officers to verify and assign clean‑up tasks, and provides dashboards, analytics, maps and reporting.

- **Tech stack**: PHP 8+, MySQL, Bootstrap 5, jQuery, Chart.js, Leaflet, TCPDF, PhpSpreadsheet, phpqrcode.
- **Responsive UI** for desktop, tablet and mobile.
- **Role‑Based Access Control** with 5 roles.
- **All CRUD operations**, validation, pagination, search, filters, file uploads, QR codes, multi‑language (English, Sinhala, Tamil).

## Installation
1. Place the project folder (`smart_dumping`) inside your web‑server document root (e.g. `C:/htdocs`).
2. Create the database and import `sql/schema.sql`.
3. Update `config/db.php` with your MySQL credentials.
4. Ensure the `uploads/` directories are writable by the web server.
5. Access `index.php` and log in with the default accounts (see spec).

## Default Accounts
| Role | Email | Password |
|------|-------|----------|
| Super Admin | admin@dumping.lk | **Admin@123** |
| Environmental Officer | officer@dumping.lk | **Officer@123** |
| Citizen | citizen@dumping.lk | **Citizen@123** |
| Team Leader | leader@dumping.lk | **Leader@123** |
| Team Member | member@dumping.lk | **Member@123** |

## ER Diagram (Mermaid)
```mermaid
erDiagram
    USERS ||--o{ USER_ROLES : has
    ROLES ||--o{ USER_ROLES : assigned_to
    USERS ||--o{ COMPLAINTS : submits
    COMPLAINTS ||--o{ COMPLAINT_IMAGES : has
    COMPLAINTS ||--o{ COMPLAINT_STATUS_HISTORY : tracks
    COMPLAINTS ||--|{ WASTE_CATEGORIES : categorised_as
    COMPLAINTS ||--o{ OFFICER_VERIFICATIONS : verified_by
    COMPLAINTS ||--o{ TASKS : generates
    TASKS ||--o{ TASK_PROGRESS : updates
    TASKS ||--o{ TASK_IMAGES : photos
    TASKS ||--|{ CLEANUP_TEAMS : assigned_to
    CLEANUP_TEAMS ||--o{ TEAM_MEMBERS : consists_of
    NOTIFICATIONS ||--o{ USERS : sent_to
    ANNOUNCEMENTS ||--o{ USERS : visible_to
    FEEDBACK ||--o{ USERS : given_by
    ACTIVITY_LOGS ||--o{ USERS : performed_by
    SETTINGS ||--|| USERS : managed_by
```

---
For detailed module descriptions, see the original specification document.
