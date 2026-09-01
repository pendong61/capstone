<?php
if (!defined('APP_NAME')) {
    exit('Direct access is not allowed.');
}
?>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Personal Information</h3>
                    <p>Encode the details exactly as written on the Registry of Barangay Inhabitants form.</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="first_name">First name</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" value="<?= e($resident['first_name']) ?>" maxlength="60" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="middle_name">Middle name</label>
                        <input type="text" class="form-control" id="middle_name" name="middle_name" value="<?= e($resident['middle_name']) ?>" maxlength="60">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="last_name">Last name</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" value="<?= e($resident['last_name']) ?>" maxlength="60" required>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label" for="suffix">Suffix</label>
                        <input type="text" class="form-control" id="suffix" name="suffix" value="<?= e($resident['suffix']) ?>" maxlength="15" placeholder="Jr">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label" for="sex">Sex</label>
                        <select class="form-select" id="sex" name="sex" required>
                            <?php foreach (SEX_OPTIONS as $option): ?>
                                <option value="<?= e($option) ?>" <?= $resident['sex'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="birthdate">Birthdate</label>
                        <input type="date" class="form-control" id="birthdate" name="birthdate" value="<?= e($resident['birthdate']) ?>" max="<?= e(date('Y-m-d')) ?>" required>
                        <div class="form-text" id="agePreview"></div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="civil_status">Civil status</label>
                        <select class="form-select" id="civil_status" name="civil_status" required>
                            <?php foreach (CIVIL_STATUS_OPTIONS as $option): ?>
                                <option value="<?= e($option) ?>" <?= $resident['civil_status'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="birthplace">Birthplace</label>
                        <input type="text" class="form-control" id="birthplace" name="birthplace" value="<?= e($resident['birthplace']) ?>" maxlength="120">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="contact_number">Contact number</label>
                        <input type="text" class="form-control" id="contact_number" name="contact_number" value="<?= e($resident['contact_number']) ?>" maxlength="20">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="religion">Religion</label>
                        <input type="text" class="form-control" id="religion" name="religion" value="<?= e($resident['religion']) ?>" maxlength="60">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="ethnicity">Ethnicity</label>
                        <input type="text" class="form-control" id="ethnicity" name="ethnicity" value="<?= e($resident['ethnicity']) ?>" maxlength="60">
                    </div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Education, Work, and Classification</h3>
                    <p>Used by the education and employment analytics of the system.</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="educational_attainment">Highest educational attainment</label>
                        <select class="form-select" id="educational_attainment" name="educational_attainment" required>
                            <?php foreach (EDUCATION_OPTIONS as $option): ?>
                                <option value="<?= e($option) ?>" <?= $resident['educational_attainment'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="employment_status">Work status</label>
                        <select class="form-select" id="employment_status" name="employment_status" required>
                            <?php foreach (EMPLOYMENT_STATUS_OPTIONS as $option): ?>
                                <option value="<?= e($option) ?>" <?= $resident['employment_status'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="school_name">Name of school</label>
                        <input type="text" class="form-control" id="school_name" name="school_name" value="<?= e($resident['school_name']) ?>" maxlength="120">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="occupation">Profession or nature of work</label>
                        <input type="text" class="form-control" id="occupation" name="occupation" value="<?= e($resident['occupation']) ?>" maxlength="120">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="monthly_income">Personal monthly income</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="monthly_income" name="monthly_income" value="<?= e($resident['monthly_income']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="youth_classification">Youth classification (13 to 21 years old)</label>
                        <select class="form-select" id="youth_classification" name="youth_classification">
                            <?php foreach (YOUTH_CLASSIFICATION_OPTIONS as $code => $label): ?>
                                <option value="<?= e($code) ?>" <?= $resident['youth_classification'] === $code ? 'selected' : '' ?>><?= e($code === 'None' ? $label : $code . ' - ' . $label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Sector membership</label>
                        <div class="d-flex flex-wrap gap-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_voter" name="is_voter" value="1" <?= (int) $resident['is_voter'] === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_voter">Registered voter</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_pwd" name="is_pwd" value="1" <?= (int) $resident['is_pwd'] === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_pwd">Person with disability</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_solo_parent" name="is_solo_parent" value="1" <?= (int) $resident['is_solo_parent'] === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_solo_parent">Solo parent</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_fourps" name="is_fourps" value="1" <?= (int) $resident['is_fourps'] === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_fourps">4Ps beneficiary</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php if (!empty($showLinkage)): ?>
            <script id="residentPickerData" type="application/json"><?= json_encode(array_map(static function (array $row): array {
                return [
                    'id'     => (int) $row['resident_id'],
                    'name'   => resident_listing_name($row),
                    'sex'    => $row['sex'],
                    'age'    => (int) $row['age'],
                    'last'   => mb_strtolower((string) $row['last_name']),
                    'middle' => mb_strtolower((string) ($row['middle_name'] ?? '')),
                    'house'  => (string) ($row['household_number'] ?? ''),
                ];
            }, $residentOptions), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

            <div class="panel">
                <div class="panel-header">
                    <div>
                        <h3>Family Linkage</h3>
                        <p>Optional. The system builds the family tree automatically from the links encoded here.</p>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="fatherSearch">Father</label>
                            <div class="rpicker" data-rpicker data-rpicker-role="father" data-rpicker-sex="Male">
                                <input type="hidden" name="father_id" id="father_id" value="<?= post_int('father_id') > 0 ? (int) post_int('father_id') : '' ?>">
                                <input type="text" class="form-control rpicker-input" id="fatherSearch" placeholder="Type a name to search" autocomplete="off">
                                <button class="rpicker-clear" type="button" data-rpicker-clear hidden>Clear</button>
                                <div class="rpicker-menu" hidden></div>
                            </div>
                            <select class="form-select form-select-sm mt-2" name="father_link" aria-label="Type of father link">
                                <option value="Parent" <?= post_value('father_link', 'Parent') === 'Parent' ? 'selected' : '' ?>>Biological father</option>
                                <option value="Step-Parent" <?= post_value('father_link') === 'Step-Parent' ? 'selected' : '' ?>>Step-father</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="motherSearch">Mother</label>
                            <div class="rpicker" data-rpicker data-rpicker-role="mother" data-rpicker-sex="Female">
                                <input type="hidden" name="mother_id" id="mother_id" value="<?= post_int('mother_id') > 0 ? (int) post_int('mother_id') : '' ?>">
                                <input type="text" class="form-control rpicker-input" id="motherSearch" placeholder="Type a name to search" autocomplete="off">
                                <button class="rpicker-clear" type="button" data-rpicker-clear hidden>Clear</button>
                                <div class="rpicker-menu" hidden></div>
                            </div>
                            <select class="form-select form-select-sm mt-2" name="mother_link" aria-label="Type of mother link">
                                <option value="Parent" <?= post_value('mother_link', 'Parent') === 'Parent' ? 'selected' : '' ?>>Biological mother</option>
                                <option value="Step-Parent" <?= post_value('mother_link') === 'Step-Parent' ? 'selected' : '' ?>>Step-mother</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="spouseSearch">Spouse</label>
                            <div class="rpicker" data-rpicker data-rpicker-role="spouse" data-rpicker-sex="">
                                <input type="hidden" name="spouse_id" id="spouse_id" value="<?= post_int('spouse_id') > 0 ? (int) post_int('spouse_id') : '' ?>">
                                <input type="text" class="form-control rpicker-input" id="spouseSearch" placeholder="Type a name to search" autocomplete="off">
                                <button class="rpicker-clear" type="button" data-rpicker-clear hidden>Clear</button>
                                <div class="rpicker-menu" hidden></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="spouseTwoSearch">Another spouse</label>
                            <div class="rpicker" data-rpicker data-rpicker-role="spouse" data-rpicker-sex="">
                                <input type="hidden" name="spouse_id_two" id="spouse_id_two" value="<?= post_int('spouse_id_two') > 0 ? (int) post_int('spouse_id_two') : '' ?>">
                                <input type="text" class="form-control rpicker-input" id="spouseTwoSearch" placeholder="Leave blank if not applicable" autocomplete="off">
                                <button class="rpicker-clear" type="button" data-rpicker-clear hidden>Clear</button>
                                <div class="rpicker-menu" hidden></div>
                            </div>
                            <div class="form-text">More spouses can be added later from the Relationships page.</div>
                        </div>

                        <div class="col-12">
                            <div class="alert alert-info mb-0">
                                Type a few letters of a name to search. The system suggests likely parents from the surname
                                and middle name entered above, detects siblings once the parents are encoded, validates the
                                age gap, and blocks circular family records before saving.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Household Assignment</h3>
                    <p>Link the resident to a registered household unit.</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="mb-3">
                    <label class="form-label" for="household_id">Household</label>
                    <select class="form-select" id="household_id" name="household_id">
                        <option value="">Not assigned</option>
                        <?php foreach ($households as $household): ?>
                            <option value="<?= (int) $household['household_id'] ?>" <?= (int) $resident['household_id'] === (int) $household['household_id'] ? 'selected' : '' ?>>
                                <?= e($household['household_number'] . ' - ' . $household['family_name'] . ' (' . ($household['purok_name'] ?: 'No purok') . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Households are created in the Households module.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="relation_to_head">Relation to the head</label>
                    <select class="form-select" id="relation_to_head" name="relation_to_head" required>
                        <?php foreach (RELATION_TO_HEAD_OPTIONS as $option): ?>
                            <option value="<?= e($option) ?>" <?= $resident['relation_to_head'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="relation_other_detail">Specify the position in the family</label>
                    <input type="text" class="form-control" id="relation_other_detail" name="relation_other_detail" value="<?= e($resident['relation_other_detail']) ?>" maxlength="60">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="date_registered">Date registered</label>
                    <input type="date" class="form-control" id="date_registered" name="date_registered" value="<?= e($resident['date_registered']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="status">Record status</label>
                    <select class="form-select" id="status" name="status" required>
                        <?php foreach (RESIDENT_STATUS_OPTIONS as $option): ?>
                            <option value="<?= e($option) ?>" <?= $resident['status'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="remarks">Remarks</label>
                    <textarea class="form-control" id="remarks" name="remarks" rows="3" maxlength="255"><?= e($resident['remarks']) ?></textarea>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Resident Photo</h3>
                    <p>Shown on the profile and inside the family tree diagram.</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="photo-field">
                    <div class="photo-preview" id="photoPreview">
                        <?php if (!empty($resident['photo'])): ?>
                            <img src="<?= e(resident_photo_url($resident['photo'])) ?>" alt="Resident photo">
                        <?php else: ?>
                            <span><?= e(name_initials($resident)) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="flex-grow-1">
                        <label class="form-label" for="photo">Upload photo</label>
                        <input type="file" class="form-control" id="photo" name="photo" accept="image/jpeg,image/png,image/gif,image/webp">
                        <div class="form-text">JPG, PNG, GIF, or WEBP. Maximum size is <?= (int) (MAX_PHOTO_SIZE / 1048576) ?> MB.</div>
                        <?php if (!empty($resident['photo'])): ?>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="remove_photo" name="remove_photo" value="1">
                                <label class="form-check-label" for="remove_photo">Remove the current photo</label>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Duplicate Detection</h3>
                    <p>The registry is checked while the name and birthdate are typed.</p>
                </div>
            </div>
            <div class="panel-body">
                <div id="duplicateNotice"
                     data-endpoint="<?= e(url('api/check_duplicate.php')) ?>"
                     data-exclude="<?= (int) ($excludeId ?? 0) ?>"></div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-body d-grid gap-2">
                <button class="btn btn-primary" type="submit" data-loading="Saving"><?= e($submitLabel) ?></button>
                <a class="btn btn-outline-line" href="<?= e(url('pages/residents/index.php')) ?>">Cancel</a>
            </div>
        </div>
    </div>
</div>
