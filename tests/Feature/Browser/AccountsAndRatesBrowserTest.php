<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\CurrencyRate;
use App\Models\User;
use App\Models\Workspace;

it('renders AccountsAndRatesView with exchange rates panel and account management in a real browser', function () {
    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Finanzas Personales',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    Account::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Cuenta Binance',
        'currency_code' => 'USD',
        'opening_balance' => '450.00',
        'is_active' => true,
    ]);

    CurrencyRate::query()->create([
        'from_currency' => 'VES',
        'to_currency' => 'USD',
        'source' => 'bcv',
        'quote_rate' => '98.40000000',
        'rate' => '0.010162601626',
        'effective_on' => now()->toDateString(),
    ]);

    $this->actingAs($user);

    $page = visit('/accounts');

    $page->assertSee('Cuenta Binance')
        ->assertSee('Tasas de Cambio')
        ->assertSee('Sincronizar Tasas')
        ->assertSee('98.40')
        ->assertNoJavaScriptErrors();
});
