<?php
/**
 * Explainable RPAG discipline recommender.
 *
 * The ranking compares a Student Artist's recorded disciplines by proficiency.
 * Membership standing is assessed separately because a flat membership bonus
 * applied to every discipline inflates all scores without changing their order.
 */

const ARTEMIS_PROFICIENCY_WEIGHTS = [
    'Beginner' => 1,
    'Intermediate' => 2,
    'Advanced' => 3,
    'Expert' => 4,
];

/**
 * @param array<int, array{category_name: string, proficiency_level: string}> $talents
 */
function recommend_rpag_placement(array $talents, ?array $profile): array
{
    if (empty($talents)) {
        return [];
    }

    $ranked = array_map(function (array $talent): array {
        $weight = ARTEMIS_PROFICIENCY_WEIGHTS[$talent['proficiency_level']] ?? 1;

        return [
            'category' => $talent['category_name'],
            'proficiency' => $talent['proficiency_level'],
            'score' => $weight,
            'scoreComponents' => [
                'proficiency' => $weight,
            ],
            'rationale' => sprintf(
                '%s proficiency weight %.1f; member strength is assessed separately.',
                $talent['proficiency_level'],
                $weight
            ),
        ];
    }, $talents);

    usort($ranked, fn (array $a, array $b): int => ($b['score'] <=> $a['score']) ?: strcasecmp($a['category'], $b['category']));

    foreach ($ranked as $index => &$recommendation) {
        $recommendation['rank'] = $index + 1;
        $recommendation['role'] = $index === 0 ? 'Primary recommended placement' : 'Secondary / cross-training fit';
    }
    unset($recommendation);

    $confidence = talent_ranking_confidence($ranked);
    foreach ($ranked as &$recommendation) {
        $recommendation['rulesetVersion'] = ARTEMIS_DECISION_SUPPORT_VERSION;
        $recommendation['rankingConfidence'] = $confidence['label'];
        $recommendation['scoreMargin'] = $confidence['margin'];
        $recommendation['requiresHumanReview'] = $confidence['requiresHumanReview'];
    }
    unset($recommendation);

    return $ranked;
}
