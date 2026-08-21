# Web-Based Barangay Demographic Profiling System

### with Automated Family Tree Generation and Relationship Analysis

A capstone-level web application for **Barangay Datu Usman Mampen, Cotabato City**. It digitizes the
*Registry of Barangay Inhabitants* form, links every resident to a household, and automatically builds
family trees from the encoded relationships. It also validates the logic of those relationships, traces
the kinship between any two residents, and produces live demographic statistics and charts.

Built with **PHP 8 (PDO)**, **MySQL/MariaDB**, **Bootstrap 5**, **Chart.js**, and a custom SVG family
tree renderer. Designed for **XAMPP + phpMyAdmin**.

---

## 1. Feature Summary

| # | Requirement | Where it lives |
|---|-------------|----------------|
| 1 | Data entry and registration | `pages/residents/`, `pages/households/` |
| 2 | Automated family tree generation | `includes/family_tree.php`, `pages/familytree/index.php`, `assets/js/family-tree.js` |
| 3 | Relationship analysis and validation | `includes/relationship_analysis.php`, `pages/familytree/analyzer.php`, `pages/familytree/validation.php` |
| 4 | Profile search and retrieval | `pages/residents/search.php`, `pages/residents/view.php` |
| 5 | Reporting and statistics | `pages/reports/index.php`, `pages/reports/masterlist.php` |
| 6 | System administration and maintenance | `pages/users/`, `pages/system/` |
| 7 | Data visualization | `assets/js/charts.js` used by every report page |
| 8 | Comprehensive data analysis | `pages/reports/analytics.php` |
| 9 | Centralized and accessible | Single MySQL database, session-protected web access |
| 10 | Education and work percentages | `pages/reports/education.php` and the dashboard panel |

### Detailed capabilities

**Data entry and registration**
- Full resident encoding: name, suffix, sex, birthdate, birthplace, civil status, contact, religion,
  ethnicity, educational attainment, school, occupation, work status, youth classification, income,
  and sector membership (voter, PWD, solo parent, 4Ps).
- Resident photo upload (JPG, PNG, GIF, WEBP up to 2 MB) shown on the profile, the resident list,
  the household roster, and inside the family tree diagram.
- Household registration with household number, family name, purok, provincial address, ethnicity,
  religion, family monthly income, length of stay, house ownership, water source, and toilet facility.
- Duplicate prevention on three levels: a database unique key, a server-side validation rule, and a
  live AJAX check that runs while the encoder types the name and birthdate.
- Optional father, mother, and spouse selection during registration, so the family tree is built the
  moment the resident is saved.
- One head per household is enforced; the youth classification is auto-cleared outside ages 13 to 21.

**Automated family tree generation**
- All residents and relationships are loaded into an in-memory adjacency graph.
- A breadth-first search walks up the parent links to find the eldest traceable ancestor.
- A recursive depth-first traversal expands the descendants, attaching spouses at the couple level.
- Visited nodes are marked, so a circular record can never cause an infinite loop.
- Three views: whole clan tree, descendants only, and ancestors only.
- Every card carries the Filipino kinship label of that person relative to the selected resident:
  Ama, Ina, Kapatid, Anak, Asawa, Lolo, Lola, Tiyo, Tiya, Pinsan, Apo, Biyenan, Manugang, Bayaw,
  and Hipag. The selected resident is highlighted and labelled *Piniling residente*.
- The diagram is drawn as a scalable vector graphic with drag-to-pan, scroll-to-zoom, zoom buttons,
  and clickable cards that open the resident profile.

**Relationship analysis and validation**
- Kinship terms are computed from the generation distance to the nearest common ancestor, producing
  labels such as Father, Grandmother, Brother, Uncle, Niece, First Cousin Once Removed, and
  Brother-in-law.
- The shortest family path between two residents is traced and displayed step by step.
- Siblings are derived automatically from shared parents and classified as full or half siblings.
- Blocking rules: self-links, a parent younger than the child, an age gap below 12 years, a third
  parent, circular ancestry, siblings recorded as spouses, and a minor recorded as a spouse.
