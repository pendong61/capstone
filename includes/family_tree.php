<?php

class FamilyTreeEngine
{
    private array $nodes;
    private array $parentsOf = [];
    private array $childrenOf = [];
    private array $spousesOf = [];
    private array $recordedSiblings = [];

    public function __construct(array $nodes, array $edges)
    {
        $this->nodes = $nodes;

        foreach ($edges as $edge) {
            $person = (int) $edge['person_id'];
            $relative = (int) $edge['relative_id'];

            if (!isset($this->nodes[$person]) || !isset($this->nodes[$relative])) {
                continue;
            }

            switch ($edge['relationship_type']) {
                case 'Parent':
                    $this->parentsOf[$relative][] = $person;
                    $this->childrenOf[$person][] = $relative;
                    break;
                case 'Spouse':
                    $this->spousesOf[$person][] = $relative;
                    $this->spousesOf[$relative][] = $person;
                    break;
                case 'Sibling':
                    $this->recordedSiblings[$person][] = $relative;
                    $this->recordedSiblings[$relative][] = $person;
                    break;
            }
        }

        foreach ($this->parentsOf as $key => $value) {
            $this->parentsOf[$key] = array_values(array_unique($value));
        }
        foreach ($this->childrenOf as $key => $value) {
            $this->childrenOf[$key] = array_values(array_unique($value));
        }
        foreach ($this->spousesOf as $key => $value) {
            $this->spousesOf[$key] = array_values(array_unique($value));
        }
        foreach ($this->recordedSiblings as $key => $value) {
            $this->recordedSiblings[$key] = array_values(array_unique($value));
        }
    }

    public function exists(int $residentId): bool
    {
        return isset($this->nodes[$residentId]);
    }

    public function person(int $residentId): ?array
    {
        return $this->nodes[$residentId] ?? null;
    }

    public function allPeople(): array
    {
        return $this->nodes;
    }

    public function parentIds(int $residentId): array
    {
        return $this->parentsOf[$residentId] ?? [];
    }

    public function childIds(int $residentId): array
    {
        return $this->childrenOf[$residentId] ?? [];
    }

    public function spouseIds(int $residentId): array
    {
        return $this->spousesOf[$residentId] ?? [];
    }

    public function siblingIds(int $residentId): array
    {
        $siblings = $this->recordedSiblings[$residentId] ?? [];

        foreach ($this->parentIds($residentId) as $parentId) {
            foreach ($this->childIds($parentId) as $childId) {
                if ($childId !== $residentId) {
                    $siblings[] = $childId;
                }
            }
        }

        return array_values(array_unique($siblings));
    }

    public function fullSiblingIds(int $residentId): array
    {
        $ownParents = $this->parentIds($residentId);
        if (count($ownParents) < 2) {
            return [];
        }
        sort($ownParents);

        $full = [];
        foreach ($this->siblingIds($residentId) as $siblingId) {
            $siblingParents = $this->parentIds($siblingId);
            sort($siblingParents);
            if ($siblingParents === $ownParents) {
                $full[] = $siblingId;
            }
        }
        return $full;
    }

    public function ancestorMap(int $residentId, int $maxDepth = 12): array
    {
        $distances = [$residentId => 0];
        $queue = [[$residentId, 0]];

        while ($queue) {
            [$current, $depth] = array_shift($queue);
            if ($depth >= $maxDepth) {
                continue;
            }
            foreach ($this->parentIds($current) as $parentId) {
                if (!isset($distances[$parentId])) {
                    $distances[$parentId] = $depth + 1;
                    $queue[] = [$parentId, $depth + 1];
                }
            }
        }

        return $distances;
    }

    public function descendantIds(int $residentId, int $maxDepth = 12): array
    {
        $found = [];
        $queue = [[$residentId, 0]];
        $seen = [$residentId => true];

        while ($queue) {
            [$current, $depth] = array_shift($queue);
            if ($depth >= $maxDepth) {
                continue;
            }
            foreach ($this->childIds($current) as $childId) {
                if (!isset($seen[$childId])) {
                    $seen[$childId] = true;
                    $found[] = $childId;
                    $queue[] = [$childId, $depth + 1];
                }
            }
        }

        return $found;
    }

    public function rootAncestors(int $residentId): array
    {
        $ancestors = $this->ancestorMap($residentId);
        $roots = [];

        foreach (array_keys($ancestors) as $ancestorId) {
            if (empty($this->parentIds($ancestorId))) {
                $roots[$ancestorId] = $ancestors[$ancestorId];
            }
        }

        if (empty($roots)) {
            return [$residentId];
        }

        arsort($roots);
        return array_keys($roots);
    }

