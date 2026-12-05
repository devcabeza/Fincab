<?php

declare(strict_types=1);

use App\Livewire\Budget\AccountsAndRatesView;
use App\Models\Account;
use App\Models\CurrencyRate;
use App\Models\FinancialTransaction;
use App\Models\User;
use App\Models\Workspace;
use Livewire\Livewire;

it('archives an account instead of crashing when it has transactions, and allows restoring it', function () {
    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Personal',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $account = Account::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Banesco USD',
        'currency_code' => 'USD',
        'opening_balance' => '250.00',
        'is_active' => true,
    ]);

    FinancialTransaction::query()->create([
        'workspace_id' => $workspace->id,
        'account_id' => $account->id,
        'transaction_type' => 'expense',
        'amount_original' => '25.00',
        'currency_code' => 'USD',
        'exchange_rate_to_usd' => '1.000000000000',
        'amount_usd' => '25.00',
        'account_amount' => '25.00',
        'account_currency_code' => 'USD',
        'occurred_at' => now(),
        'notes' => 'Compra supermercado',
    ]);

    $this->actingAs($user);

    Livewire::test(AccountsAndRatesView::class)
        ->assertOk()
        ->assertSee('Banesco USD')
        ->call('deleteAccount', $account->id)
        ->assertHasNoErrors()
        ->assertDispatched('account-updated')
        ->assertSee('archivada')
        ->assertSee('Ver archivadas (1)');

    expect($account->fresh()->is_active)->toBeFalse();

    Livewire::test(AccountsAndRatesView::class)
        ->set('showArchived', true)
        ->assertSee('Banesco USD')
        ->call('restoreAccount', $account->id)
        ->assertHasNoErrors()
        ->assertDispatched('account-updated');

    expect($account->fresh()->is_active)->toBeTrue();
});

it('validates duplicate account names gracefully on create and update instead of throwing SQL errors', function () {
    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Personal',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    Account::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Binance',
        'currency_code' => 'USD',
        'opening_balance' => '100.00',
        'is_active' => true,
    ]);

    $second = Account::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Zelle',
        'currency_code' => 'USD',
        'opening_balance' => '50.00',
        'is_active' => true,
    ]);

    $this->actingAs($user);

    Livewire::test(AccountsAndRatesView::class)
        ->call('openCreateAccountModal')
        ->set('newAccountName', 'Binance')
        ->set('newAccountCurrency', 'USD')
        ->set('newAccountBalance', '200.00')
        ->call('createAccount')
        ->assertHasErrors(['newAccountName']);

    Livewire::test(AccountsAndRatesView::class)
        ->call('openEditAccountModal', $second->id)
        ->set('editAccountName', 'Binance')
        ->call('updateAccount')
        ->assertHasErrors(['editAccountName']);
});

it('displays exchange rates panel and allows saving a manual exchange rate in AccountsAndRatesView', function () {
    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Personal',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    CurrencyRate::query()->create([
        'from_currency' => 'VES',
        'to_currency' => 'USD',
        'source' => 'bcv',
        'quote_rate' => '95.50000000',
        'rate' => '0.010471204188',
        'effective_on' => now()->toDateString(),
    ]);

    $this->actingAs($user);

    Livewire::test(AccountsAndRatesView::class)
        ->assertOk()
        ->assertSee('Tasas de Cambio')
        ->assertSee('Sincronizar Tasas')
        ->assertSee('95.50')
        ->set('manualRateCurrency', 'VES')
        ->set('manualRateSource', 'paralelo')
        ->set('manualRateQuote', '110.00')
        ->call('saveManualRate')
        ->assertHasNoErrors();

    expect((float) CurrencyRate::getQuote('VES', 'USD', 'paralelo'))->toBe(110.0);
});
