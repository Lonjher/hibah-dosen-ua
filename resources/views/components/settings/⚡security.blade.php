<?php

use App\Concerns\PasswordValidationRules;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

new class extends Component
{
    use PasswordValidationRules;

    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => $this->currentPasswordRules(),
                'password' => $this->passwordRules(),
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');
            throw $e;
        }

        Auth::user()->update([
            'password' => $validated['password'],
            'raw_password' => $this->password,
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        Flux::toast(variant: 'success', text: __('Password updated.'));
    }
};
?>

<div class="overflow-hidden rounded-3xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-950 shadow-sm">
    <div class="flex items-center gap-2.5 border-b border-slate-100 dark:border-zinc-800/70 px-4 sm:px-5 py-3">
        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-violet-100 dark:bg-violet-900/40">
            <svg class="h-3.5 w-3.5 text-violet-700 dark:text-violet-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
            </svg>
        </div>
        <div>
            <h3 class="text-xs font-semibold text-slate-800 dark:text-zinc-100">{{ __('Change Password') }}</h3>
            <p class="text-[10px] text-slate-500 dark:text-zinc-400">{{ __('Use a unique and long password to keep your account safe.') }}</p>
        </div>
    </div>

    <form wire:submit="updatePassword" class="p-4 sm:p-5">
        <div class="space-y-4 max-w-lg">
            <x-input wire:model="current_password" name="current_password" id="current_password" :label="__('Recent Password')" type="password" icon="lock-closed" required autocomplete="current-password" :hint="__('Masukkan password Anda saat ini untuk konfirmasi.')" />
            <x-input wire:model="password" name="password" id="password" :label="__('New Password')" type="password" icon="key" required autocomplete="new-password" passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}" />
            <x-input wire:model="password_confirmation" name="password_confirmation" id="password_confirmation" :label="__('Password Confirmation')" type="password" icon="shield-check" required autocomplete="new-password" passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}" />
        </div>

        <div class="mt-5 flex justify-end border-t border-slate-100 dark:border-zinc-800/70 pt-4 max-w-lg">
            <flux:button variant="primary" type="submit" size="sm" wire:loading.attr="disabled" wire:target="updatePassword">
                <span wire:loading.remove wire:target="updatePassword">{{ __('Submit') }}</span>
                <span wire:loading wire:target="updatePassword">{{ __('Saving...') }}</span>
            </flux:button>
        </div>
    </form>
</div>