    public function primaryRoot(int $residentId): int
    {
        $roots = $this->rootAncestors($residentId);
        return (int) ($roots[0] ?? $residentId);
    }

    public function buildDescendantTree(int $residentId, int $maxDepth = 6, int $depth = 0, array $visited = []): ?array
    {
        if (!$this->exists($residentId) || isset($visited[$residentId])) {
            return null;
        }
        $visited[$residentId] = true;

        $person = $this->nodes[$residentId];
        $node = $this->formatNode($person, $depth);

        $node['spouses'] = [];
        foreach ($this->spouseIds($residentId) as $spouseId) {
            if (isset($this->nodes[$spouseId])) {
                $node['spouses'][] = $this->formatNode($this->nodes[$spouseId], $depth);
            }
        }

        $node['children'] = [];
        if ($depth < $maxDepth) {
            $childIds = $this->childIds($residentId);
            foreach ($this->spouseIds($residentId) as $spouseId) {
                foreach ($this->childIds($spouseId) as $spouseChildId) {
                    $childIds[] = $spouseChildId;
                }
            }
            $childIds = array_values(array_unique($childIds));
            usort($childIds, fn($first, $second) => strcmp(
                $this->nodes[$first]['birthdate'] ?? '',
                $this->nodes[$second]['birthdate'] ?? ''
            ));

            foreach ($childIds as $childId) {
                $childNode = $this->buildDescendantTree($childId, $maxDepth, $depth + 1, $visited);
                if ($childNode !== null) {
                    $node['children'][] = $childNode;
                }
            }
        }

        return $node;
    }

    public function buildAncestorTree(int $residentId, int $maxDepth = 4, int $depth = 0, array $visited = []): ?array
    {
        if (!$this->exists($residentId) || isset($visited[$residentId])) {
            return null;
        }
        $visited[$residentId] = true;

        $node = $this->formatNode($this->nodes[$residentId], $depth);
        $node['parents'] = [];

        if ($depth < $maxDepth) {
            foreach ($this->parentIds($residentId) as $parentId) {
                $parentNode = $this->buildAncestorTree($parentId, $maxDepth, $depth + 1, $visited);
                if ($parentNode !== null) {
                    $node['parents'][] = $parentNode;
                }
            }
        }

        return $node;
    }

    public function connectedFamily(int $residentId): array
    {
        $seen = [$residentId => true];
        $queue = [$residentId];

        while ($queue) {
            $current = array_shift($queue);
            $neighbours = array_merge(
                $this->parentIds($current),
                $this->childIds($current),
                $this->spouseIds($current),
                $this->siblingIds($current)
            );
            foreach ($neighbours as $neighbour) {
                if (!isset($seen[$neighbour])) {
                    $seen[$neighbour] = true;
                    $queue[] = $neighbour;
                }
            }
        }

        return array_keys($seen);
    }

    public function treeSummary(int $rootId): array
    {
        $members = $this->connectedFamily($rootId);
        $generations = 0;
        $tree = $this->buildDescendantTree($this->primaryRoot($rootId), 10);
        if ($tree !== null) {
            $generations = $this->measureDepth($tree);
        }

        $male = 0;
        $female = 0;
        $living = 0;
        foreach ($members as $memberId) {
            $person = $this->nodes[$memberId];
            if ($person['sex'] === 'Male') {
                $male++;
            } else {
                $female++;
            }
            if ($person['status'] === 'Active') {
                $living++;
            }
        }

        return [
            'members'     => count($members),
            'generations' => $generations,
            'male'        => $male,
            'female'      => $female,
            'living'      => $living,
            'member_ids'  => $members,
        ];
    }

    private function measureDepth(array $node): int
    {
        if (empty($node['children'])) {
            return 1;
        }
        $deepest = 0;
        foreach ($node['children'] as $child) {
            $deepest = max($deepest, $this->measureDepth($child));
        }
        return $deepest + 1;
    }

    private function formatNode(array $person, int $depth): array
    {
        return [
            'id'          => (int) $person['resident_id'],
            'name'        => resident_full_name($person),
            'short_name'  => trim(($person['first_name'] ?? '') . ' ' . ($person['last_name'] ?? '')),
            'initials'    => name_initials($person),
            'sex'         => $person['sex'],
            'birthdate'   => $person['birthdate'],
            'age'         => (int) ($person['age'] ?? calculate_age($person['birthdate'])),
            'status'      => $person['status'],
            'civil_status' => $person['civil_status'] ?? '',
            'occupation'  => $person['occupation'] ?? '',
            'household'   => $person['household_number'] ?? '',
            'purok'       => $person['purok_name'] ?? '',
            'generation'  => $depth,
            'spouses'     => [],
            'children'    => [],
        ];
    }

