<?php
/**
 * "Recommended for you" scoring for circles and events (Harjinder, Week 6, AI/ML lead).
 * First version: content-based. Each item and each student has interest tags (e.g. chess, coding, food).
 * Score = how many tags match (Jaccard similarity) + same campus + how popular the item is.
 * New students with no tags yet (cold start) see what is popular on their own campus.
 * The weights are a starting point; the pilot test checks whether students join what is recommended
 * (evaluation: click and join rate), and a trained model can replace this later without changing the pages.
 *
 * Works on plain arrays, so it can be tested before Prakash's tables exist:
 *   $items = [['id' => 1, 'title' => 'Chess club', 'tags' => ['chess', 'games'], 'campus' => 'George Street', 'members' => 12], ...];
 *   $top   = recommend(['tags' => ['chess'], 'campus' => 'George Street', 'joined' => []], $items, 3);
 */

const REC_WEIGHT_TAGS    = 0.6;
const REC_WEIGHT_CAMPUS  = 0.25;
const REC_WEIGHT_POPULAR = 0.15;

function jaccard(array $a, array $b): float
{
    $a = array_unique(array_map('strtolower', $a));
    $b = array_unique(array_map('strtolower', $b));
    $union = count(array_unique(array_merge($a, $b)));
    return $union === 0 ? 0.0 : count(array_intersect($a, $b)) / $union;
}

/**
 * @param array $student ['tags' => string[], 'campus' => ?string, 'joined' => int[] item ids already joined]
 * @param array $items   each ['id', 'title', 'tags', 'campus', 'members']
 * @return array the best $limit items, each with 'score' and 'why' (shown to the student, so it is explainable)
 */
function recommend(array $student, array $items, int $limit = 5): array
{
    $maxMembers = max(1, ...array_map(fn ($i) => (int) ($i['members'] ?? 0), $items ?: [['members' => 1]]));
    $coldStart  = empty($student['tags']);
    $scored     = [];

    foreach ($items as $item) {
        if (in_array($item['id'], $student['joined'] ?? [], true)) {
            continue;                                   // never recommend what they already joined
        }
        $tagScore = $coldStart ? 0.0 : jaccard($student['tags'], $item['tags'] ?? []);
        $campus   = ($student['campus'] ?? null) !== null && ($item['campus'] ?? null) === $student['campus'] ? 1.0 : 0.0;
        $popular  = (int) ($item['members'] ?? 0) / $maxMembers;

        $score = $coldStart
            ? 0.6 * $campus + 0.4 * $popular            // cold start: popular on my campus
            : REC_WEIGHT_TAGS * $tagScore + REC_WEIGHT_CAMPUS * $campus + REC_WEIGHT_POPULAR * $popular;

        $shared = $coldStart ? [] : array_values(array_intersect(array_map('strtolower', $item['tags'] ?? []),
                                                                  array_map('strtolower', $student['tags'])));
        $why = $shared ? 'You like ' . implode(', ', $shared)
             : ($campus ? 'Popular at ' . $item['campus'] : 'Popular at SCI');

        if ($coldStart || $tagScore > 0 || $campus > 0) {
            $scored[] = $item + ['score' => round($score, 3), 'why' => $why];
        }
    }
    usort($scored, fn ($x, $y) => $y['score'] <=> $x['score'] ?: strcmp($x['title'], $y['title']));
    return array_slice($scored, 0, $limit);
}
