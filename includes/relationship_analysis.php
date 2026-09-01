<?php

function analysis_issue(string $severity, string $type, string $title, string $detail, int $residentId = 0, int $relatedId = 0): array
{
    return [
        'severity'    => $severity,
        'type'        => $type,
        'title'       => $title,
        'detail'      => $detail,
        'resident_id' => $residentId,
        'related_id'  => $relatedId,
    ];
}

function analysis_run_full_check(PDO $pdo, FamilyTreeEngine $engine): array
{
    $issues = [];
    $people = $engine->allPeople();

    foreach ($people as $residentId => $person) {
        $residentId = (int) $residentId;
        $parentIds = $engine->parentIds($residentId);

        if (count($parentIds) > 2) {
            $issues[] = analysis_issue(
                'danger',
                'excess_parents',
                'More than two parents recorded',
                resident_full_name($person) . ' has ' . count($parentIds) . ' parent records. A resident may only have one father and one mother.',
                $residentId
            );
        }

        foreach ($parentIds as $parentId) {
            $parent = $engine->person($parentId);
            if ($parent === null) {
                continue;
            }

            $gap = analysis_year_gap($parent['birthdate'], $person['birthdate']);

            if ($gap !== null && $gap < 0) {
                $issues[] = analysis_issue(
                    'danger',
                    'age_inversion',
                    'Parent is younger than the child',
                    resident_full_name($parent) . ' (born ' . format_date($parent['birthdate']) . ') is recorded as the parent of '
                        . resident_full_name($person) . ' (born ' . format_date($person['birthdate']) . ').',
                    $parentId,
                    $residentId
                );
            } elseif ($gap !== null && $gap < MIN_PARENT_AGE_GAP) {
                $issues[] = analysis_issue(
                    'danger',
                    'age_gap_too_small',
                    'Impossible parent age gap',
                    resident_full_name($parent) . ' is only ' . $gap . ' year(s) older than '
                        . resident_full_name($person) . '. The minimum accepted gap is ' . MIN_PARENT_AGE_GAP . ' years.',
                    $parentId,
                    $residentId
                );
            } elseif ($gap !== null && $gap > MAX_PARENT_AGE_GAP) {
                $issues[] = analysis_issue(
                    'warning',
                    'age_gap_too_large',
                    'Unusually wide parent age gap',
                    resident_full_name($parent) . ' is ' . $gap . ' years older than ' . resident_full_name($person)
                        . '. Please confirm the birthdates.',
                    $parentId,
                    $residentId
                );
            }

            if (in_array($parentId, $engine->childIds($residentId), true)) {
                $issues[] = analysis_issue(
                    'danger',
                    'circular_relationship',
                    'Circular parent and child record',
                    resident_full_name($parent) . ' and ' . resident_full_name($person)
                        . ' are recorded as parent of each other.',
                    $parentId,
                    $residentId
                );
            }

            $parentAncestors = $engine->ancestorMap($parentId);
            if (isset($parentAncestors[$residentId]) && $parentAncestors[$residentId] > 0) {
                $issues[] = analysis_issue(
                    'danger',
                    'ancestor_loop',
                    'Ancestry loop detected',
                    resident_full_name($person) . ' appears as an ancestor of ' . resident_full_name($parent)
                        . ' while also being recorded as the child.',
                    $residentId,
                    $parentId
                );
            }
        }

        $spouseIds = $engine->spouseIds($residentId);

        if (count($spouseIds) > 1) {
            $issues[] = analysis_issue(
                'warning',
                'multiple_spouses',
                'Multiple spouse records',
                resident_full_name($person) . ' has ' . count($spouseIds) . ' spouse records. Verify separations or widowhood.',
                $residentId
            );
        }

        foreach ($spouseIds as $spouseId) {
            if ($spouseId < $residentId) {
                continue;
            }
            $spouse = $engine->person($spouseId);
            if ($spouse === null) {
                continue;
            }

            if ((int) $person['age'] < 18 || (int) $spouse['age'] < 18) {
                $issues[] = analysis_issue(
                    'danger',
                    'minor_marriage',
                    'Marriage record involving a minor',
                    resident_full_name($person) . ' and ' . resident_full_name($spouse)
                        . ' are recorded as spouses but one of them is below 18 years old.',
                    $residentId,
                    $spouseId
                );
            }

            $sharedParents = array_intersect($engine->parentIds($residentId), $engine->parentIds($spouseId));
            if (!empty($sharedParents)) {
                $issues[] = analysis_issue(
                    'danger',
                    'sibling_marriage',
                    'Spouses share the same parents',
                    resident_full_name($person) . ' and ' . resident_full_name($spouse)
                        . ' are recorded as siblings and as spouses at the same time.',
                    $residentId,
                    $spouseId
                );
            }

            $gap = abs((int) ($person['age'] ?? 0) - (int) ($spouse['age'] ?? 0));
            if ($gap > 40) {
                $issues[] = analysis_issue(
                    'warning',
                    'spouse_age_gap',
                    'Wide age gap between spouses',
                    resident_full_name($person) . ' and ' . resident_full_name($spouse) . ' have a ' . $gap . '-year age difference.',
                    $residentId,
                    $spouseId
                );
            }
        }

        if ($person['civil_status'] === 'Married' && empty($spouseIds)) {
            $issues[] = analysis_issue(
                'info',
                'missing_spouse_link',
                'Married resident without a spouse link',
                resident_full_name($person) . ' is recorded as married but no spouse relationship has been encoded yet.',
                $residentId
            );
        }

        if ($person['civil_status'] === 'Single' && !empty($spouseIds)) {
            $issues[] = analysis_issue(
                'warning',
                'civil_status_conflict',
                'Civil status conflicts with the spouse record',
                resident_full_name($person) . ' has a spouse relationship but the civil status is still Single.',
                $residentId
            );
        }
    }

    foreach (analysis_household_checks($pdo) as $issue) {
        $issues[] = $issue;
    }

    foreach (analysis_duplicate_checks($pdo) as $issue) {
        $issues[] = $issue;
    }

    foreach (analysis_unlinked_residents($pdo) as $issue) {
        $issues[] = $issue;
    }

    return $issues;
}

