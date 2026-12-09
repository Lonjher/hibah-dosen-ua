<?php

use App\Livewire\Forms\UserForm;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public UserForm $form;

    public function mount(): void
    {
        $this->form->setUser(Auth::user());
    }

    public function updateProfileInformation(): void
    {
        $user = Auth::user();
        $oldEmail = $user->email;

        $this->form->update();
        $user = $user->fresh();

        if ($user->email !== $oldEmail) {
            $user->email_verified_at = null;
            $user->save();
        }

        $this->form->setUser($user);

        // Beritahu parent untuk refresh header (nama/email/status verifikasi)
        $this->dispatch('user-updated');

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }
};
?>

<div class="overflow-hidden rounded-3xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-950 shadow-sm">
    <div class="flex items-center gap-2.5 border-b border-slate-100 dark:border-zinc-800/70 px-4 sm:px-5 py-3">
        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-violet-100 dark:bg-violet-900/40">
            <svg class="h-3.5 w-3.5 text-violet-700 dark:text-violet-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
            </svg>
        </div>
        <div>
            <h3 class="text-xs font-semibold text-slate-800 dark:text-zinc-100">{{ __('Personal Information') }}</h3>
            <p class="text-[10px] text-slate-500 dark:text-zinc-400">{{ __('Update your personal details and contact information') }}</p>
        </div>
    </div>

    <form wire:submit="updateProfileInformation" class="p-4 sm:p-5 space-y-4">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-input wire:model="form.full_name" name="full_name" id="full_name" :label="__('Full Name')" type="text" required autofocus autocomplete="name" icon="user" />
            <x-input wire:model.live="form.email" name="email" id="email" :label="__('Email')" type="email" required autocomplete="email" icon="envelope" />
            <x-input wire:model="form.nidn" name="nidn" id="nidn" :label="__('NIDN')" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="10" placeholder="{{ __('National Lecturer Identification Number') }}" autocomplete="off" icon="identification" />
            <x-input wire:model="form.birthday" name="birthday" id="birthday" :label="__('Birthday')" type="date" required icon="calendar" />

            <flux:select wire:model="form.gender" :label="__('Gender')" required size="lg" icon="user-circle">
                <flux:select.option value="">{{ __('Select Gender') }}</flux:select.option>
                <flux:select.option value="laki-laki">{{ __('Male') }}</flux:select.option>
                <flux:select.option value="perempuan">{{ __('Female') }}</flux:select.option>
            </flux:select>

            <x-input wire:model="form.phone_number" name="phone_number" id="phone_number" :label="__('Phone Number')" type="text" autocomplete="tel" icon="phone" />

            <div class="sm:col-span-2">
                <x-textarea wire:model="form.address" label="Address" required rows="5" placeholder="Street, City, Province..." class="rounded-2xl resize-none" />
            </div>
        </div>

        <div class="flex justify-end border-t border-slate-100 dark:border-zinc-800/70 pt-4">
            <flux:button variant="primary" type="submit" size="sm" wire:loading.attr="disabled" wire:target="updateProfileInformation">
                <span wire:loading.remove wire:target="updateProfileInformation">{{ __('Submit') }}</span>
                <span wire:loading wire:target="updateProfileInformation">{{ __('Saving...') }}</span>
            </flux:button>
        </div>
    </form>
</div>
