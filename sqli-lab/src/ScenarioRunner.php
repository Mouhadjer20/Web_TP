<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

/**
 * ScenarioRunner Orchestrator
 * Dispatches test parameters to individual scenarios, measures precise latency telemetry,
 * and compiles comprehensive technical analysis for student security engineers.
 */
class ScenarioRunner
{
    private static ?array $definitions = null;

    /**
     * Retrieve all 7 registered scenario definitions with metadata and payload presets
     */
    public static function getScenarios(): array
    {
        if (self::$definitions !== null) {
            return self::$definitions;
        }

        self::$definitions = [
            'auth' => [
                'id'             => 'auth',
                'title'          => 'Authentication Bypass',
                'vulnerability'  => 'SQL Injection in Auth Verification',
                'cwe'            => 'CWE-89 / CWE-287',
                'owasp'          => 'A03:2021 - Injection',
                'method'         => 'POST',
                'endpoint'       => '/index.php?scenario=auth',
                'summary'        => 'Demonstrates how unescaped concatenation in credential lookup queries allows an attacker to bypass authentication without knowing the valid password.',
                'target_table'   => 'users',
                'parameters'     => [
                    [
                        'name'        => 'username',
                        'type'        => 'text',
                        'label'       => 'Username',
                        'placeholder' => 'Enter username (e.g. admin)',
                        'default'     => 'admin',
                    ],
                    [
                        'name'        => 'password',
                        'type'        => 'password',
                        'label'       => 'Password',
                        'placeholder' => 'Enter password',
                        'default'     => 'AdminPass2026!',
                    ],
                ],
                'presets' => [
                    'normal' => [
                        'label'  => 'Normal Input',
                        'desc'   => 'Valid credentials for the administrator account.',
                        'values' => [
                            'username' => 'admin',
                            'password' => 'AdminPass2026!',
                        ],
                    ],
                    'exploit' => [
                        'label'  => 'Exploit Payload',
                        'desc'   => 'Classic quote breakout appending boolean OR and SQL comment.',
                        'values' => [
                            'username' => "' OR '1'='1' -- ",
                            'password' => 'dummy_password',
                        ],
                    ],
                    'edge' => [
                        'label'  => 'Targeted Bypass',
                        'desc'   => 'Targeting a specific username while commenting out the password evaluation.',
                        'values' => [
                            'username' => "admin' -- ",
                            'password' => 'irrelevant_string',
                        ],
                    ],
                ],
            ],

            'numeric' => [
                'id'             => 'numeric',
                'title'          => 'Numeric SQL Injection',
                'vulnerability'  => 'Unquoted Numeric Parameter Injection',
                'cwe'            => 'CWE-89',
                'owasp'          => 'A03:2021 - Injection',
                'method'         => 'GET',
                'endpoint'       => '/index.php?scenario=numeric',
                'summary'        => 'Illustrates injection in integer contexts where single quote escaping is unnecessary because numeric parameters are not surrounded by quotes in SQL syntax.',
                'target_table'   => 'students',
                'parameters'     => [
                    [
                        'name'        => 'id',
                        'type'        => 'text',
                        'label'       => 'Student ID',
                        'placeholder' => 'Enter student ID (e.g. 1)',
                        'default'     => '1',
                    ],
                ],
                'presets' => [
                    'normal' => [
                        'label'  => 'Normal Input',
                        'desc'   => 'Valid student identifier fetching a single record.',
                        'values' => [
                            'id' => '2',
                        ],
                    ],
                    'exploit' => [
                        'label'  => 'Exploit Payload',
                        'desc'   => 'Appends a tautological condition (OR 1=1) to retrieve the entire students table.',
                        'values' => [
                            'id' => '1 OR 1=1',
                        ],
                    ],
                    'edge' => [
                        'label'  => 'UNION Probe',
                        'desc'   => 'Negates the left ID condition and unions synthetic record data.',
                        'values' => [
                            'id' => "-1 UNION SELECT 99, 'Arbitrary Injected Student', 'hacked@lab.edu', 'Security Research'",
                        ],
                    ],
                ],
            ],

            'union' => [
                'id'             => 'union',
                'title'          => 'UNION-Based SQL Injection',
                'vulnerability'  => 'Cross-Table Data Exfiltration via Compound Query',
                'cwe'            => 'CWE-89 / CWE-200',
                'owasp'          => 'A03:2021 - Injection',
                'method'         => 'GET',
                'endpoint'       => '/index.php?scenario=union',
                'summary'        => 'Demonstrates joining the results of the original query with a secondary SELECT statement to leak arbitrary database contents, including credentials.',
                'target_table'   => 'products & users',
                'parameters'     => [
                    [
                        'name'        => 'category_id',
                        'type'        => 'text',
                        'label'       => 'Category ID',
                        'placeholder' => 'Enter category ID (e.g. 1)',
                        'default'     => '1',
                    ],
                ],
                'presets' => [
                    'normal' => [
                        'label'  => 'Normal Input',
                        'desc'   => 'Category 1: Security Tools & Handbooks.',
                        'values' => [
                            'category_id' => '1',
                        ],
                    ],
                    'exploit' => [
                        'label'  => 'Exploit: Leak Users',
                        'desc'   => 'Appends UNION query matching 3 columns (id, name, price) to extract usernames and plain passwords.',
                        'values' => [
                            'category_id' => '-1 UNION SELECT id, username, password_plain FROM users',
                        ],
                    ],
                    'edge' => [
                        'label'  => 'Fictitious Row',
                        'desc'   => 'Injects a synthetic product directly into the client view.',
                        'values' => [
                            'category_id' => "-1 UNION SELECT 101, 'Zero-Day Assessment Service', 99.99",
                        ],
                    ],
                ],
            ],

            'errors' => [
                'id'             => 'errors',
                'title'          => 'Error-Based SQL Injection',
                'vulnerability'  => 'Verbose Database Error Information Leakage',
                'cwe'            => 'CWE-89 / CWE-209',
                'owasp'          => 'A03:2021 - Injection',
                'method'         => 'GET',
                'endpoint'       => '/index.php?scenario=errors',
                'summary'        => 'Exposes how unfiltered database error messages and stack traces reveal database dialect, version, table structure, and internal data.',
                'target_table'   => 'products',
                'parameters'     => [
                    [
                        'name'        => 'q',
                        'type'        => 'text',
                        'label'       => 'Product Search Query',
                        'placeholder' => 'Search product name (e.g. Security)',
                        'default'     => 'Security',
                    ],
                ],
                'presets' => [
                    'normal' => [
                        'label'  => 'Normal Input',
                        'desc'   => 'Standard substring search for security items.',
                        'values' => [
                            'q' => 'Security',
                        ],
                    ],
                    'exploit' => [
                        'label'  => 'Exploit: EXTRACTVALUE',
                        'desc'   => 'Forces an XPath parsing error inside MySQL that extracts the database version into the error text.',
                        'values' => [
                            'q' => "' AND EXTRACTVALUE(1, CONCAT(0x7e, (SELECT @@version), 0x7e)) -- ",
                        ],
                    ],
                    'edge' => [
                        'label'  => 'Syntax Breakout',
                        'desc'   => 'Injects a single quote to provoke an unhandled SQL syntax exception.',
                        'values' => [
                            'q' => "'",
                        ],
                    ],
                ],
            ],

            'blind_boolean' => [
                'id'             => 'blind_boolean',
                'title'          => 'Boolean-Based Blind SQLi',
                'vulnerability'  => 'Binary State Differential Inference',
                'cwe'            => 'CWE-89 / CWE-203',
                'owasp'          => 'A03:2021 - Injection',
                'method'         => 'GET',
                'endpoint'       => '/index.php?scenario=blind_boolean',
                'summary'        => 'Shows how an attacker infers database data bit-by-bit when the application displays no rows or errors, but exhibits two distinct output states (Found vs Not Found).',
                'target_table'   => 'products & users',
                'parameters'     => [
                    [
                        'name'        => 'id',
                        'type'        => 'text',
                        'label'       => 'Product Identifier',
                        'placeholder' => 'Enter item ID to verify stock (e.g. 1)',
                        'default'     => '1',
                    ],
                ],
                'presets' => [
                    'normal' => [
                        'label'  => 'Normal Input',
                        'desc'   => 'Lookup existing product ID 1 (Status: Produit trouvé).',
                        'values' => [
                            'id' => '1',
                        ],
                    ],
                    'exploit' => [
                        'label'  => 'Condition: TRUE',
                        'desc'   => 'Injects a TRUE condition (1=1). Output confirms: Produit trouvé.',
                        'values' => [
                            'id' => '1 AND 1=1',
                        ],
                    ],
                    'edge' => [
                        'label'  => 'Condition: FALSE',
                        'desc'   => 'Injects a FALSE condition (1=2). Output changes to: Produit introuvable.',
                        'values' => [
                            'id' => '1 AND 1=2',
                        ],
                    ],
                ],
            ],

            'blind_time' => [
                'id'             => 'blind_time',
                'title'          => 'Time-Based Blind SQLi',
                'vulnerability'  => 'Latency-Based Side-Channel Exfiltration',
                'cwe'            => 'CWE-89 / CWE-385',
                'owasp'          => 'A03:2021 - Injection',
                'method'         => 'GET',
                'endpoint'       => '/index.php?scenario=blind_time',
                'summary'        => 'Demonstrates exfiltration when the application gives completely static text feedback, using injected SLEEP() delays to measure response latency differences.',
                'target_table'   => 'products',
                'parameters'     => [
                    [
                        'name'        => 'id',
                        'type'        => 'text',
                        'label'       => 'Lookup ID',
                        'placeholder' => 'Enter product ID (e.g. 1)',
                        'default'     => '1',
                    ],
                ],
                'presets' => [
                    'normal' => [
                        'label'  => 'Normal Input',
                        'desc'   => 'Instantaneous product lookup (~1-3 milliseconds latency).',
                        'values' => [
                            'id' => '1',
                        ],
                    ],
                    'exploit' => [
                        'label'  => 'Exploit: SLEEP(2)',
                        'desc'   => 'Forces the MySQL worker thread to sleep for 2 seconds (latency >= 2000 ms).',
                        'values' => [
                            'id' => '1 AND (SELECT SLEEP(2))',
                        ],
                    ],
                    'edge' => [
                        'label'  => 'Conditional Sleep',
                        'desc'   => 'Sleeps for 2 seconds only if the admin user role starts with letter \'a\'.',
                        'values' => [
                            'id' => "1 AND IF((SELECT SUBSTRING(role,1,1) FROM users WHERE username='admin')='a', SLEEP(2), 0)",
                        ],
                    ],
                ],
            ],

            'order_by' => [
                'id'             => 'order_by',
                'title'          => 'ORDER BY Clause Injection',
                'vulnerability'  => 'SQL Identifier Injection in Sort Clauses',
                'cwe'            => 'CWE-89',
                'owasp'          => 'A03:2021 - Injection',
                'method'         => 'GET',
                'endpoint'       => '/index.php?scenario=order_by',
                'summary'        => 'Explores SQL injection in clauses where prepared parameters (?) are unsupported by SQL syntax, requiring strict allowlisting instead of parameterized placeholders.',
                'target_table'   => 'products',
                'parameters'     => [
                    [
                        'name'        => 'sort',
                        'type'        => 'text',
                        'label'       => 'Sort Column',
                        'placeholder' => 'Column: id, name, or price',
                        'default'     => 'name',
                    ],
                    [
                        'name'        => 'dir',
                        'type'        => 'text',
                        'label'       => 'Direction',
                        'placeholder' => 'ASC or DESC',
                        'default'     => 'ASC',
                    ],
                ],
                'presets' => [
                    'normal' => [
                        'label'  => 'Normal Sort',
                        'desc'   => 'Sort products by price in descending order.',
                        'values' => [
                            'sort' => 'price',
                            'dir'  => 'DESC',
                        ],
                    ],
                    'exploit' => [
                        'label'  => 'Conditional Sort',
                        'desc'   => 'Uses CASE expression to dynamically alter ordering based on a boolean subquery.',
                        'values' => [
                            'sort' => '(CASE WHEN (1=1) THEN price ELSE name END)',
                            'dir'  => 'ASC',
                        ],
                    ],
                    'edge' => [
                        'label'  => 'Time-Based in Sort',
                        'desc'   => 'Executes an injected subquery with sleep delay inside the ORDER BY expression.',
                        'values' => [
                            'sort' => '(SELECT IF(1=1, SLEEP(2), 0))',
                            'dir'  => 'ASC',
                        ],
                    ],
                ],
            ],
        ];

        return self::$definitions;
    }