function analysis_year_gap(?string $earlier, ?string $later): ?int
{
    if (empty($earlier) || empty($later)) {
        return null;
    }
    try {
        $start = new DateTime($earlier);
        $end = new DateTime($later);
    } catch (Exception $exception) {
        return null;
    }

    $difference = $start->diff($end);
    $years = (int) $difference->y;
    return $difference->invert === 1 ? -$years - 1 : $years;
}

function analysis_household_checks(PDO $pdo): array
{
    $issues = [];

    $sql = "SELECT h.household_id, h.household_number, h.family_name,
                   SUM(CASE WHEN r.relation_to_head = 'Head' THEN 1 ELSE 0 END) AS head_count,
                   COUNT(r.resident_id) AS member_count
            FROM households h
            LEFT JOIN residents r ON r.household_id = h.household_id
            GROUP BY h.household_id, h.household_number, h.family_name";

    foreach ($pdo->query($sql)->fetchAll() as $row) {
        $headCount = (int) $row['head_count'];
        $memberCount = (int) $row['member_count'];

        if ($memberCount > 0 && $headCount === 0) {
            $issues[] = analysis_issue(
                'warning',
                'household_without_head',
                'Household without a declared head',
                'Household ' . $row['household_number'] . ' (' . $row['family_name'] . ') has ' . $memberCount . ' member(s) but no resident is tagged as Head.'
            );
        }

        if ($headCount > 1) {
            $issues[] = analysis_issue(
                'danger',
                'multiple_heads',
                'Household with multiple heads',
                'Household ' . $row['household_number'] . ' (' . $row['family_name'] . ') has ' . $headCount . ' residents tagged as Head.'
            );
        }

        if ($memberCount === 0) {
            $issues[] = analysis_issue(
                'info',
                'empty_household',
                'Household without members',
                'Household ' . $row['household_number'] . ' (' . $row['family_name'] . ') has no encoded members yet.'
            );
        }
    }

    return $issues;
}

