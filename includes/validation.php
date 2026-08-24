<?php

function validate_resident_input(PDO $pdo, int $excludeId = 0): array
{
    $errors = [];

    $data = [
        'household_id'           => post_int('household_id') ?: null,
        'first_name'             => post_value('first_name'),
        'middle_name'            => null_if_blank(post_value('middle_name')),
        'last_name'              => post_value('last_name'),
        'suffix'                 => null_if_blank(post_value('suffix')),
        'relation_to_head'       => post_value('relation_to_head'),
        'relation_other_detail'  => null_if_blank(post_value('relation_other_detail')),
        'sex'                    => post_value('sex'),
        'birthdate'              => post_value('birthdate'),
        'birthplace'             => null_if_blank(post_value('birthplace')),
        'civil_status'           => post_value('civil_status'),
        'educational_attainment' => post_value('educational_attainment'),
        'school_name'            => null_if_blank(post_value('school_name')),
        'occupation'             => null_if_blank(post_value('occupation')),
        'employment_status'      => post_value('employment_status'),
        'youth_classification'   => post_value('youth_classification', 'None'),
        'monthly_income'         => (float) post_value('monthly_income', 0),
        'contact_number'         => null_if_blank(post_value('contact_number')),
        'religion'               => null_if_blank(post_value('religion')),
        'ethnicity'              => null_if_blank(post_value('ethnicity')),
        'is_voter'               => post_checkbox('is_voter'),
        'is_pwd'                 => post_checkbox('is_pwd'),
        'is_solo_parent'         => post_checkbox('is_solo_parent'),
        'is_fourps'              => post_checkbox('is_fourps'),
        'status'                 => post_value('status', 'Active'),
        'date_registered'        => post_value('date_registered', date('Y-m-d')),
        'remarks'                => null_if_blank(post_value('remarks')),
        'photo'                  => null,
        'created_by'             => auth_id() ?: null,
    ];

    if ($data['first_name'] === '') {
        $errors[] = 'The first name is required.';
    }
    if ($data['last_name'] === '') {
        $errors[] = 'The last name is required.';
    }
    if (!in_array($data['sex'], SEX_OPTIONS, true)) {
        $errors[] = 'Please select a valid sex.';
    }
    if (!in_array($data['civil_status'], CIVIL_STATUS_OPTIONS, true)) {
        $errors[] = 'Please select a valid civil status.';
    }
    if (!in_array($data['relation_to_head'], RELATION_TO_HEAD_OPTIONS, true)) {
        $errors[] = 'Please select a valid relation to the household head.';
    }
    if (!in_array($data['educational_attainment'], EDUCATION_OPTIONS, true)) {
        $errors[] = 'Please select a valid educational attainment.';
    }
    if (!in_array($data['employment_status'], EMPLOYMENT_STATUS_OPTIONS, true)) {
        $errors[] = 'Please select a valid work status.';
    }
    if (!array_key_exists($data['youth_classification'], YOUTH_CLASSIFICATION_OPTIONS)) {
        $errors[] = 'Please select a valid youth classification.';
    }
    if (!in_array($data['status'], RESIDENT_STATUS_OPTIONS, true)) {
        $errors[] = 'Please select a valid record status.';
    }

    if ($data['birthdate'] === '') {
        $errors[] = 'The birthdate is required.';
    } else {
        $birth = date_create($data['birthdate']);
        if ($birth === false) {
            $errors[] = 'The birthdate is not a valid date.';
        } elseif ($birth > new DateTime('today')) {
            $errors[] = 'The birthdate cannot be a future date.';
        } elseif ((int) $birth->format('Y') < 1900) {
            $errors[] = 'The birthdate must be later than the year 1900.';
        }
    }

    if ($data['date_registered'] === '' || date_create($data['date_registered']) === false) {
        $errors[] = 'The registration date is not valid.';
    }

    if ($data['relation_to_head'] === 'Other' && $data['relation_other_detail'] === null) {
        $errors[] = 'Please specify the position in the family for the Other relation.';
    }

    if ($data['employment_status'] === 'Studying' && $data['school_name'] === null) {
        $errors[] = 'The name of the school is required for a resident who is studying.';
    }

    if ($data['contact_number'] !== null && !preg_match('/^[0-9+\-\s()]{7,20}$/', $data['contact_number'])) {
        $errors[] = 'The contact number format is not valid.';
    }

    if (empty($errors) && resident_exists($pdo, $data['first_name'], $data['middle_name'], $data['last_name'], $data['birthdate'], $excludeId)) {
        $errors[] = 'A resident with the same complete name and birthdate is already registered.';
    }

    if (empty($errors) && resident_exists_by_name_and_birthdate($pdo, $data['first_name'], $data['last_name'], $data['birthdate'], $excludeId)) {
        $errors[] = 'A resident with the same first name, last name, and birthdate is already registered. Please verify the record before encoding a new one.';
    }

    if (empty($errors) && $data['relation_to_head'] === 'Head' && $data['household_id'] !== null) {
        if (household_has_head($pdo, (int) $data['household_id'], $excludeId)) {
            $errors[] = 'The selected household already has a registered head.';
        }
    }

    $age = calculate_age($data['birthdate']);
    if ($age < 13 || $age > 21) {
        $data['youth_classification'] = 'None';
    }

    return ['data' => $data, 'errors' => $errors];
}

