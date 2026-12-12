<?php

declare(strict_types=1);

use App\Models\Load;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Smoke tests — every screen renders without error
|--------------------------------------------------------------------------
| These exist so a broken view fails CI loudly instead of blowing up
| the first time someone clicks the page.
*/

it('renders the login page for guests', function () {
    auth()->logout(); // Pest.php auths an owner by default — opt out explicitly

    $this->get('/login')
        ->assertOk()
        ->assertSee('Welcome back');
});

it('redirects guests away from the dashboard', function () {
    auth()->logout();

    $this->get('/dashboard')->assertRedirect(route('login'));
});

it('renders every authenticated screen for the owner', function () {
    // Seed a minimal world: one full load chain via the demo seeder would be slow;
    // create just enough for the views to have data to chew on.
    $this->seed(\Database\Seeders\TruckAccountingSeeder::class);

    $user = User::where('email', 'owner@example.com')->first();
    $this->actingAs($user);

    $pages = [
        'dashboard'          => route('dashboard'),
        'loads index'        => route('loads.index'),
        'loads kanban'       => route('loads.kanban'),
        'loads create'       => route('loads.create'),
        'drivers index'      => route('drivers.index'),
        'brokers index'      => route('brokers.index'),
        'trucks index'       => route('trucks.index'),
        'invoices index'     => route('invoices.index'),
        'expenses index'     => route('expenses.index'),
        'reports index'      => route('reports.index'),
        'profit report'      => route('reports.profit'),
        'ifta report'        => route('reports.ifta'),
        '1099 report'        => route('reports.ten99'),
        'market'             => route('market.index'),
        'settings'           => route('settings.index'),
        'zones settings'     => route('settings.zones'),
        'profile'            => route('profile.edit'),
        'command palette'    => route('command-palette.index'),
    ];

    foreach ($pages as $label => $url) {
        $response = $this->get($url);
        expect($response->status())->toBe(200, "Failed page: {$label} ({$url})");
    }
});

it('renders load detail, broker detail, driver detail pages', function () {
    $this->seed(\Database\Seeders\TruckAccountingSeeder::class);
    // The seeder builds the DEMO dataset — switch the app to it to see the rows.
    \App\Support\DataMode::setMode(\App\Support\DataMode::DEMO);
    $user = User::where('email', 'owner@example.com')->first();
    $this->actingAs($user);

    $load = Load::with(['broker', 'driver', 'truck'])->first();

    $this->get(route('loads.show', $load))->assertOk();
    $this->get(route('loads.edit', $load))->assertOk();
    $this->get(route('brokers.show', $load->broker))->assertOk();
    $this->get(route('brokers.scorecard', $load->broker))->assertOk();
    $this->get(route('drivers.show', $load->driver))->assertOk();
    $this->get(route('drivers.settlements', $load->driver))->assertOk();
    $this->get(route('trucks.show', $load->truck))->assertOk();
});
