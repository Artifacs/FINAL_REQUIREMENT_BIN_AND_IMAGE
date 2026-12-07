<?php

const SEARCH_LIMIT = 160;

function search_term(mixed $value): string
{
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        return '';
    }
    return trim(mb_substr(trim($value), 0, SEARCH_LIMIT, 'UTF-8'));
}

/** Column names come from the list page. All user-supplied values are bound. */
function search_condition(string $term, string $idColumn, array $textColumns): array
{
    if ($term === '') {
        return ['1 = 1', []];
    }

    if (preg_match('/^#([0-9]+)$/D', $term, $match)) {
        return ["$idColumn = ?", [$match[1]]];
    }

    $pattern = '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    $conditions = [];
    $parameters = [];
    foreach ($textColumns as $column) {
        $conditions[] = "$column LIKE ? ESCAPE '!'";
        $parameters[] = $pattern;
    }
    if (ctype_digit($term) && (int) $term <= 4294967295) {
        $conditions[] = "$idColumn = ?";
        $parameters[] = (int) $term;
    }
    return ['(' . implode(' OR ', $conditions) . ')', $parameters];
}

function search_url(string $page, string $term, array $parameters = []): string
{
    if ($term !== '') {
        $parameters['q'] = $term;
    }
    return $parameters ? $page . '?' . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986) : $page;
}