function validate_household_input(PDO $pdo, int $excludeId = 0): array
{
    $errors = [];

    $data = [
        'household_number'   => post_value('household_number'),
        'family_name'        => post_value('family_name'),
        'purok_id'           => post_int('purok_id') ?: null,
        'provincial_address' => null_if_blank(post_value('provincial_address')),
        'ethnicity'          => null_if_blank(post_value('ethnicity')),
        'religion'           => null_if_blank(post_value('religion')),
        'monthly_income'     => (float) post_value('monthly_income', 0),
        'length_of_stay'     => null_if_blank(post_value('length_of_stay')),
        'contact_number'     => null_if_blank(post_value('contact_number')),
        'house_ownership'    => post_value('house_ownership', 'Owned'),
        'water_source'       => null_if_blank(post_value('water_source')),
        'toilet_facility'    => null_if_blank(post_value('toilet_facility')),
        'remarks'            => null_if_blank(post_value('remarks')),
        'date_registered'    => post_value('date_registered', date('Y-m-d')),
        'created_by'         => auth_id() ?: null,
    ];

    if ($data['household_number'] === '') {
        $errors[] = 'The household number is required.';
    }
    if ($data['family_name'] === '') {
        $errors[] = 'The family name is required.';
    }
    if (!in_array($data['house_ownership'], HOUSE_OWNERSHIP_OPTIONS, true)) {
        $errors[] = 'Please select a valid house ownership type.';
    }
    if ($data['monthly_income'] < 0) {
        $errors[] = 'The monthly income cannot be negative.';
    }
    if ($data['date_registered'] === '' || date_create($data['date_registered']) === false) {
        $errors[] = 'The registration date is not valid.';
    }
    if ($data['contact_number'] !== null && !preg_match('/^[0-9+\-\s()]{7,20}$/', $data['contact_number'])) {
        $errors[] = 'The contact number format is not valid.';
    }
    if ($data['household_number'] !== '' && household_number_exists($pdo, $data['household_number'], $excludeId)) {
        $errors[] = 'The household number is already used by another household.';
    }

    return ['data' => $data, 'errors' => $errors];
}

