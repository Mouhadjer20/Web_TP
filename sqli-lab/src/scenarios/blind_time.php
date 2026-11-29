<?php
declare(strict_types=1);

/**
 * Scenario 6: Time-Based Blind SQL Injection (blind_time.php)
 * Vulnerability: Time-delay functions (SLEEP, BENCHMARK) executed directly via unvalidated query interpolation.
 * Remediation: Strict integer type validation + PDO prepared statement with PDO::PARAM_INT.
 */

return function (PDO $pdo, string $mode, array $params): array {
    $id = (string)($params['id'] ?? '1');

    if ($mode === 'vulnerable') {
        // VULNERABLE: Direct concatenation of unescaped input into query without output
        $renderedQuery = "SELECT id, name FROM products WHERE id = {$id}";

        try {
            $stmt = $pdo->query($renderedQuery);
            $stmt->fetch();

            return [
                'status'            => 'success',
                'success'           => true,
                'message'           => 'Recherche exécutée.',
                'rendered_query'    => $renderedQuery,
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => [], // Notice: Zero rows or errors returned; only execution time reveals result
                'row_count'         => 0,
                'inference'         => 'Check execution latency telemetry below to detect time delay injection.',
                'technical_notes'   => [
                    'vulnerability' => 'When an application returns identical visual feedback and suppresses all errors, an attacker can inject time-delay primitives like SLEEP(2) or IF(condition, SLEEP(2), 0). If the condition is true, the response latency increases by the specified duration.',
                    'root_cause'    => 'Direct interpolation into SQL context allows the execution of arbitrary database functions, including sleep and benchmark calls.',
                    'remediation'   => 'Strictly validate parameter data types and bind values with PDO prepared statements.',
                ],
            ];
        } catch (PDOException $e) {
            return [
                'status'            => 'error',
                'success'           => false,
                'message'           => 'Recherche exécutée.',
                'rendered_query'    => $renderedQuery,
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => [],
                'row_count'         => 0,
                'inference'         => 'SQL Syntax Exception triggered (Silent handling)',
                'raw_error'         => 'Exception caught and masked to simulate silent time-blind endpoint.',
                'technical_notes'   => [
                    'vulnerability' => 'Syntax error during time-based injection. The query failed without sleeping.',
                    'root_cause'    => 'Malformed time injection syntax.',
                    'remediation'   => 'Use prepared statements.',
                ],
            ];
        }
    }

    // PATCHED: Strict integer validation + parameterized statement
    $validatedId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($validatedId === false) {
        return [
            'status'            => 'validation_error',
            'success'           => false,
            'message'           => 'Recherche exécutée.',
            'rendered_query'    => 'QUERY EXECUTION ABORTED AT VALIDATION LAYER',
            'prepared_template' => 'SELECT id, name FROM products WHERE id = :id',
            'bound_params'      => [':id' => $id],
            'rows'              => [],
            'row_count'         => 0,
            'inference'         => 'Non-integer input rejected instantly at boundary (< 1 ms latency).',
            'technical_notes'   => [
                'vulnerability' => 'None (Secured). Injected SLEEP() calls are rejected by input validation and never reach the database engine.',
                'root_cause'    => 'Input validation rejects non-integer strings immediately.',
                'remediation'   => 'Validate all numeric inputs prior to query dispatch.',
            ],
        ];
    }

    $preparedTemplate = 'SELECT id, name FROM products WHERE id = :id';
    $boundParams = [':id' => (int)$validatedId];

    try {
        $stmt = $pdo->prepare($preparedTemplate);
        $stmt->bindValue(':id', (int)$validatedId, PDO::PARAM_INT);
        $stmt->execute();
        $stmt->fetch();

        return [
            'status'            => 'success',
            'success'           => true,
            'message'           => 'Recherche exécutée.',
            'rendered_query'    => "SELECT id, name FROM products WHERE id = {$validatedId} [BOUND AS PDO::PARAM_INT]",
            'prepared_template' => $preparedTemplate,
            'bound_params'      => $boundParams,
            'rows'              => [],
            'row_count'         => 0,
            'inference'         => 'Baseline query execution latency (~1-3 ms). Function execution blocked.',
            'technical_notes'   => [
                'vulnerability' => 'None (Secured). The parameter is bound as an integer literal. Database functions such as SLEEP() cannot be evaluated.',
                'root_cause'    => 'Prepared statements ensure user input cannot be executed as SQL commands or functions.',
                'remediation'   => 'Always use prepared statements to prevent function injection.',
            ],
        ];
    } catch (PDOException $e) {
        error_log('Blind time scenario error: ' . $e->getMessage());
        return [
            'status'            => 'error',
            'success'           => false,
            'message'           => 'Recherche exécutée.',
            'rendered_query'    => $preparedTemplate,
            'prepared_template' => $preparedTemplate,
            'bound_params'      => $boundParams,
            'rows'              => [],
            'row_count'         => 0,
            'inference'         => 'Error handled silently.',
            'technical_notes'   => [
                'vulnerability' => 'None. Exception handled securely.',
                'root_cause'    => 'Database communication fault.',
                'remediation'   => 'Generic response maintained.',
            ],
        ];
    }
};