- Advisory rules: very wide age gaps, an existing spouse on record, and siblings without shared parents.
- A registry-wide validation report flags age inversions, ancestry loops, civil-status conflicts,
  households without a head, households with several heads, possible duplicates, and unlinked residents.

**Reporting, statistics, and visualization**
- Population summary, population pyramid, sex ratio, civil status, age distribution, per-purok
  breakdown, top occupations, household size distribution, family income brackets, youth
  classification, and relationship counts.
- Education report with the percentage of residents that are studying, working, without work, and
  retired, plus a full educational attainment table and school enrollment list.
- Comprehensive analysis with dominant age group, most populated purok, common household size,
  dependency ratio, gender ratio, literacy indicator, largest clan, and family network coverage.
- Printable master list following the layout of the paper registry form, plus CSV export.

**System administration**
- Two roles: Administrator (full access, including delete and maintenance) and Encoder
  (registration, analysis, and reports only).
- Session handling with a 30-minute inactivity timeout, CSRF tokens on every form and delete link,
  and bcrypt password hashing.
- Audit trail of every create, update, delete, login, export, and backup action.
- Purok setup, barangay profile settings, audit log cleanup, and a one-click SQL database backup that
  can be restored through phpMyAdmin.

---

## 2. File Structure

```
capstone/
│
├── index.php                       Login page and authentication handler
├── README.md                       This documentation
│
├── config/
│   ├── config.php                  Application constants, reference lists, BASE_URL resolver
│   └── database.php                PDO MySQL connection ($servername, $username, $password, $db_name)
│
├── database/
│   ├── schema.sql                  Database, tables, indexes, default users, default puroks
│   ├── seed.sql                    Sample residents, households, and relationships for testing
│   └── migration_add_photo.sql     Adds the photo column to an existing database
│
├── includes/
│   ├── bootstrap.php               Single entry point that loads config, queries, and libraries
│   ├── auth.php                    Session start, login, logout, role guards
│   ├── functions.php               Shared helpers (escaping, dates, ages, names, pagination)
│   ├── validation.php              Server-side validation for residents, households, and users
│   ├── family_tree.php             FamilyTreeEngine class (graph, recursion, kinship naming)
│   ├── relationship_analysis.php   Validation engine and relationship rule checker
│   ├── audit.php                   Audit trail writer
│   ├── upload.php                  Resident photo upload and deletion
│   └── backup.php                  SQL dump generator
│
├── queries/                        One query file per table, no SQL anywhere else
│   ├── users_query.php             users table
│   ├── puroks_query.php            puroks table
│   ├── households_query.php        households table
│   ├── residents_query.php         residents table
│   ├── relationships_query.php     relationships table
│   ├── audit_logs_query.php        audit_logs table
│   ├── settings_query.php          system_settings table
│   ├── family_tree_query.php       Graph data loaders for the family tree
│   └── statistics_query.php        Aggregations used by the reports and dashboard
│
├── templates/
│   ├── header.php                  Document head, topbar, flash messages
│   ├── sidebar.php                 Role-aware navigation
│   └── footer.php                  Footer and script loader
│
├── pages/
│   ├── dashboard.php               Main dashboard
│   ├── logout.php                  Session destroy
│   ├── residents/
│   │   ├── index.php               Resident list with filters and pagination
│   │   ├── add.php                 Registration with optional family linkage
│   │   ├── edit.php                Update a resident record
│   │   ├── view.php                Profile, relatives, and derived siblings
│   │   ├── delete.php              Delete a record (Administrator only)
│   │   ├── search.php              Profile search and relationship tracing
│   │   └── _form.php               Shared resident form
│   ├── households/
│   │   ├── index.php   add.php   edit.php   view.php   delete.php   _form.php
│   ├── relationships/
│   │   ├── index.php               Relationship list and unlinked residents
│   │   ├── add.php                 Guided entry with live rule validation
│   │   └── delete.php              Remove a link
│   ├── familytree/
│   │   ├── index.php               Family tree diagram
│   │   ├── analyzer.php            Relationship analyzer between two residents
│   │   └── validation.php          Registry-wide integrity report
│   ├── reports/
│   │   ├── index.php               Statistical reports
│   │   ├── education.php           Education and employment report
│   │   ├── analytics.php           Comprehensive data analysis
│   │   └── masterlist.php          Printable master list and CSV export
│   ├── users/
│   │   ├── index.php   add.php   edit.php   delete.php   _form.php
│   └── system/
│       ├── puroks.php              Purok setup
│       ├── audit.php               Audit trail viewer
│       └── maintenance.php         Settings, backup, and audit cleanup
│
├── api/
│   ├── check_duplicate.php         Live duplicate detection while encoding
│   ├── family_tree.php             Family tree data as JSON
│   ├── resident_search.php         Quick resident lookup as JSON
│   └── statistics.php              Demographic statistics as JSON
│
├── uploads/
│   └── residents/                  Uploaded resident photos (ignored by Git)
│
└── assets/
    ├── css/style.css               Complete custom design system
    ├── js/app.js                   Sidebar, validation helpers, AJAX duplicate check
    ├── js/family-tree.js           SVG family tree layout and renderer
    ├── js/charts.js                Chart.js configuration for every graph
    └── vendor/                     Bootstrap 5.3.3 and Chart.js 4.4.3 hosted locally
```

