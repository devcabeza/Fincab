<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use App\Application\Auth\Actions\SendMagicLinkAction;
use App\Application\Auth\DTOs\SendMagicLinkDTO;
use App\Application\User\Actions\UpdateProfileInformationAction;
use App\Application\User\DTOs\UpdateProfileDTO;
use App\Domain\User\Exceptions\EmailAlreadyInUseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Mi Perfil | Fincab')]
class EditProfile extends Component
{
    public string $name = '';

    public string $email = '';

    public bool $saved = false;

    public bool $verificationSent = false;

    public ?string $verificationError = null;

    public function mount(): void
    {
        $user = Auth::user();

        if ($user) {
            $this->name = $user->name;
            $this->email = $user->email;
        }
    }

    public function save(UpdateProfileInformationAction $updateProfileAction): void
    {
        $this->reset(['saved', 'verificationSent', 'verificationError']);

        $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
        ], [
            'name.required' => 'El nombre es obligatorio.',
            'name.max' => 'El nombre no puede superar los 255 caracteres.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Por favor introduce un correo electrónico válido.',
            'email.max' => 'El correo electrónico no puede superar los 255 caracteres.',
        ]);

        $currentUser = Auth::user();

        if (! $currentUser) {
            return;
        }

        try {
            $dto = new UpdateProfileDTO(
                userId: $currentUser->id,
                name: $this->name,
                email: $this->email,
            );

            $updateProfileAction->execute($dto);

            $this->saved = true;
        } catch (EmailAlreadyInUseException $e) {
            throw ValidationException::withMessages([
                'email' => $e->getMessage(),
            ]);
        }
    }

    public function resendVerification(SendMagicLinkAction $sendAction, Request $request): void
    {
        $this->reset(['saved', 'verificationSent', 'verificationError']);

        $user = Auth::user();
        if (! $user) {
            return;
        }

        $throttleKey = 'profile-verify-resend:'.strtolower(trim($user->email)).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 2)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->verificationError = "Por favor espera {$seconds} segundos antes de reenviar el enlace.";

            return;
        }

        RateLimiter::hit($throttleKey, 30);

        $sendAction->execute(new SendMagicLinkDTO(
            email: $user->email,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        ));

        $this->verificationSent = true;
    }

    public function render(): View
    {
        return view('livewire.profile.edit-profile', [
            'user' => Auth::user(),
        ]);
    }
}
