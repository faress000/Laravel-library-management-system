<?php
/**
 * Real before/after performance measurement for the Library app.
 *
 * Usage (from project root, after `composer install`):
 *   php scripts/perf/measure.php seed            # fresh sqlite DB + deterministic data
 *   php scripts/perf/measure.php run [label]     # measure every page, prints JSON
 *
 * Each page is measured in its OWN php process (clean memory peak):
 *   php scripts/perf/measure.php one <index>
 *
 * It uses database/perf.sqlite, never a real server.
 */

$root = dirname(__DIR__, 2);
$db = $root . '/database/perf.sqlite';
foreach (['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $db,
          'CACHE_DRIVER' => 'array', 'SESSION_DRIVER' => 'array', 'APP_DEBUG' => 'false',
          'LOG_CHANNEL' => 'null'] as $k => $v) {
    putenv("$k=$v"); $_ENV[$k] = $v; $_SERVER[$k] = $v;
}

$PAGES = [
    ['GET', '/dashboard', []],
    ['GET', '/books', []],
    ['GET', '/book_issue', []],
    ['GET', '/students', []],
    ['GET', '/reports/not-returned', []],
    ['POST', '/reports/Date-Wise', ['date' => '2026-06-15']],
    ['POST', '/reports/monthly-Wise', ['month' => '2026-06']],
];
const ITERATIONS = 15;

$mode = $argv[1] ?? 'run';

if ($mode === 'seed') {
    @unlink($db); touch($db);
    require $root . '/vendor/autoload.php';
    $app = require $root . '/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
    $kernel->call('migrate:fresh', ['--force' => true]);
    $DB = Illuminate\Support\Facades\DB::class;
    $now = '2026-07-01 00:00:00';
    mt_srand(42);
    $DB::table('users')->insert(['name' => 'admin', 'username' => 'admin',
        'password' => password_hash('password', PASSWORD_BCRYPT), 'created_at' => $now, 'updated_at' => $now]);
    $DB::table('settings')->insert(['return_days' => 14, 'fine' => 5, 'created_at' => $now, 'updated_at' => $now]);
    foreach (['authers' => 50, 'categories' => 20, 'publishers' => 20] as $t => $n) {
        $rows = [];
        for ($i = 1; $i <= $n; $i++) $rows[] = ['name' => "$t $i", 'created_at' => $now, 'updated_at' => $now];
        $DB::table($t)->insert($rows);
    }
    $DB::transaction(function () use ($DB, $now) {
        for ($i = 1; $i <= 1000; $i++) {
            $DB::table('books')->insert(['name' => "Book $i", 'category_id' => mt_rand(1, 20),
                'auther_id' => mt_rand(1, 50), 'publisher_id' => mt_rand(1, 20), 'status' => 'Y',
                'created_at' => $now, 'updated_at' => $now]);
        }
        for ($i = 1; $i <= 500; $i++) {
            $DB::table('students')->insert(['name' => "Student $i", 'address' => 'Gaza', 'gender' => $i % 2 ? 'male' : 'female',
                'class' => 'C' . ($i % 10), 'age' => (string) (18 + $i % 10), 'phone' => '059' . str_pad((string) $i, 7, '0', STR_PAD_LEFT),
                'email' => "s$i@example.com", 'created_at' => $now, 'updated_at' => $now]);
        }
        // 3000 loans over Jan..Jun 2026; 40% still not returned
        for ($i = 1; $i <= 3000; $i++) {
            $day = mt_rand(0, 180);
            $issue = date('Y-m-d 00:00:00', strtotime("2026-01-01 +$day days"));
            $ret = date('Y-m-d 00:00:00', strtotime("$issue +14 days"));
            $open = mt_rand(1, 100) <= 40;
            $DB::table('book_issues')->insert(['student_id' => mt_rand(1, 500), 'book_id' => mt_rand(1, 1000),
                'issue_date' => $issue, 'return_date' => $ret, 'issue_status' => $open ? 'N' : 'Y',
                'return_day' => $open ? null : $ret, 'created_at' => $issue, 'updated_at' => $issue]);
        }
    });
    echo "seeded: 1000 books, 500 students, 3000 loans -> $db\n";
    exit(0);
}

if ($mode === 'one') {
    [$method, $url, $data] = $PAGES[(int) $argv[2]];
    require $root . '/vendor/autoload.php';
    $app = require $root . '/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $user = App\Models\User::first();

    $queries = 0;
    Illuminate\Support\Facades\DB::listen(function () use (&$queries) { $queries++; });

    $times = []; $status = 0; $q = 0; $bytes = 0;
    $memBase = memory_get_usage();
    for ($i = 0; $i < ITERATIONS + 1; $i++) {
        $app['auth']->guard('web')->setUser($user);
        $queries = 0;
        $req = Illuminate\Http\Request::create($url, $method, $data);
        $t = hrtime(true);
        $res = $kernel->handle($req);
        $ms = (hrtime(true) - $t) / 1e6;
        $kernel->terminate($req, $res);
        if ($i === 0) { $status = $res->getStatusCode(); $q = $queries; $bytes = strlen($res->getContent()); continue; } // warm-up
        $times[] = $ms;
    }
    sort($times);
    echo json_encode([
        'page' => "$method $url", 'status' => $status, 'queries' => $q,
        'median_ms' => round($times[intdiv(count($times), 2)], 2),
        'p90_ms' => round($times[(int) floor(count($times) * 0.9)], 2),
        'peak_mem_mb' => round(memory_get_peak_usage(true) / 1048576, 1),
        'html_kb' => round($bytes / 1024, 1),
    ]) . "\n";
    exit(0);
}

// run: one subprocess per page
$label = $argv[2] ?? 'run';
$out = [];
foreach (array_keys($PAGES) as $i) {
    $line = trim(shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . " one $i"));
    $row = json_decode($line, true) ?: ['page' => $PAGES[$i][1], 'error' => $line];
    $out[] = $row;
}
$res = ['label' => $label, 'php' => PHP_VERSION, 'iterations' => ITERATIONS, 'git' => trim((string) shell_exec('git rev-parse --short HEAD')), 'pages' => $out];
$file = $root . "/docs/perf/$label.json";
@mkdir(dirname($file), 0777, true);
file_put_contents($file, json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