---

## 3. Installation Guide (XAMPP)

### Step 1 — Copy the project
Place the whole `capstone` folder inside the XAMPP web root:

```
C:\xampp\htdocs\capstone
```

### Step 2 — Start the services
Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.

### Step 3 — Create the database
1. Open <http://localhost/phpmyadmin>.
2. Click the **Import** tab.
3. Choose `capstone/database/schema.sql` and click **Go**.
   This creates the `Capstone` database, all tables, the default users, and the default puroks.
4. Import `capstone/database/seed.sql` the same way to load the sample residents used for testing the
   family tree. Skip this step if you want to start with an empty registry.

You may also run both files from the command line:

```
cd C:\xampp\mysql\bin
mysql -u root < C:\xampp\htdocs\capstone\database\schema.sql
mysql -u root < C:\xampp\htdocs\capstone\database\seed.sql
```

### Step 4 — Check the connection settings
`config/database.php` already contains the default XAMPP credentials:

```php
$servername = "localhost";
$username   = "root";
$password   = "";
$db_name    = "Capstone";
```

Change them only if your MySQL uses a different account.

### Step 5 — Open the system

```
http://localhost/capstone/
```

### Step 6 — Sign in

| Role | Username | Password |
|------|----------|----------|
| Administrator | `admin` | `admin123` |
| Encoder | `encoder` | `encoder123` |

Change both passwords from **User Accounts** after the first sign in.

> The system requires **PHP 7.4 or higher** with the `pdo_mysql` extension, which is enabled by
> default in XAMPP. Bootstrap and Chart.js are stored inside `assets/vendor/`, so the system also
> works without an internet connection.

---

## 4. Sample Data for Testing the Family Tree Automation

`database/seed.sql` loads **6 households, 20 residents, and 32 relationship records** that form a
four-generation clan spanning several households. This is enough to demonstrate every automated
feature during a defense.

### Households

| Household | Family | Purok |
|-----------|--------|-------|
| HH-2026-0001 | Mampen (elders) | Purok Titayan |
| HH-2026-0002 | Mampen (Abdullah) | Purok Titayan |
| HH-2026-0003 | Guiama | Purok Masagana |
| HH-2026-0004 | Sultan | Purok Maharlika |
| HH-2026-0005 | Mampen (Ahmad) | Purok Bagong Pag-asa |
| HH-2026-0006 | Kadil | Purok Masagana |

### Residents