function validate_user_input(PDO $pdo, int $excludeId = 0, bool $requirePassword = true): array
{
    $errors = [];

    $data = [
        'username'       => post_value('username'),
        'password'       => post_value('password'),
        'full_name'      => post_value('full_name'),
        'position'       => null_if_blank(post_value('position')),
        'contact_number' => null_if_blank(post_value('contact_number')),
        'role'           => post_value('role', 'Encoder'),
        'status'         => post_value('status', 'Active'),
    ];

    $confirmPassword = post_value('confirm_password');

    if ($data['username'] === '' || !preg_match('/^[A-Za-z0-9._]{4,50}$/', $data['username'])) {
        $errors[] = 'The username must be 4 to 50 characters and may only contain letters, numbers, dots, and underscores.';
    }
    if ($data['full_name'] === '') {
        $errors[] = 'The full name is required.';
    }
    if (!in_array($data['role'], USER_ROLE_OPTIONS, true)) {
        $errors[] = 'Please select a valid user role.';
    }
    if (!in_array($data['status'], ['Active', 'Disabled'], true)) {
        $errors[] = 'Please select a valid account status.';
    }
    if ($requirePassword || $data['password'] !== '') {
        if (strlen($data['password']) < 6) {
            $errors[] = 'The password must be at least 6 characters long.';
        }
        if ($data['password'] !== $confirmPassword) {
            $errors[] = 'The password and its confirmation do not match.';
        }
    }
    if ($data['username'] !== '' && user_username_exists($pdo, $data['username'], $excludeId)) {
        $errors[] = 'The username is already taken by another account.';
    }

    return ['data' => $data, 'errors' => $errors];
}

function resident_form_defaults(): array
{
    return [
        'resident_id'            => 0,
        'household_id'           => 0,
        'first_name'             => '',
        'middle_name'            => '',
        'last_name'              => '',
        'suffix'                 => '',
        'relation_to_head'       => 'Son/Daughter',
        'relation_other_detail'  => '',
        'sex'                    => 'Male',
        'birthdate'              => '',
        'birthplace'             => '',
        'civil_status'           => 'Single',
        'educational_attainment' => 'None',
        'school_name'            => '',
        'occupation'             => '',
        'employment_status'      => 'Unemployed',
        'youth_classification'   => 'None',
        'monthly_income'         => '0.00',
        'contact_number'         => '',
        'religion'               => '',
        'ethnicity'              => '',
        'is_voter'               => 0,
        'is_pwd'                 => 0,
        'is_solo_parent'         => 0,
        'is_fourps'              => 0,
        'status'                 => 'Active',
        'date_registered'        => date('Y-m-d'),
        'remarks'                => '',
        'photo'                  => '',
    ];
}

function household_form_defaults(): array
{
    return [
        'household_id'       => 0,
        'household_number'   => '',
        'family_name'        => '',
        'purok_id'           => 0,
        'provincial_address' => '',
        'ethnicity'          => '',
        'religion'           => '',
        'monthly_income'     => '0.00',
        'length_of_stay'     => '',
        'contact_number'     => '',
        'house_ownership'    => 'Owned',
        'water_source'       => '',
        'toilet_facility'    => '',
        'remarks'            => '',
        'date_registered'    => date('Y-m-d'),
    ];
}

function merge_form_values(array $defaults, array $values): array
{
    $merged = $defaults;
    foreach ($defaults as $key => $value) {
        if (array_key_exists($key, $values) && $values[$key] !== null) {
            $merged[$key] = $values[$key];
        }
    }
    return $merged;
}

function validate_announcement_input(): array
{
    $errors = [];

    $data = [
        'title'        => trim(post_value('title')),
        'category'     => post_value('category'),
        'body'         => trim(post_value('body')),
        'status'       => post_value('status'),
        'published_at' => post_value('published_at'),
    ];

    if ($data['title'] === '') {
        $errors[] = 'The announcement title is required.';
    } elseif (mb_strlen($data['title']) > 150) {
        $errors[] = 'The announcement title must not be longer than 150 characters.';
    }

    if ($data['body'] === '') {
        $errors[] = 'The announcement message is required.';
    } elseif (mb_strlen($data['body']) > 4000) {
        $errors[] = 'The announcement message must not be longer than 4000 characters.';
    }

    if (!in_array($data['category'], ANNOUNCEMENT_CATEGORY_OPTIONS, true)) {
        $errors[] = 'Select a valid announcement category.';
    }

    if (!in_array($data['status'], ANNOUNCEMENT_STATUS_OPTIONS, true)) {
        $errors[] = 'Select a valid announcement status.';
    }

    if ($data['published_at'] === '' || date_create($data['published_at']) === false) {
        $errors[] = 'Enter a valid publish date.';
    }

    return ['errors' => $errors, 'data' => $data];
}
