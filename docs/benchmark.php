<?php

/**
 * Local benchmark: queries, time and peak memory per page, on seeded demo data.
 * Usage: php docs/benchmark.php <name>   (one page per process, so memory is comparable)
 *        php docs/benchmark.php all.
 */
$pages = [
    'dashboard'        => '/dashboard',
    'users_index'      => '/users',
    'projects_data'    => '/projects/data?draw=1&start=0&length=10',
    'tasks_data'       => '/tasks/data?draw=1&start=0&length=10',
    'clients_data'     => '/clients/data?draw=1&start=0&length=10',
    'roles_data'       => '/roles/data?draw=1&start=0&length=10',
    'client_show'      => '/clients/{client}',
    'task_show'        => '/tasks/{task}',
    'invoices_overdue' => '/invoices/overdue',
];

$name = $argv[1] ?? 'all';

if ($name === 'all') {
    printf("%-18s %7s %8s %10s %10s\n", 'page', 'status', 'queries', 'median_ms', 'peak_MB');
    foreach (array_keys($pages) as $page) {
        passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg($page));
    }

    exit;
}

require __DIR__ . '/../vendor/autoload.php';
$app    = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = App\Models\User::where('email', 'admin@admin.com')->firstOrFail();
$uri  = str_replace(
    ['{client}', '{task}'],
    [App\Models\Client::orderBy('id')->value('external_id'), App\Models\Task::orderBy('id')->value('external_id')],
    $pages[$name]
);

$queries = 0;
Illuminate\Support\Facades\DB::listen(function () use (&$queries) {
    $queries++;
});

$times = [];
for ($i = 0; $i < 8; $i++) {
    Illuminate\Support\Facades\Auth::setUser($user->fresh());
    $queries = 0;
    $request = Illuminate\Http\Request::create($uri, 'GET');
    if (str_contains($uri, '/data')) {
        $request->headers->set('Accept', 'application/json');
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');
    }
    $start    = hrtime(true);
    $response = $kernel->handle($request);
    $times[]  = (hrtime(true) - $start) / 1e6;
}
array_shift($times); // drop the cold run
sort($times);

printf("%-18s %7d %8d %10.0f %10.1f\n", $name, $response->getStatusCode(), $queries, $times[intdiv(count($times), 2)], memory_get_peak_usage(true) / 1048576);