| ID | Name | Sex | Birthdate | Role in the sample family |
|----|------|-----|-----------|---------------------------|
| 1 | Datu Usman Bantuas Mampen | M | 1948-03-12 | Clan founder, married to 2 |
| 2 | Bai Sittie Abas Mampen | F | 1952-07-04 | Wife of 1 |
| 3 | Jamal Abas Mampen | M | 1978-11-20 | Son of 1 and 2 |
| 4 | Abdullah Abas Mampen | M | 1972-05-15 | Son of 1 and 2, married to 5 |
| 5 | Farida Sultan Mampen | F | 1975-09-02 | Wife of 4, daughter of 13 and 14 |
| 6 | Sittie Aisha Sultan Mampen | F | 2006-06-18 | Daughter of 4 and 5, in-school youth |
| 7 | Nashiba Sultan Mampen | F | 2010-08-30 | Daughter of 4 and 5, in-school youth |
| 8 | Omar Sultan Mampen | M | 2014-02-09 | Son of 4 and 5 |
| 9 | Ismael Sarip Guiama | M | 1973-04-11 | Married to 10 |
| 10 | Norhata Abas Guiama | F | 1975-12-01 | Daughter of 1 and 2, wife of 9 |
| 11 | Rania Mampen Guiama | F | 2005-10-14 | Daughter of 9 and 10, working youth |
| 12 | Faisal Mampen Guiama | M | 2009-03-22 | Son of 9 and 10, in-school youth |
| 13 | Hadji Ali Macabangkit Sultan | M | 1948-01-30 | Father of 5 and 15, married to 14 |
| 14 | Bai Norma Ampatuan Sultan | F | 1950-05-25 | Wife of 13 |
| 15 | Nasser Ampatuan Sultan | M | 1980-07-19 | Son of 13 and 14 |
| 16 | Ahmad Sultan Mampen | M | 2000-01-25 | Son of 4 and 5, married to 17 |
| 17 | Jehan Kadil Mampen | F | 2001-11-05 | Wife of 16, daughter of 19 and 20 |
| 18 | Yusuf Kadil Mampen | M | 2024-09-12 | Son of 16 and 17, fourth generation |
| 19 | Abdulrahman Macarambon Kadil | M | 1974-02-14 | Father of 17, married to 20 |
| 20 | Halima Dimaporo Kadil | F | 1978-06-06 | Wife of 19 |

### What to test with this data

| Test | Steps | Expected result |
|------|-------|-----------------|
| Four-generation tree | Family Tree, choose **Datu Usman**, view **Whole clan tree** | 4 generations, 20 members, spouses drawn beside each partner |
| Automatic siblings | Open the profile of **Ahmad Mampen** | Sittie Aisha, Nashiba, and Omar appear as detected full siblings although no sibling record was ever encoded |
| First cousins | Analyzer, **Sittie Aisha** and **Rania Guiama** | `First Cousin` |
| Great-grandparent | Analyzer, **Datu Usman** and **Yusuf** | `Great-Grandfather` |
| Relative by marriage | Analyzer, **Farida** and **Jamal** | `Sister-in-law` |
| Ancestry view | Family Tree, **Ahmad Mampen**, **Ancestors only** | Ahmad, both parents, and all four grandparents |
| Kinship labels | Family Tree, **Ahmad Mampen**, **Whole clan tree** | Every card shows its relation to Ahmad: Lolo, Lola, Ama, Ina, Kapatid, Tiyo, Tiya, Pinsang buo, Anak, Asawa |
| Relative by marriage | Analyzer, **Abdullah Mampen** and **Jehan Mampen** | `Father-in-law` / `Biyenan (lalaki)` |
| Resident photo | Residents, edit any resident, upload a photo | The photo appears on the profile, the list, and inside the family tree card |
| Relationship tracing | Search, *Search by relationship of* **Ahmad Mampen** | Every traced relative with a computed kinship label |
| Duplicate blocking | Register a resident named **Ahmad Mampen** born **2000-01-25** | The live checker and the server both reject the entry |
| Age rule | Relationship, make **Omar Mampen** the parent of **Datu Usman** | Rejected because the parent must be older than the child |
| Circular rule | Relationship, make **Ahmad Mampen** the parent of **Abdullah Mampen** | Rejected because it would create a circular family line |
| Third parent | Relationship, add another parent to **Yusuf** | Rejected because a resident may only have two parents |
| Sibling marriage | Relationship, make **Sittie Aisha** the spouse of **Ahmad** | Rejected because they share the same parents |
| Education report | Education and Work | 20 percent studying, 50 percent working, 20 percent without work, 10 percent retired |

