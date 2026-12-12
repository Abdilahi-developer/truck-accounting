<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test bootstrap
|--------------------------------------------------------------------------
| Default to RefreshDatabase for all tests, and an authenticated Owner
| user for feature tests. Tests that need to be a guest call
| auth()->logout() explicitly.
|
| Note: in Pest v3 a bare beforeEach() in this file is scoped to
| tests/Pest.php itself and never runs for real test files — hooks must
| be attached through uses()->in(...) so they follow the directory.
*/

uses(TestCase::class, RefreshDatabase::class)->in('Feature', 'Unit');

// Authenticated Owner for every FEATURE test by default (unit tests stay bare).
uses()
    ->in('Feature')
    ->beforeEach(function () {
        // Data-mode statics leak between tests in the same process — reset.
        \App\Support\DataMode::reset();
        $this->owner = User::factory()->create(['role' => \App\Enums\Role::Owner->value]);
        $this->actingAs($this->owner);
    });
