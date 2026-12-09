<?php

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

// A second, explicitly configured database name is required before demo data
// can be written. The demo seeders also enforce this check when run directly.
$demoSeedingAllowed = function () {
    $connectionName = config('database.default');
    $activeDatabase = config('database.connections.'.$connectionName.'.database');
    $demoDatabase = config('app.demo_seed_database');

    return in_array(app()->environment(), ['local', 'testing'], true)
        && (bool) config('app.demo_seeders_enabled')
        && is_string($demoDatabase)
        && $demoDatabase !== ''
        && $activeDatabase === $demoDatabase;
};

Artisan::command('school:install', function () {
    $storageLinkPath = public_path('storage');
    $storageTarget = realpath(storage_path('app/public'));
    $validStorageLink = is_link($storageLinkPath)
        || ($storageTarget !== false
            && is_dir($storageLinkPath)
            && realpath($storageLinkPath) === $storageTarget);

    if (file_exists($storageLinkPath) && !$validStorageLink) {
        $this->error('Cannot create the storage link because public/storage already exists and is not a symlink.');
        return 1;
    }

    if (!$validStorageLink) {
        $result = $this->call('storage:link');
        if ($result !== 0) {
            return $result;
        }
    }

    if (!config('app.key')) {
        $result = $this->call('key:generate', ['--ansi' => true]);
        if ($result !== 0) {
            return $result;
        }
    }

    return $this->call('migrate');
})->describe('Run pending schema migrations without resetting or seeding the database.');

Artisan::command('system:init', function () {
    return $this->call('db:seed', ['--class' => 'DatabaseSeeder']);
})->describe('Safely initialize system roles and permissions without deleting existing data.');

Artisan::command('demo:seed', function () use ($demoSeedingAllowed) {
    if (!$demoSeedingAllowed()) {
        $this->error('Demo seeding is restricted to local/testing and the explicitly configured demo database.');
        return 1;
    }

    $result = $this->call('db:seed', ['--class' => 'DemoSiteDataSeeder']);
    if ($result !== 0) {
        return $result;
    }

    $result = $this->call('db:seed', ['--class' => 'DemoAppDataSeeder']);
    if ($result !== 0) {
        return $result;
    }

    return $this->call('cache:all-clear');
})->describe('Replace demo website and academic data in the explicitly configured local/testing database.');

Artisan::command('fresh-install {--d|with-data : Seed demo data in the configured isolated database}', function () use ($demoSeedingAllowed) {
    if ($this->option('with-data') && !$demoSeedingAllowed()) {
        $this->error('Demo seeding is restricted to local/testing and the explicitly configured demo database.');
        return 1;
    }

    $result = $this->call('school:install');
    if ($result !== 0) {
        return $result;
    }

    $result = $this->call('system:init');
    if ($result !== 0) {
        return $result;
    }

    if ($this->option('with-data')) {
        $result = $this->call('demo:seed');
        if ($result !== 0) {
            return $result;
        }
    }

    $result = $this->call('cache:all-clear');
    if ($result === 0) {
        $this->comment('Setup complete!');
    }

    return $result;
})->describe('Safely install the schema and initialize system permissions; demo data is opt-in and guarded.');

//clear all caches
Artisan::command('cache:all-clear', function () {
    //clear cache
    $this->comment('Clearing all type of caches...');
    $this->call('view:clear');
    $this->call('route:clear');
    $this->call('config:clear');
    $this->call('cache:clear');
})->describe('Clear all type of caches like view,route,config,data');