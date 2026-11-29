<?php
declare(strict_types=1);

/**
 * Scenario 7: ORDER BY Clause Injection (order_by.php)
 * Vulnerability: String interpolation in ORDER BY clause where prepared parameter placeholders are not supported by SQL.
 * Remediation: Strict server-side allowlisting of columns and sort directions with safe fallbacks.
 */

return function (PDO $pdo, string $mode, array $params): array {
    $sort = (string)($params['sort'] ?? 'name');
    $dir  = (string)($params['dir'] ?? 'ASC');

    if ($mode === 'vulnerable') {
        // VULNERABLE: Direct concatenation of sort column and direction into ORDER BY clause
        $renderedQuery = "SELECT id, name, price FROM products ORDER BY {$sort} {$dir}";

        try {
            $stmt = $pdo->query($renderedQuery);
            $rows = $stmt->fetchAll();

            return [
                'status'            => 'success',
                'success'           => true,
                'message'           => sprintf('Products sorted by [%s %s]. Retrieved %d record(s).', $sort, $dir, count($rows)),
                'rendered_query'    => $renderedQuery,
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => $rows,
                'row_count'         => count($rows),
                'technical_notes'   => [
                    'vulnerability' => 'Because SQL prepared statement placeholders (?) cannot be placed in SQL identifier positions (such as table names, column names, or ASC/DESC keywords), developers frequently resort to string concatenation in ORDER BY clauses. This allows an attacker to inject conditional expressions (CASE WHEN ... THEN ...), subqueries, or timing delays (SLEEP).',
                    'root_cause'    => 'Direct interpolation of unvalidated user input into the ORDER BY clause.',
                    'remediation'   => 'Implement an explicit server-side allowlist for allowed column identifiers and sort directions.',
                ],
            ];
        } catch (PDOException $e) {
            return [
                'status'            => 'error',
                'success'           => false,
                'message'           => 'SQL Sort Error: ' . $e->getMessage(),
                'rendered_query'    => $renderedQuery,
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => [],
                'row_count'         => 0,
                'raw_error'         => $e->getMessage(),
                'technical_notes'   => [
                    'vulnerability' => 'Injected ORDER BY expression resulted in a syntax or column resolution error.',
                    'root_cause'    => 'Malformed SQL in sorting clause.',
                    'remediation'   => 'Use allowlist validation.',
                ],
            ];
        }
    }

    // PATCHED: Strict server-side allowlist validation
    $allowedColumns   = ['id', 'name', 'price'];
    $allowedDirection = ['ASC', 'DESC'];

    $cleanSort = strtolower(trim($sort));
    $cleanDir  = strtoupper(trim($dir));

    $isColumnAllowed = in_array($cleanSort, $allowedColumns, true);
    $isDirAllowed    = in_array($cleanDir, $allowedDirection, true);

    $safeColumn    = $isColumnAllowed ? $cleanSort : 'id';
    $safeDirection = $isDirAllowed ? $cleanDir : 'ASC';

    $preparedTemplate = "SELECT id, name, price FROM products ORDER BY {$safeColumn} {$safeDirection}";

    try {
        $stmt = $pdo->query($preparedTemplate);
        $rows = $stmt->fetchAll();

        $fallbackWarning = (!$isColumnAllowed || !$isDirAllowed)
            ? ' (Non-allowlisted input detected: Defaulted safely to id ASC)'
            : '';

        return [
            'status'            => 'success',
            'success'           => true,
            'message'           => sprintf('Secure sort executed: [%s %s]%s. Retrieved %d record(s).', $safeColumn, $safeDirection, $fallbackWarning, count($rows)),
            'rendered_query'    => $preparedTemplate . ' [STRICT ALLOWLIST ENFORCED]',
            'prepared_template' => $preparedTemplate,
            'bound_params'      => [
                'input_sort'      => $sort,
                'resolved_column' => $safeColumn,
                'input_dir'       => $dir,
                'resolved_dir'    => $safeDirection,
            ],
            'rows'              => $rows,
            'row_count'         => count($rows),
            'technical_notes'   => [
                'vulnerability' => 'None (Secured). The column name and direction are checked against strict allowlists (allowedColumns = [\'id\', \'name\', \'price\'], allowedDirection = [\'ASC\', \'DESC\']). Unrecognized values are safely mapped to default values without raising errors.',
                'root_cause'    => 'Identifier-level allowlisting prevents any arbitrary SQL functions or subqueries from reaching the database query string.',
                'remediation'   => 'For SQL clauses where prepared parameters are syntactically unsupported (ORDER BY, GROUP BY, column names), always use strict allowlists.',
            ],
        ];
    } catch (PDOException $e) {
        error_log('ORDER BY scenario error: ' . $e->getMessage());
        return [
            'status'            => 'error',
            'success'           => false,
            'message'           => 'Database query error during sort operation.',
            'rendered_query'    => $preparedTemplate,
            'prepared_template' => $preparedTemplate,
            'bound_params'      => [],
            'rows'              => [],
            'row_count'         => 0,
            'raw_error'         => null,
            'technical_notes'   => [
                'vulnerability' => 'None. Exception handled securely.',
                'root_cause'    => 'Database communication fault.',
                'remediation'   => 'Generic error handling prevents information leaks.',
            ],
        ];
    }
};
