# Web-Based Barangay Demographic Profiling System

### with Automated Family Tree Generation and Relationship Analysis

A capstone-level web application for **Barangay Guiday T. Biruar, Parang, Maguindanao del Norte**. It
digitizes the *Registry of Barangay Inhabitants* form, links every resident to a household, and
automatically builds family trees from the encoded relationships. It also validates the logic of those relationships, traces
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
- Barangay profile settings and the two branding images (the background photograph and the official
  seal of the sign in page) are uploaded from Maintenance; the system renames and stores the files,
  so the file name on the encoder computer does not matter.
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
│   ├── schema_online.sql           Same as schema.sql without CREATE DATABASE, for free hosting
│   ├── seed_online.sql             Same as seed.sql without USE, for free hosting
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
│   │   ├── masterlist.php          Printable master list and CSV export
│   │   ├── registry_form.php       Printable Registry of Barangay Inhabitants (per household)
│   │   └── resident_form.php       Printable resident registration form (per resident)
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

`database/seed.sql` loads **70 households and 278 residents** spread evenly across the seven puroks
of the barangay, with **407 encoded relationships**. Every purok carries exactly ten households.

The data is **fictitious**. The names, birthdates, and household details were generated for testing
and do not belong to real residents. Replace them with the actual registry once encoding begins.

### Puroks

| Purok | Households | Residents |
|-------|-----------|-----------|
| Purok Malingaw | 10 | about 40 |
| Purok Muslim | 10 | about 40 |
| Purok Talipasan | 10 | about 40 |
| Purok Maputi | 10 | about 40 |
| Purok Marigalupa | 10 | about 40 |
| Purok Titayan | 10 | about 40 |
| Purok Lubosta | 10 | about 40 |

### How the households were built

Each purok follows the same pattern so that the family tree has real depth to draw:

| Households | Composition |
|------------|-------------|
| 1 | An elder couple of the first clan, with one unmarried adult child |
| 2 and 3 | Headed by the children of that elder couple, each with two to four children |
| 4 | Headed by a grandchild of the elder couple, with young children of their own |
| 5 | An elder couple of the second clan |
| 6 and 7 | Headed by the children of the second elder couple |
| 8 | A young couple with small children |
| 9 | A solo parent household |
| 10 | A pre-senior couple with adult children |

Households 1 to 4 therefore form a **four generation clan**, from the elder couple down to their
great-grandchildren, spread across four separate households in the same purok.

### What to test with this data

| Test | Steps | Expected result |
|------|-------|-----------------|
| Four-generation tree | Family Tree, pick any resident of household 1 of a purok, **Whole clan tree** | Four generations drawn across four households |
| Automatic siblings | Open the profile of any child in households 2, 3, 6, or 7 | Their brothers and sisters appear although no sibling record was encoded |
| Kinship labels | Family Tree on any clan member | Every card is labelled Lolo, Lola, Ama, Ina, Kapatid, Tiyo, Tiya, Pinsan, Anak, Apo, or Asawa |
| Relative by marriage | Analyzer, a household head and the parent of their spouse | `Father-in-law` / `Biyenan (lalaki)` |
| Relationship tracing | Search, *Search by relationship of* any resident | Every traced relative with a computed kinship label |
| Duplicate blocking | Register a resident using the name and birthdate of an existing one | The live checker and the server both reject the entry |
| Validation report | Data Validation | Zero critical findings on the shipped data, so any finding you see later came from your own encoding |
| Per purok report | Statistical Reports | Seven puroks with ten households each |
| Education report | Education and Work | Roughly 29 percent studying, 40 percent working, 23 percent without work, 8 percent retired |

## 5. Database Design

| Table | Purpose | Key columns |
|-------|---------|-------------|
| `users` | System accounts and roles | `user_id`, `username`, `password_hash`, `role`, `status` |
| `puroks` | Puroks and sitios of the barangay | `purok_id`, `purok_name`, `sitio` |
| `households` | Family units from the registry form | `household_id`, `household_number`, `family_name`, `purok_id`, `monthly_income` |
| `residents` | Individual resident profiles | `resident_id`, `household_id`, names, `sex`, `birthdate`, `civil_status`, `educational_attainment`, `employment_status`, `photo` |
| `relationships` | Family links that build the tree | `person_id`, `relative_id`, `relationship_type` (`Parent`, `Spouse`, `Sibling`) |
| `audit_logs` | Activity trail | `user_id`, `module`, `action`, `description`, `ip_address` |
| `system_settings` | Barangay profile for report headers | `setting_key`, `setting_value` (barangay name, municipality, province, republic heading, captain, system title) |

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
7. **Printable forms** — print the blank forms before going to the field, then print the encoded
   copy for the household file:
   - *Household Registry Form* (`pages/reports/registry_form.php`) reproduces the paper Registry of
     Barangay Inhabitants. Open it blank from **Register Household** or **Register Resident**, or
     already filled from any household through the **Form** button or **Registry form** button.
     `?rows=16` prints a longer blank sheet.
   - *Resident Registration Form* (`pages/reports/resident_form.php`) prints one resident on a
     single sheet with the 2x2 photo box, the sectoral check boxes, and the family linkage.
     Open it blank from **Register Resident**, or filled from the resident profile through
     **Print registration form**, or from the resident list through the **Form** button.
8. **Reports** — print the statistical reports, the education report, and the master list.
9. **Maintenance** — download an SQL backup at the end of every encoding session.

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

## 9. Free Online Hosting

The system runs on any shared host that offers PHP 8 and MySQL. It was tested on a free
InfinityFree account, but the steps are the same on AwardSpace or any cPanel host.

### Step 1 - Create the hosting account

Sign up at `infinityfree.com`, create a site, and take note of the free subdomain that is issued
(for example `barangay-biruar.great-site.net`).

### Step 2 - Create the database

In the control panel open **MySQL Databases** and create one. The panel then shows four values that
are different from the XAMPP ones:

| Value | Example |
| --- | --- |
| Hostname | `sql203.infinityfree.com` |
| Database name | `if0_39281746_capstone` |
| Username | `if0_39281746` |
| Password | the one chosen during sign-up |

### Step 3 - Import the online SQL files

Free hosts do not allow `CREATE DATABASE`, so import these two files instead of the XAMPP ones:

1. `database/schema_online.sql`
2. `database/seed_online.sql`

They are identical to `schema.sql` and `seed.sql` with the `CREATE DATABASE` and `USE` lines removed.
Open **phpMyAdmin** from the control panel, click the database that was created, then import the
schema first and the seed second.

### Step 4 - Point the system at the new database

Edit `config/database.php` and replace the four values at the top with the ones from Step 2:

```php
$servername = "sql203.infinityfree.com";
$username   = "if0_39281746";
$password   = "the database password";
$db_name    = "if0_39281746_capstone";
```

### Step 5 - Upload the files

Open **File Manager** (or connect with FileZilla over FTP), enter the `htdocs` folder, and upload the
project so that `index.php` sits directly inside `htdocs`. Uploading the zip and extracting it in the
File Manager is far faster than uploading file by file.

Give the `uploads/residents` folder write permission (`755`) so resident photos can still be saved.

### Step 6 - Secure the deployment

The moment the site is reachable from the internet, sign in and change both default accounts under
**User Accounts**. Leaving `admin/admin123` on a public site exposes the whole registry.

Free hosting is suitable for a defense demonstration. For real barangay records, use hosting that the
local government controls, enable HTTPS, and keep the registry behind an account per encoder.

---

## 10. Troubleshooting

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
