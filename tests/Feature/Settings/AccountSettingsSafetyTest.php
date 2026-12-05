<?php

declare(strict_types=1);

use App\Livewire\Profile\EditProfile;
use App\Livewire\Settings\AccountSettings;
use App\Models\Account;
use App\Models\BudgetBucket;
use App\Models\BudgetItem;
use App\Models\BudgetPeriod;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\FinancialTransaction;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

test('account deletion safely cascades all linked workspace financial history without FK errors', function () {
    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Personal',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $account = Account::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Cuenta Principal',
        'currency_code' => 'USD',
        'opening_balance' => '500.00000000',
        'is_active' => true,
    ]);

    $debt = Debt::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Tarjeta Visa',
        'currency_code' => 'USD',
        'initial_balance' => '1000.00000000',
        'current_balance' => '800.00000000',
        'annual_interest_rate' => '12.0000',
        'minimum_payment' => '100.00000000',
        'payment_frequency' => 'monthly',
        'is_active' => true,
    ]);

    $period = BudgetPeriod::query()->create([
        'workspace_id' => $workspace->id,
        'period_start' => '2026-12-01',
        'base_currency' => 'USD',
        'debt_strategy' => 'avalanche',
    ]);

    $bucket = BudgetBucket::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'key' => 'debts',
        'name' => 'Deudas',
        'priority' => 1,
    ]);

    $item = BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'budget_bucket_id' => $bucket->id,
        'debt_id' => $debt->id,
        'title' => 'Pago Visa',
        'item_type' => 'debt_payment',
        'split_mode' => 'equal',
        'amount_q1' => '200.00000000',
        'amount_q2' => '0.00000000',
        'status' => 'paid',
    ]);

    $tx = FinancialTransaction::query()->create([
        'workspace_id' => $workspace->id,
        'account_id' => $account->id,
        'budget_item_id' => $item->id,
        'debt_id' => $debt->id,
        'transaction_type' => 'debt_payment',
        'amount_original' => '200.00000000',
        'currency_code' => 'USD',
        'exchange_rate_to_usd' => '1.000000000000',
        'amount_usd' => '200.00000000',
        'account_amount' => '-200.00000000',
        'account_currency_code' => 'USD',
        'occurred_at' => now(),
    ]);

    DebtPayment::query()->create([
        'debt_id' => $debt->id,
        'financial_transaction_id' => $tx->id,
        'currency_code' => 'USD',
        'principal_amount' => '200.00000000',
        'interest_amount' => '0.00000000',
        'fees_amount' => '0.00000000',
        'principal_amount_usd' => '200.00000000',
        'interest_amount_usd' => '0.00000000',
        'fees_amount_usd' => '0.00000000',
    ]);

    $this->actingAs($user);

    Livewire::test(AccountSettings::class)
        ->call('deleteAccount')
        ->assertRedirect(route('home'));

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['id' => $user->id]);
    $this->assertDatabaseMissing('workspaces', ['id' => $workspace->id]);
    $this->assertDatabaseMissing('financial_transactions', ['id' => $tx->id]);
});

test('edit profile allows resending verification link when email verification is pending', function () {
    Mail::fake();

    $user = User::factory()->create([
        'name' => 'Ana Torres',
        'email' => 'ana@example.com',
        'email_verified_at' => null,
    ]);

    $this->actingAs($user);

    Livewire::test(EditProfile::class)
        ->assertSee('Pendiente de verificación')
        ->assertSee('Reenviar enlace de verificación')
        ->call('resendVerification')
        ->assertSet('verificationSent', true)
        ->assertSee('Te enviamos un enlace');
});