    public function describeRelationship(int $fromId, int $toId): array
    {
        if ($fromId === $toId) {
            return $this->result('Same person', 'self', 0, 'Both selections refer to the same resident record.');
        }

        if (!$this->exists($fromId) || !$this->exists($toId)) {
            return $this->result('Unknown', 'none', -1, 'One of the residents no longer exists in the registry.');
        }

        if (in_array($toId, $this->spouseIds($fromId), true)) {
            $label = $this->nodes[$fromId]['sex'] === 'Male' ? 'Husband' : 'Wife';
            return $this->result($label, 'affinal', 1, 'A direct marital record links the two residents.');
        }

        $blood = $this->bloodRelationship($fromId, $toId);
        if ($blood !== null) {
            return $blood;
        }

        foreach ($this->spouseIds($fromId) as $spouseId) {
            $spouseRelation = $this->bloodRelationship($spouseId, $toId);
            if ($spouseRelation !== null) {
                $label = $this->inLawLabel($spouseRelation['label'], $this->nodes[$fromId]['sex']);
                return $this->result(
                    $label,
                    'affinal',
                    $spouseRelation['degree'] + 1,
                    'Related by marriage through ' . resident_full_name($this->nodes[$spouseId]) . '.'
                );
            }
        }

        foreach ($this->spouseIds($toId) as $spouseId) {
            $spouseRelation = $this->bloodRelationship($fromId, $spouseId);
            if ($spouseRelation !== null) {
                return $this->result(
                    $spouseRelation['label'] . '-in-law',
                    'affinal',
                    $spouseRelation['degree'] + 1,
                    'Related by marriage through ' . resident_full_name($this->nodes[$spouseId]) . '.'
                );
            }
        }

        $path = $this->shortestPath($fromId, $toId);
        if ($path !== null) {
            $steps = count($path) - 1;
            return $this->result(
                'Extended relative',
                'extended',
                $steps,
                'Connected through ' . $steps . ' recorded relationship links.'
            );
        }

        return $this->result('No traceable relationship', 'none', -1, 'No recorded path connects these two residents.');
    }

    private function bloodRelationship(int $fromId, int $toId): ?array
    {
        $fromAncestors = $this->ancestorMap($fromId);
        $toAncestors = $this->ancestorMap($toId);

        $common = array_intersect_key($fromAncestors, $toAncestors);
        if (empty($common)) {
            return null;
        }

        $bestDistanceFrom = null;
        $bestDistanceTo = null;
        $bestTotal = PHP_INT_MAX;

        foreach (array_keys($common) as $ancestorId) {
            $distanceFrom = $fromAncestors[$ancestorId];
            $distanceTo = $toAncestors[$ancestorId];
            $total = $distanceFrom + $distanceTo;
            if ($total < $bestTotal) {
                $bestTotal = $total;
                $bestDistanceFrom = $distanceFrom;
                $bestDistanceTo = $distanceTo;
            }
        }

        $sex = $this->nodes[$fromId]['sex'];
        $label = $this->kinshipLabel($bestDistanceFrom, $bestDistanceTo, $sex);

        return $this->result($label, 'consanguine', $bestTotal, 'Blood relationship traced through a common ancestor.');
    }

    private function kinshipLabel(int $up, int $down, string $sex): string
    {
        $male = $sex === 'Male';

        if ($up === 0) {
            return match ($down) {
                1 => $male ? 'Father' : 'Mother',
                2 => $male ? 'Grandfather' : 'Grandmother',
                3 => $male ? 'Great-Grandfather' : 'Great-Grandmother',
                default => str_repeat('Great-', max(0, $down - 2)) . ($male ? 'Grandfather' : 'Grandmother'),
            };
        }

        if ($down === 0) {
            return match ($up) {
                1 => $male ? 'Son' : 'Daughter',
                2 => $male ? 'Grandson' : 'Granddaughter',
                3 => $male ? 'Great-Grandson' : 'Great-Granddaughter',
                default => str_repeat('Great-', max(0, $up - 2)) . ($male ? 'Grandson' : 'Granddaughter'),
            };
        }

        if ($up === 1 && $down === 1) {
            return $male ? 'Brother' : 'Sister';
        }

        if ($up === 1) {
            $prefix = $down > 2 ? str_repeat('Grand-', $down - 2) : '';
            return $prefix . ($male ? 'Uncle' : 'Aunt');
        }

        if ($down === 1) {
            $prefix = $up > 2 ? str_repeat('Grand-', $up - 2) : '';
            return $prefix . ($male ? 'Nephew' : 'Niece');
        }

        $cousinDegree = min($up, $down) - 1;
        $removed = abs($up - $down);

        $ordinal = match ($cousinDegree) {
            1 => 'First',
            2 => 'Second',
            3 => 'Third',
            4 => 'Fourth',
            default => $cousinDegree . 'th',
        };

        $label = $ordinal . ' Cousin';
        if ($removed > 0) {
            $label .= $removed === 1 ? ' Once Removed' : ' ' . $removed . ' Times Removed';
        }

        return $label;
    }

