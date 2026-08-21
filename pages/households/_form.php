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
                    <h3>Household Identification</h3>
                    <p>Matches the header portion of the Registry of Barangay Inhabitants form.</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="household_number">Household number</label>
                        <input type="text" class="form-control" id="household_number" name="household_number" value="<?= e($household['household_number']) ?>" maxlength="30" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="family_name">Family name</label>
                        <input type="text" class="form-control" id="family_name" name="family_name" value="<?= e($household['family_name']) ?>" maxlength="80" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="purok_id">Purok</label>
                        <select class="form-select" id="purok_id" name="purok_id">
                            <option value="">Not assigned</option>
                            <?php foreach ($puroks as $purok): ?>
                                <option value="<?= (int) $purok['purok_id'] ?>" <?= (int) $household['purok_id'] === (int) $purok['purok_id'] ? 'selected' : '' ?>>
                                    <?= e($purok['purok_name'] . ($purok['sitio'] ? ' - ' . $purok['sitio'] : '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="provincial_address">Provincial address</label>
                        <input type="text" class="form-control" id="provincial_address" name="provincial_address" value="<?= e($household['provincial_address']) ?>" maxlength="180">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="ethnicity">Ethnicity</label>
                        <input type="text" class="form-control" id="ethnicity" name="ethnicity" value="<?= e($household['ethnicity']) ?>" maxlength="60">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="religion">Religion</label>
                        <input type="text" class="form-control" id="religion" name="religion" value="<?= e($household['religion']) ?>" maxlength="60">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="contact_number">Head contact number</label>
                        <input type="text" class="form-control" id="contact_number" name="contact_number" value="<?= e($household['contact_number']) ?>" maxlength="20">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="monthly_income">Family monthly income</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="monthly_income" name="monthly_income" value="<?= e($household['monthly_income']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="length_of_stay">Length of stay in the barangay</label>
                        <input type="text" class="form-control" id="length_of_stay" name="length_of_stay" value="<?= e($household['length_of_stay']) ?>" maxlength="40" placeholder="12 Years">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="date_registered">Date registered</label>
                        <input type="date" class="form-control" id="date_registered" name="date_registered" value="<?= e($household['date_registered']) ?>" required>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Housing Condition</h3>
                    <p>Supplementary information used in the household profiling reports.</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="house_ownership">House ownership</label>
                        <select class="form-select" id="house_ownership" name="house_ownership">
                            <?php foreach (HOUSE_OWNERSHIP_OPTIONS as $option): ?>
                                <option value="<?= e($option) ?>" <?= $household['house_ownership'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="water_source">Source of water</label>
                        <input type="text" class="form-control" id="water_source" name="water_source" value="<?= e($household['water_source']) ?>" maxlength="60">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="toilet_facility">Toilet facility</label>
                        <input type="text" class="form-control" id="toilet_facility" name="toilet_facility" value="<?= e($household['toilet_facility']) ?>" maxlength="60">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="remarks">Remarks</label>
                        <textarea class="form-control" id="remarks" name="remarks" rows="3" maxlength="255"><?= e($household['remarks']) ?></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="panel">
            <div class="panel-header"><div><h3>Guide</h3></div></div>
            <div class="panel-body">
                <p class="small text-muted">
                    A household is the family unit written on one registry form. After saving the household, register each
                    member under the Residents module and tag one of them as the Head of the family.
                </p>
                <ul class="legend-list mb-0">
                    <li><span>Household number format</span><strong>HH-YEAR-0000</strong></li>
                    <li><span>Suggested next number</span><strong><?= e($suggestedNumber ?? '-') ?></strong></li>
                    <li><span>One head per household</span><strong>Enforced</strong></li>
                </ul>
            </div>
        </div>

        <div class="panel">
            <div class="panel-body d-grid gap-2">
                <button class="btn btn-primary" type="submit" data-loading="Saving"><?= e($submitLabel) ?></button>
                <a class="btn btn-outline-line" href="<?= e(url('pages/households/index.php')) ?>">Cancel</a>
            </div>
        </div>
    </div>
</div>
