<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\BudgetBucket;
use App\Models\BudgetPeriod;
use App\Models\User;
use App\Models\Workspace;

it('renders dark high-contrast form inputs and selects across modals and profile in a real browser', function () {
    $user = User::factory()->create([
        'name' => 'Alejandro Cabeza',
        'email' => 'alejandro@fincab.test',
    ]);

    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Finanzas Personales',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    Account::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Efectivo USD',
        'currency_code' => 'USD',
        'opening_balance' => '500.00',
        'is_active' => true,
    ]);

    $period = BudgetPeriod::query()->create([
        'workspace_id' => $workspace->id,
        'period_start' => now()->startOfMonth()->format('Y-m-d'),
        'base_currency' => 'USD',
        'debt_strategy' => 'avalanche',
    ]);

    BudgetBucket::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'key' => 'essentials',
        'name' => 'Gastos Esenciales',
        'priority' => 1,
    ]);

    $this->actingAs($user);

    $contrastCheckScript = <<<'JS'
        (() => {
            const toRgba = (cssColor) => {
                const c = document.createElement('canvas');
                c.width = c.height = 1;
                const ctx = c.getContext('2d');
                ctx.clearRect(0, 0, 1, 1);
                ctx.fillStyle = cssColor;
                ctx.fillRect(0, 0, 1, 1);
                const [r, g, b, a] = ctx.getImageData(0, 0, 1, 1).data;
                return { r, g, b, a: a / 255 };
            };

            const fields = Array.from(document.querySelectorAll('input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]), select, textarea'))
                .filter((el) => el.offsetParent !== null);

            if (fields.length === 0) {
                return 'no-visible-fields';
            }

            for (const el of fields) {
                const style = window.getComputedStyle(el);
                const bg = toRgba(style.backgroundColor);
                const fg = toRgba(style.color);

                if (bg.a < 0.5 || bg.r >= 60 || bg.g >= 60 || bg.b >= 60) {
                    return `light-bg:${el.id || el.tagName}:${style.backgroundColor}`;
                }

                if (fg.a < 0.8 || fg.r <= 200 || fg.g <= 200 || fg.b <= 200) {
                    return `dark-fg:${el.id || el.tagName}:${style.color}`;
                }
            }

            return 'ok';
        })()
    JS;

    $dashboard = visit('/dashboard');

    $dashboard->assertScript('document.documentElement.getAttribute("data-theme")', 'dark')
        ->click('button:has-text("Registro Rápido")')
        ->waitForText('Concepto')
        ->assertPresent('#quickTitle')
        ->assertPresent('#quickAmount')
        ->assertPresent('#quickAccountId')
        ->assertScript($contrastCheckScript, 'ok')
        ->click('button:has-text("Cancelar")')
        ->click('button:has-text("Configurar Grupos")')
        ->waitForText('Configurar Grupos de Gasto')
        ->assertScript($contrastCheckScript, 'ok')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();

    $profile = visit('/profile');

    $profile->assertSee('Mi Perfil')
        ->assertScript($contrastCheckScript, 'ok')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});
