<?php

define('APP_ROOT', dirname(__DIR__));
define('APP_NAME', 'Barangay Demographic Profiling System');
define('APP_SHORT_NAME', 'BDPS');
define('APP_TAGLINE', 'Automated Family Tree Generation and Relationship Analysis');
define('APP_VERSION', '1.0.0');
define('SESSION_NAME', 'BDPS_SESSION');
define('SESSION_TIMEOUT', 1800);
define('RECORDS_PER_PAGE', 10);

$documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/')) : '';
$applicationRoot = str_replace('\\', '/', APP_ROOT);
$basePath = '';
if ($documentRoot !== '' && strpos($applicationRoot, $documentRoot) === 0) {
    $basePath = substr($applicationRoot, strlen($documentRoot));
}
define('BASE_URL', rtrim($basePath, '/') . '/');

date_default_timezone_set('Asia/Manila');

define('PHOTO_UPLOAD_DIR', APP_ROOT . '/uploads/residents');
define('PHOTO_UPLOAD_PATH', 'uploads/residents/');
define('MAX_PHOTO_SIZE', 2097152);
define('MAX_BRANDING_SIZE', 6291456);

define('ANNOUNCEMENT_UPLOAD_DIR', APP_ROOT . '/uploads/announcements');
define('ANNOUNCEMENT_UPLOAD_PATH', 'uploads/announcements/');
define('MAX_ANNOUNCEMENT_IMAGE_SIZE', 3145728);

const ALLOWED_PHOTO_TYPES = [
    IMAGETYPE_JPEG => 'jpg',
    IMAGETYPE_PNG  => 'png',
    IMAGETYPE_GIF  => 'gif',
    IMAGETYPE_WEBP => 'webp',
];

const ANNOUNCEMENT_CATEGORY_OPTIONS = ['Ayuda', 'Health', 'Event', 'Advisory', 'General'];

const ANNOUNCEMENT_STATUS_OPTIONS = ['Published', 'Draft'];

const SEX_OPTIONS = ['Male', 'Female'];

const CIVIL_STATUS_OPTIONS = ['Single', 'Married', 'Widow/er', 'Separated'];

const RELATION_TO_HEAD_OPTIONS = [
    'Head',
    'Husband/Wife',
    'Father/Mother',
    'Uncle/Auntie',
    'Son/Daughter',
    'Other',
];

const EDUCATION_OPTIONS = [
    'None',
    'Day Care',
    'Pre-School',
    'Grade 1',
    'Grade 2',
    'Grade 3',
    'Grade 4',
    'Grade 5',
    'Grade 6',
    'Grade 7',
    'Grade 8',
    'Grade 9',
    'Grade 10',
    'Grade 11',
    'Grade 12',
    '1st Year',
    '2nd Year',
    '3rd Year',
    '4th Year',
    'Vocational',
    'TESDA',
    'ALS',
    'Masteral',
    'Doctorate',
];

const EMPLOYMENT_STATUS_OPTIONS = ['Studying', 'Employed', 'Unemployed', 'Retired'];

const YOUTH_CLASSIFICATION_OPTIONS = [
    'None' => 'Not Applicable',
    'ISY'  => 'In-School Youth',
    'WS'   => 'Working Student',
    'WY'   => 'Working Youth',
    'OSY'  => 'Out-of-School Youth',
];

const RESIDENT_STATUS_OPTIONS = ['Active', 'Deceased', 'Transferred'];

const HOUSE_OWNERSHIP_OPTIONS = ['Owned', 'Rented', 'Shared', 'Caretaker'];

const RELATIONSHIP_TYPE_OPTIONS = ['Parent', 'Step-Parent', 'Spouse', 'Sibling'];

const USER_ROLE_OPTIONS = ['Admin', 'Encoder'];

const AGE_GROUPS = [
    ['label' => '0-4 (Infant/Toddler)', 'min' => 0,  'max' => 4],
    ['label' => '5-9 (Early Childhood)', 'min' => 5,  'max' => 9],
    ['label' => '10-14 (Late Childhood)', 'min' => 10, 'max' => 14],
    ['label' => '15-19 (Adolescent)', 'min' => 15, 'max' => 19],
    ['label' => '20-29 (Young Adult)', 'min' => 20, 'max' => 29],
    ['label' => '30-39 (Adult)', 'min' => 30, 'max' => 39],
    ['label' => '40-49 (Middle Age)', 'min' => 40, 'max' => 49],
    ['label' => '50-59 (Pre-Senior)', 'min' => 50, 'max' => 59],
    ['label' => '60-69 (Senior)', 'min' => 60, 'max' => 69],
    ['label' => '70 and above (Elderly)', 'min' => 70, 'max' => 200],
];

const MIN_PARENT_AGE_GAP = 12;
const MAX_PARENT_AGE_GAP = 65;