function analysis_duplicate_checks(PDO $pdo): array
{
    $issues = [];

    $sql = "SELECT first_name, last_name, COUNT(*) AS total, GROUP_CONCAT(resident_id) AS ids
            FROM residents
            GROUP BY first_name, last_name
            HAVING total > 1";

    foreach ($pdo->query($sql)->fetchAll() as $row) {
        $issues[] = analysis_issue(
            'warning',
            'possible_duplicate',
            'Possible duplicate resident records',
            $row['total'] . ' residents share the name ' . $row['first_name'] . ' ' . $row['last_name']
                . ' (record IDs: ' . $row['ids'] . '). Verify their birthdates and households.'
        );
    }

    return $issues;
}

function analysis_unlinked_residents(PDO $pdo): array
{
    $issues = [];

    foreach (relationship_residents_without_links($pdo) as $resident) {
        $issues[] = analysis_issue(
            'info',
            'no_relationship',
            'Resident without family links',
            resident_full_name($resident) . ' has no encoded parent, spouse, or sibling relationship yet.',
            (int) $resident['resident_id']
        );
    }

    return $issues;
}

function analysis_summarize(array $issues): array
{
    $summary = ['danger' => 0, 'warning' => 0, 'info' => 0, 'total' => count($issues)];
    foreach ($issues as $issue) {
        if (isset($summary[$issue['severity']])) {
            $summary[$issue['severity']]++;
        }
    }
    return $summary;
}