    private function inLawLabel(string $baseLabel, string $sex): string
    {
        $male = $sex === 'Male';

        return match ($baseLabel) {
            'Father', 'Mother' => $male ? 'Step-Father' : 'Step-Mother',
            'Brother', 'Sister' => $male ? 'Brother-in-law' : 'Sister-in-law',
            'Son', 'Daughter' => $male ? 'Step-Father' : 'Step-Mother',
            default => $baseLabel . ' by marriage',
        };
    }

    public function shortestPath(int $fromId, int $toId): ?array
    {
        if (!$this->exists($fromId) || !$this->exists($toId)) {
            return null;
        }

        $previous = [$fromId => null];
        $queue = [$fromId];

        while ($queue) {
            $current = array_shift($queue);
            if ($current === $toId) {
                break;
            }
            $neighbours = array_merge(
                $this->parentIds($current),
                $this->childIds($current),
                $this->spouseIds($current),
                $this->siblingIds($current)
            );
            foreach (array_unique($neighbours) as $neighbour) {
                if (!array_key_exists($neighbour, $previous)) {
                    $previous[$neighbour] = $current;
                    $queue[] = $neighbour;
                }
            }
        }

        if (!array_key_exists($toId, $previous)) {
            return null;
        }

        $path = [];
        $cursor = $toId;
        while ($cursor !== null) {
            array_unshift($path, $cursor);
            $cursor = $previous[$cursor];
        }

        return $path;
    }

    public function describePathSteps(array $path): array
    {
        $steps = [];
        $count = count($path);

        for ($index = 0; $index < $count - 1; $index++) {
            $current = $path[$index];
            $next = $path[$index + 1];
            $connection = 'Related to';

            if (in_array($next, $this->parentIds($current), true)) {
                $connection = 'Child of';
            } elseif (in_array($next, $this->childIds($current), true)) {
                $connection = 'Parent of';
            } elseif (in_array($next, $this->spouseIds($current), true)) {
                $connection = 'Married to';
            } elseif (in_array($next, $this->siblingIds($current), true)) {
                $connection = 'Sibling of';
            }

            $steps[] = [
                'from'       => resident_full_name($this->nodes[$current]),
                'from_id'    => $current,
                'to'         => resident_full_name($this->nodes[$next]),
                'to_id'      => $next,
                'connection' => $connection,
            ];
        }

        return $steps;
    }

    private function result(string $label, string $category, int $degree, string $explanation): array
    {
        return [
            'label'       => $label,
            'category'    => $category,
            'degree'      => $degree,
            'explanation' => $explanation,
        ];
    }

    public function statistics(): array
    {
        $withParents = 0;
        $withSpouse = 0;
        $isolated = 0;
        $largestFamily = 0;
        $visited = [];
        $families = 0;

        foreach (array_keys($this->nodes) as $residentId) {
            if (!empty($this->parentIds($residentId))) {
                $withParents++;
            }
            if (!empty($this->spouseIds($residentId))) {
                $withSpouse++;
            }
            $links = count($this->parentIds($residentId)) + count($this->childIds($residentId))
                + count($this->spouseIds($residentId)) + count($this->recordedSiblings[$residentId] ?? []);
            if ($links === 0) {
                $isolated++;
            }

            if (!isset($visited[$residentId])) {
                $family = $this->connectedFamily($residentId);
                foreach ($family as $memberId) {
                    $visited[$memberId] = true;
                }
                if (count($family) > 1) {
                    $families++;
                }
                $largestFamily = max($largestFamily, count($family));
            }
        }

        return [
            'total_people'    => count($this->nodes),
            'with_parents'    => $withParents,
            'with_spouse'     => $withSpouse,
            'isolated'        => $isolated,
            'family_clusters' => $families,
            'largest_family'  => $largestFamily,
        ];
    }
}
