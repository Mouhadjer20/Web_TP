<?php
declare(strict_types=1);

/**
 * Scenario 1: Authentication Bypass (auth.php)
 * Vulnerability: String concatenation in SQL authentication logic.
 * Remediation: Parameterized query + password_verify() with secure bcrypt hash.
 */

return function (PDO $pdo, string $mode, array $params): array {
    $username = (string)($params['username'] ?? '');
    $password = (string)($params['password'] ?? '');

    if ($mode === 'vulnerable') {
        // VULNERABLE: Direct concatenation of unescaped input into SQL string
        $renderedQuery = "SELECT id, username, role FROM users WHERE username = '{$username}' AND password_plain = '{$password}'";

        try {
            $stmt = $pdo->query($renderedQuery);
            $user = $stmt->fetch();

            if ($user !== false) {
                return [
                    'status'            => 'auth_success',
                    'success'           => true,
                    'message'           => 'Authentication Successful. Access granted to privileged session.',
                    'rendered_query'    => $renderedQuery,
                    'prepared_template' => null,
                    'bound_params'      => [],
                    'rows'              => [$user],
                    'row_count'         => 1,
                    'auth_user'         => $user,
                    'technical_notes'   => [
                        'vulnerability' => 'Authentication logic is bypassed by injecting SQL operators (e.g. \' OR \'1\'=\'1\' -- ) that force the WHERE clause to evaluate to TRUE unconditionally.',
                        'root_cause'    => 'Direct interpolation of $_POST[\'username\'] and $_POST[\'password\'] into the dynamic query string without sanitization or parameterization.',
                        'remediation'   => 'Separate query structure from data using PDO prepared statements. Hash passwords using bcrypt/Argon2id and verify with password_verify().',
                    ],
                ];
            }

            return [
                'status'            => 'auth_failed',
                'success'           => false,
                'message'           => 'Authentication Failed: Invalid username or password.',
                'rendered_query'    => $renderedQuery,
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => [],
                'row_count'         => 0,
                'auth_user'         => null,
                'technical_notes'   => [
                    'vulnerability' => 'Query returned 0 rows for provided credentials.',
                    'root_cause'    => 'String concatenation is still present, but the injected payload did not satisfy the WHERE condition.',
                    'remediation'   => 'Implement prepared statements to prevent injection even on failed attempts.',
                ],
            ];
        } catch (PDOException $e) {
            return [
                'status'            => 'error',
                'success'           => false,
                'message'           => 'SQL Syntax Error: ' . $e->getMessage(),
                'rendered_query'    => $renderedQuery,
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => [],
                'row_count'         => 0,
                'raw_error'         => $e->getMessage(),
                'technical_notes'   => [
                    'vulnerability' => 'Database error exposed to client due to unescaped quotation marks in input.',
                    'root_cause'    => 'Unterminated quote in SQL query string.',
                    'remediation'   => 'Use prepared statements to handle quotes as literal data.',
                ],
            ];
        }
    }

    // PATCHED: Parameterized lookup + constant-time password hash verification
    $preparedTemplate = 'SELECT id, username, password_hash, role FROM users WHERE username = :username';
    $boundParams = [':username' => $username];

    try {
        $stmt = $pdo->prepare($preparedTemplate);
        $stmt->execute($boundParams);
        $user = $stmt->fetch();

        $isAuthenticated = false;
        if ($user !== false && password_verify($password, (string)$user['password_hash'])) {
            $isAuthenticated = true;
        }

        if ($isAuthenticated) {
            unset($user['password_hash']);
            return [
                'status'            => 'auth_success',
                'success'           => true,
                'message'           => 'Authentication Successful (Verified via password_verify).',
                'rendered_query'    => "SELECT id, username, role FROM users WHERE username = '{$username}' [PARAMETERIZED]",
                'prepared_template' => $preparedTemplate,
                'bound_params'      => $boundParams,
                'rows'              => [$user],
                'row_count'         => 1,
                'auth_user'         => $user,
                'technical_notes'   => [
                    'vulnerability' => 'None (Secured). The username input is treated strictly as a literal data parameter by MySQL.',
                    'root_cause'    => 'Query syntax is pre-compiled by the database engine prior to parameter substitution.',
                    'remediation'   => 'PDO prepare/execute ensures the SQL lexical structure cannot be altered by input characters like single quotes or boolean operators.',
                ],
            ];
        }

        return [
            'status'            => 'auth_failed',
            'success'           => false,
            'message'           => 'Authentication Failed: Invalid username or password.',
            'rendered_query'    => "SELECT id, username, role FROM users WHERE username = '{$username}' [PARAMETERIZED]",
            'prepared_template' => $preparedTemplate,
            'bound_params'      => $boundParams,
            'rows'              => [],
            'row_count'         => 0,
            'auth_user'         => null,
            'technical_notes'   => [
                'vulnerability' => 'None (Secured). Injected SQL syntax is looked up literally as a username string and fails cleanly.',
                'root_cause'    => 'Prepared statements ensure single quotes and comments have no syntactic meaning.',
                'remediation'   => 'Continue using prepared statements alongside standard password hashing.',
            ],
        ];
    } catch (PDOException $e) {
        error_log('Auth scenario error: ' . $e->getMessage());
        return [
            'status'            => 'error',
            'success'           => false,
            'message'           => 'Authentication service temporarily unavailable.',
            'rendered_query'    => $preparedTemplate,
            'prepared_template' => $preparedTemplate,
            'bound_params'      => $boundParams,
            'rows'              => [],
            'row_count'         => 0,
            'raw_error'         => null,
            'technical_notes'   => [
                'vulnerability' => 'None. Internal technical exceptions are logged and hidden from user output.',
                'root_cause'    => 'Database communication anomaly.',
                'remediation'   => 'Generic error responses prevent information disclosure.',
            ],
        ];
    }
};