---

## 5. Database Design

| Table | Purpose | Key columns |
|-------|---------|-------------|
| `users` | System accounts and roles | `user_id`, `username`, `password_hash`, `role`, `status` |
| `puroks` | Puroks and sitios of the barangay | `purok_id`, `purok_name`, `sitio` |
| `households` | Family units from the registry form | `household_id`, `household_number`, `family_name`, `purok_id`, `monthly_income` |
| `residents` | Individual resident profiles | `resident_id`, `household_id`, names, `sex`, `birthdate`, `civil_status`, `educational_attainment`, `employment_status`, `photo` |
| `relationships` | Family links that build the tree | `person_id`, `relative_id`, `relationship_type` (`Parent`, `Spouse`, `Sibling`) |
| `audit_logs` | Activity trail | `user_id`, `module`, `action`, `description`, `ip_address` |
| `system_settings` | Barangay profile for report headers | `setting_key`, `setting_value` |

**How the relationship table works.** A `Parent` row means *person_id is the parent of relative_id*.
A `Spouse` row is symmetric and read in both directions. Sibling links are optional because the
system derives siblings from shared parents. This single table therefore stores the whole family
graph, and the family tree is generated from it instead of being stored anywhere.

Referential integrity is enforced with foreign keys. Deleting a resident cascades to their
relationship rows; deleting a household or a purok only unassigns the records that referenced it.

---

## 6. Daily Workflow

1. **Purok Setup** — create the puroks of the barangay (four are pre-loaded).
2. **Households** — register the household unit written on the paper form.
3. **Residents** — encode each member and tag one of them as `Head`. Select the father, mother, or
   spouse in the Family Linkage panel so the tree is built immediately.
4. **Relationships** — add any remaining links for residents that were encoded earlier.
5. **Family Tree** — generate and print the diagram per clan or per resident.
6. **Data Validation** — run the integrity report and correct every critical finding.
7. **Reports** — print the statistical reports, the education report, and the master list.
8. **Maintenance** — download an SQL backup at the end of every encoding session.

---

## 7. Security Notes

- Passwords are hashed with bcrypt; plain passwords are never stored.
- Every SQL statement uses PDO prepared statements with bound parameters.
- All output is escaped with `htmlspecialchars` through the `e()` helper.
- Every form and every delete link carries a CSRF token.
- Pages are guarded by `auth_require_login()` and `auth_require_admin()`.
- Sessions expire after 30 minutes of inactivity and the session ID is regenerated on login.

---

## 8. Updating an Existing Installation

If the database was created before the photo feature was added, run the migration once in phpMyAdmin:

1. Open the **capstone** database
2. Click the **SQL** tab
3. Paste and run:

```sql
ALTER TABLE `residents` ADD COLUMN `photo` VARCHAR(255) DEFAULT NULL AFTER `remarks`;
```

The same statement is stored in `database/migration_add_photo.sql`. A fresh import of `schema.sql`
already contains the column, so the migration is only needed for an existing database.

Uploaded photos are stored in `uploads/residents/` and are excluded from Git through `.gitignore`,
because resident photographs are personal data that should not be published in a public repository.

---

## 9. Troubleshooting

| Problem | Solution |
|---------|----------|
| *Database Connection Failed* page | Start MySQL in XAMPP and import `database/schema.sql`. |
| Blank page after opening a link | Confirm the folder is inside `htdocs` and open it through `http://localhost/capstone/`, not by double-clicking the file. |
| Charts do not appear | Clear the browser cache; the libraries are local, so no internet is needed. |
| *Security token mismatch* | The session expired. Sign in again and resubmit the form. |
| Family tree is empty | Encode at least one `Parent` or `Spouse` relationship for that resident. |
| Cannot delete a record | Only the Administrator role can delete records. |
| *Unknown column 'photo'* | Run the migration in section 8. |
| Photo does not upload | Check that `uploads/residents` exists and is writable, and that the file is under 2 MB. |