    public static function getScenario(string $id): ?array
    {
        $all = self::getScenarios();
        return $all[$id] ?? null;
    }

    /**
     * Executes the scenario with high-precision latency telemetry
     */
    public static function run(string $scenarioId, string $mode, array $params): array
    {
        $scenario = self::getScenario($scenarioId);
        if ($scenario === null) {
            return [
                'success'           => false,
                'status'            => 'invalid_scenario',
                'message'           => sprintf('Unrecognized scenario [%s].', htmlspecialchars($scenarioId, ENT_QUOTES)),
                'scenario_id'       => $scenarioId,
                'mode'              => $mode,
                'rendered_query'    => 'N/A',
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => [],
                'row_count'         => 0,
                'execution_time_ms' => 0.0,
                'technical_notes'   => [
                    'vulnerability' => 'Scenario requested does not exist.',
                    'root_cause'    => 'Routing failure.',
                    'remediation'   => 'Select a valid scenario from the navigation rail.',
                ],
            ];
        }

        $mode = ($mode === 'patched') ? 'patched' : 'vulnerable';

        $file = __DIR__ . '/scenarios/' . $scenarioId . '.php';
        if (!file_exists($file)) {
            return [
                'success'           => false,
                'status'            => 'missing_scenario_file',
                'message'           => sprintf('Scenario file [%s.php] not found in scenarios directory.', $scenarioId),
                'scenario_id'       => $scenarioId,
                'mode'              => $mode,
                'rendered_query'    => 'N/A',
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => [],
                'row_count'         => 0,
                'execution_time_ms' => 0.0,
                'technical_notes'   => [
                    'vulnerability' => 'Internal filesystem error.',
                    'root_cause'    => 'Missing scenario handler.',
                    'remediation'   => 'Verify installation files.',
                ],
            ];
        }

        try {
            $pdo = Database::getPdo();
        } catch (Throwable $e) {
            return [
                'success'           => false,
                'status'            => 'db_connection_error',
                'message'           => 'Database Connection Error: ' . $e->getMessage(),
                'scenario_id'       => $scenarioId,
                'mode'              => $mode,
                'rendered_query'    => 'DATABASE CONNECTION FAILED',
                'prepared_template' => null,
                'bound_params'      => [],
                'rows'              => [],
                'row_count'         => 0,
                'execution_time_ms' => 0.0,
                'raw_error'         => $e->getMessage(),
                'technical_notes'   => [
                    'vulnerability' => 'The web application cannot communicate with MySQL.',
                    'root_cause'    => 'Database service container is still initializing or credentials are misconfigured.',
                    'remediation'   => 'Check docker-compose logs db and verify database health status.',
                ],
            ];
        }

        $scenarioHandler = require $file;
        if (!is_callable($scenarioHandler)) {
            throw new RuntimeException("Scenario file [{$scenarioId}.php] must return a callable closure.");
        }

        // Measure execution time using high-resolution monotonic timer
        $startTime = hrtime(true);
        $result = $scenarioHandler($pdo, $mode, $params);
        $endTime = hrtime(true);

        $executionTimeMs = round(($endTime - $startTime) / 1e6, 2);

        // Merge standard execution metadata
        $result['scenario_id']       = $scenarioId;
        $result['scenario_title']    = $scenario['title'];
        $result['mode']              = $mode;
        $result['execution_time_ms'] = $executionTimeMs;
        $result['params_received']   = $params;

        return $result;
    }
}