function analysis_validate_new_relationship(FamilyTreeEngine $engine, int $personId, int $relativeId, string $type): array
{
    $errors = [];
    $warnings = [];

    if ($personId === $relativeId) {
        $errors[] = 'A resident cannot be linked to himself or herself.';
        return ['errors' => $errors, 'warnings' => $warnings];
    }

    $person = $engine->person($personId);
    $relative = $engine->person($relativeId);

    if ($person === null || $relative === null) {
        $errors[] = 'One of the selected residents could not be found.';
        return ['errors' => $errors, 'warnings' => $warnings];
    }

    if ($type === 'Parent') {
        if (in_array($relativeId, $engine->parentIds($personId), true)) {
            $errors[] = resident_full_name($relative) . ' is already recorded as a parent of ' . resident_full_name($person) . '.';
        }

        $existingParents = $engine->parentIds($relativeId);
        if (count($existingParents) >= 2) {
            $errors[] = resident_full_name($relative) . ' already has two recorded parents.';
        }

        foreach ($existingParents as $existingParentId) {
            $existingParent = $engine->person($existingParentId);
            if ($existingParent && $existingParent['sex'] === $person['sex']) {
                $warnings[] = resident_full_name($relative) . ' already has a recorded '
                    . ($person['sex'] === 'Male' ? 'father' : 'mother') . '.';
            }
        }

        $descendants = $engine->descendantIds($relativeId);
        if (in_array($personId, $descendants, true)) {
            $errors[] = 'This link would create a circular family line because ' . resident_full_name($person)
                . ' is already a descendant of ' . resident_full_name($relative) . '.';
        }

        $gap = analysis_year_gap($person['birthdate'], $relative['birthdate']);
        if ($gap !== null && $gap < 0) {
            $errors[] = 'The parent must be older than the child.';
        } elseif ($gap !== null && $gap < MIN_PARENT_AGE_GAP) {
            $errors[] = 'The age gap of ' . $gap . ' year(s) is below the minimum of ' . MIN_PARENT_AGE_GAP . ' years.';
        } elseif ($gap !== null && $gap > MAX_PARENT_AGE_GAP) {
            $warnings[] = 'The age gap of ' . $gap . ' years is unusually wide. Please verify the birthdates.';
        }
    }

    if ($type === 'Step-Parent') {
        if (in_array($relativeId, $engine->stepParentIds($personId), true)) {
            $errors[] = resident_full_name($relative) . ' is already recorded as a step-parent of ' . resident_full_name($person) . '.';
        }

        if (in_array($relativeId, $engine->parentIds($personId), true) || in_array($personId, $engine->parentIds($relativeId), true)) {
            $errors[] = 'These residents are already recorded as blood parent and child, so a step link cannot be added.';
        }

        $gap = analysis_year_gap($person['birthdate'], $relative['birthdate']);
        if ($gap !== null && $gap < 0) {
            $errors[] = 'The step-parent must be older than the child.';
        } elseif ($gap !== null && $gap < 5) {
            $warnings[] = 'The age gap of ' . $gap . ' year(s) is unusually small for a step-parent. Please verify the birthdates.';
        }
    }

    if ($type === 'Spouse') {
        if (in_array($relativeId, $engine->spouseIds($personId), true)) {
            $errors[] = 'These residents are already recorded as spouses.';
        }
        if (in_array($relativeId, $engine->parentIds($personId), true) || in_array($relativeId, $engine->childIds($personId), true)) {
            $errors[] = 'A parent and a child cannot be recorded as spouses.';
        }
        $sharedParents = array_intersect($engine->parentIds($personId), $engine->parentIds($relativeId));
        if (!empty($sharedParents)) {
            $errors[] = 'These residents share the same parents and cannot be recorded as spouses.';
        }
        if ((int) $person['age'] < 18 || (int) $relative['age'] < 18) {
            $errors[] = 'A resident below 18 years old cannot be recorded as a spouse.';
        }
        $personSpouses = count($engine->spouseIds($personId));
        $relativeSpouses = count($engine->spouseIds($relativeId));
        if ($personSpouses > 0) {
            $warnings[] = resident_full_name($person) . ' already has ' . $personSpouses
                . ' recorded spouse(s). This link will be saved as an additional marriage.';
        }
        if ($relativeSpouses > 0) {
            $warnings[] = resident_full_name($relative) . ' already has ' . $relativeSpouses
                . ' recorded spouse(s). This link will be saved as an additional marriage.';
        }
        $ageGap = abs((int) $person['age'] - (int) $relative['age']);
        if ($ageGap > 40) {
            $warnings[] = 'The spouses have a ' . $ageGap . '-year age difference.';
        }
    }

    if ($type === 'Sibling') {
        if (in_array($relativeId, $engine->siblingIds($personId), true)) {
            $errors[] = 'These residents are already recorded as siblings.';
        }
        if (in_array($relativeId, $engine->parentIds($personId), true) || in_array($relativeId, $engine->childIds($personId), true)) {
            $errors[] = 'A parent and a child cannot be recorded as siblings.';
        }
        $sharedParents = array_intersect($engine->parentIds($personId), $engine->parentIds($relativeId));
        if (empty($sharedParents) && !empty($engine->parentIds($personId)) && !empty($engine->parentIds($relativeId))) {
            $warnings[] = 'These residents do not share any recorded parent. Consider encoding the parents instead.';
        }
        $ageGap = abs((int) $person['age'] - (int) $relative['age']);
        if ($ageGap > 30) {
            $warnings[] = 'The siblings have a ' . $ageGap . '-year age difference.';
        }
    }

    return ['errors' => $errors, 'warnings' => $warnings];
}

function analysis_suggest_siblings(FamilyTreeEngine $engine, int $residentId): array
{
    $suggestions = [];
    $ownParents = $engine->parentIds($residentId);

    if (empty($ownParents)) {
        return $suggestions;
    }

    foreach ($engine->siblingIds($residentId) as $siblingId) {
        $shared = array_intersect($ownParents, $engine->parentIds($siblingId));
        $sibling = $engine->person($siblingId);
        if ($sibling === null) {
            continue;
        }
        $suggestions[] = [
            'resident_id'    => $siblingId,
            'name'           => resident_full_name($sibling),
            'sex'            => $sibling['sex'],
            'photo'          => $sibling['photo'] ?? null,
            'age'            => (int) $sibling['age'],
            'shared_parents' => count($shared),
            'type'           => count($shared) >= 2 ? 'Full Sibling' : 'Half Sibling',
        ];
    }

    usort($suggestions, fn($first, $second) => $second['shared_parents'] <=> $first['shared_parents']);

    return $suggestions;
}
