<?php

namespace App\Filament\Auth;

use App\Models\User;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Auth\Authenticatable;
use SensitiveParameter;

class Login extends BaseLogin
{
    /**
     * Email, введённый в форму входа. Хранится, чтобы сравнить его
     * с email в записи пользователя дословно (с учётом регистра).
     */
    private ?string $submittedEmail = null;

    /**
     * The default Filament hint is replaced by a full-width link below the form,
     * so the link stays visible on mobile screens too.
     */
    protected function getPasswordFormComponent(): Component
    {
        $component = parent::getPasswordFormComponent();

        $component->hint(null);

        return $component;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $this->submittedEmail = is_string($data['email'] ?? null) ? trim($data['email']) : null;

        return parent::getCredentialsFromFormData($data);
    }

    /**
     * Доступ к панели: сначала проверка роли (canAccessPanel), затем —
     * полное (регистрозависимое) совпадение введённого email с email записи.
     */
    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        if (! parent::isUserAllowedToAccessPanel($user)) {
            return false;
        }

        return $user instanceof User
            && $this->submittedEmail !== null
            && $this->submittedEmail === $user->email;
    }
}
