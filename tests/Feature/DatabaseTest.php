<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('uses the dedicated testing database', function () {
    expect(DB::connection()->getDatabaseName())->toBe('sga_tarapoto_test')
        ->and(Schema::hasTable('users'))->toBeTrue();
});
