<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Application\User\Actions\DeleteAccountAction;
use App\Application\User\DTOs\DeleteAccountDTO;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('layouts.app')]
#[Title('Configuraciones | Fincab')]
class AccountSettings extends Component
{
    public ?string $errorMessage = null;

    public function deleteAccount(DeleteAccountAction $deleteAccountAction, Request $request): mixed
    {
        $this->errorMessage = null;
        $user = Auth::user();

        if (! $user) {
            return $this->redirectRoute('login', navigate: true);
        }

        $userId = $user->id;

        try {
            $deleteAccountAction->execute(new DeleteAccountDTO($userId));
        } catch (Throwable) {
            $this->errorMessage = 'No se pudo eliminar la cuenta en este momento. Por favor intenta nuevamente.';

            return null;
        }

        Auth::logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $this->redirectRoute('home', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.settings.account-settings', [
            'user' => Auth::user(),
        ]);
    }
}
