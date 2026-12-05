<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\Workspace;

test('goals, profile, and settings screens render cleanly with shared navigation and zero JS errors', function () {
    $user = User::factory()->create([
        'name' => 'Alejandro Cabeza',
        'email' => 'alejandro@fincab.test',
    ]);

    Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Finanzas Personales',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $this->actingAs($user);

    $goalsPage = visit('/goals');
    $goalsPage->assertSee('Metas y Objetivos')
        ->assertSee('Panel General')
        ->assertSee('+ Nueva Meta')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();

    $profilePage = visit('/profile');
    $profilePage->assertSee('Mi Perfil')
        ->assertSee('Panel General')
        ->assertSee('Alejandro Cabeza')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();

    $settingsPage = visit('/settings');
    $settingsPage->assertSee('Configuraciones')
        ->assertSee('Panel General')
        ->assertSee('Zona de Peligro')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});
