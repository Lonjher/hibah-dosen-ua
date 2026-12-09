<?php

use Flux\Flux;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new #[Title('Profile settings')] class extends Component
{
    use WithFileUploads;

    public ?TemporaryUploadedFile $avatar = null;

    public ?string $existingAvatarUrl = null;

    public bool $wasUnverified = false;

    #[Url(as: 'tab', except: 'personal')]
    public string $activeTab = 'personal';

    public function mount(): void
    {
        $user = Auth::user();
        $this->existingAvatarUrl = $user->avatar ? asset('storage/'.$user->avatar) : null;
        $this->wasUnverified = $this->hasUnverifiedEmail;
    }

    /** Auto-save avatar begitu file dipilih (via wire:model.live) */
    public function updatedAvatar(): void
    {
        $this->validate(
            ['avatar' => ['nullable', 'image', 'max:2048']],
            [
                'avatar.image' => 'File must be an image.',
                'avatar.max' => 'The image must be 2MB in maximum size.',
            ],
        );

        if (! $this->avatar) {
            return;
        }

        $user = Auth::user();

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->avatar = $this->avatar->store('avatars', 'public');
        $user->save();

        $this->avatar = null;
        $this->existingAvatarUrl = asset('storage/'.$user->avatar);

        $this->dispatch('avatar-updated');
        Flux::toast(variant: 'success', text: __('Avatar updated.'));
    }

    public function removeAvatar(): void
    {
        $user = Auth::user();

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->update(['avatar' => null]);

        $this->avatar = null;
        $this->existingAvatarUrl = null;

        $this->dispatch('avatar-updated');
        Flux::toast(variant: 'success', text: __('Avatar removed.'));
    }

    /** Dipanggil child setelah menyimpan data supaya header ter-refresh */
    #[On('user-updated')]
    public function refreshUser(): void
    {
        unset(
            $this->hasUnverifiedEmail,
            $this->hasAcademicProfile,
            $this->userInitials,
            $this->memberSince,
        );
        $this->wasUnverified = $this->hasUnverifiedEmail;
    }

    #[On('email-verified')]
    public function onEmailVerified(): void
    {
        $this->wasUnverified = false;
        unset($this->hasUnverifiedEmail);
    }

    public function checkEmailVerification(): void
    {
        $user = Auth::user()->fresh();

        if ($this->wasUnverified && $user->hasVerifiedEmail()) {
            $this->wasUnverified = false;
            Flux::toast(variant: 'success', text: __('Email berhasil diverifikasi.'));
        }

        unset($this->hasUnverifiedEmail);
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        $user = Auth::user()->fresh();

        return $user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail();
    }

    #[Computed]
    public function userInitials(): string
    {
        $name = Auth::user()->fresh()->full_name ?: 'U';
        $parts = preg_split('/\s+/', trim($name));

        if (count($parts) >= 2) {
            return strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[1], 0, 1));
        }

        return strtoupper(mb_substr($name, 0, 2));
    }

    #[Computed]
    public function memberSince(): string
    {
        return Auth::user()->created_at?->translatedFormat('F Y') ?? '—';
    }

    #[Computed]
    public function hasAcademicProfile(): bool
    {
        return Auth::user()->userAcademicProfile()->exists();
    }

    public function with(): array
    {
        return ['user' => Auth::user()->fresh()];
    }
};
?>

<section class="w-full" @if ($this->hasUnverifiedEmail) wire:poll.15s="checkEmailVerification" @endif>
    <x-pages::settings.layout>
        <div class="m-4 space-y-4 text-xs">

            {{-- Banner + Avatar + Info --}}
            <div class="overflow-hidden rounded-3xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-950 shadow-sm">
                <div class="banner-animated relative h-20 sm:h-24 overflow-hidden">
                    <div class="banner-blob-1 absolute -top-8 -left-8 h-32 w-32 sm:h-40 sm:w-40 rounded-full blur-3xl bg-violet-300/50 dark:bg-violet-600/30"></div>
                    <div class="banner-blob-2 absolute -bottom-10 -right-6 h-32 w-32 sm:h-40 sm:w-40 rounded-full blur-3xl bg-teal-300/50 dark:bg-teal-600/25"></div>
                    <div class="banner-blob-1 absolute top-1/2 left-1/2 h-24 w-24 sm:h-32 sm:w-32 -translate-x-1/2 -translate-y-1/2 rounded-full blur-3xl bg-blue-300/40 dark:bg-blue-700/25" style="animation-delay: -3s;"></div>
                    <div class="banner-texture-dots absolute inset-0 pointer-events-none"></div>
                    <div class="banner-texture-noise absolute inset-0 pointer-events-none"></div>
                    <div class="banner-texture-vignette absolute inset-0 pointer-events-none"></div>
                    <div class="banner-shine absolute inset-y-0 w-1/3 pointer-events-none"></div>
                    <div class="absolute bottom-0 inset-x-0 h-px bg-gradient-to-r from-transparent via-white/40 to-transparent dark:via-white/15"></div>
                </div>

                <div class="relative px-4 sm:px-5 pb-4">
                    <div class="flex flex-col items-center gap-3 sm:flex-row sm:items-end sm:gap-4">

                        {{-- Avatar --}}
                        <div class="-mt-10 shrink-0 sm:-mt-12">
                            <div x-data="{
                                previewUrl: null,
                                existingUrl: @js($existingAvatarUrl),
                                handleFile(e) {
                                    const file = e.target.files[0];
                                    if (!file) { this.previewUrl = null; return; }
                                    const reader = new FileReader();
                                    reader.onload = ev => { this.previewUrl = ev.target.result; };
                                    reader.readAsDataURL(file);
                                },
                                get currentImage() { return this.previewUrl || this.existingUrl; }
                            }"
                            x-init="$watch('$wire.existingAvatarUrl', value => { existingUrl = value; previewUrl = null; });"
                            @avatar-updated.window="existingUrl = @js($existingAvatarUrl); previewUrl = null;">
                                <div class="group relative">
                                    <template x-if="currentImage">
                                        <img :src="currentImage" alt="{{ $user->full_name }}"
                                             x-on:error="existingUrl = null"
                                             class="h-20 w-20 sm:h-24 sm:w-24 rounded-full object-cover border-white dark:border-zinc-950 shadow-lg ring-1 ring-slate-200 dark:ring-zinc-800" />
                                    </template>
                                    <template x-if="!currentImage">
                                        <div class="flex h-20 w-20 sm:h-24 sm:w-24 items-center justify-center rounded-full border-white dark:border-zinc-950 bg-gradient-to-br from-violet-500 to-indigo-600 text-xl sm:text-2xl font-bold text-white shadow-lg ring-1 ring-slate-200 dark:ring-zinc-800">
                                            {{ $this->userInitials }}
                                        </div>
                                    </template>

                                    @if ($activeTab === 'personal')
                                        <label for="avatar-upload"
                                               class="absolute inset-0 flex cursor-pointer items-center justify-center rounded-full bg-black/50 opacity-0 transition-opacity group-hover:opacity-100">
                                            <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/>
                                            </svg>
                                        </label>
                                        <input wire:model.live="avatar" type="file" accept="image/*" class="hidden" id="avatar-upload" x-on:change="handleFile($event)" />
                                    @endif
                                </div>

                                <div wire:loading wire:target="avatar" class="mt-1.5 flex items-center justify-center gap-1 text-[10px] text-violet-600 dark:text-violet-400">
                                    <svg class="h-3 w-3 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                                    </svg>
                                    {{ __('Mengupload...') }}
                                </div>

                                @error('avatar')
                                    <p class="mt-1 text-center text-[10px] text-red-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Info --}}
                        <div class="flex-1 text-center sm:pb-1 sm:text-left min-w-0">
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-zinc-100 truncate">
                                {{ $user->full_name ?: __('User') }}
                            </h3>
                            <div class="mt-0.5 flex items-center justify-center gap-1.5 text-[11px] text-slate-500 dark:text-zinc-400 sm:justify-start min-w-0">
                                <span class="truncate">{{ $user->email ?: '—' }}</span>
                                @if ($user->nidn)
                                    <span class="shrink-0 w-0.5 h-0.5 rounded-full bg-current opacity-50"></span>
                                    <span class="shrink-0 text-slate-600 dark:text-zinc-300 text-[10px]">NIDN&nbsp;{{ $user->nidn }}</span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-[10px] text-slate-400 dark:text-zinc-500">
                                {{ __('Join since :month', ['month' => $this->memberSince]) }}
                            </p>

                            <div class="mt-1.5 flex flex-wrap items-center justify-center sm:justify-start gap-1.5">
                                @if ($this->hasUnverifiedEmail)
                                    <span class="inline-flex items-center gap-1 text-[10px] font-medium px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">{{ __('Unverified') }}</span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-[10px] font-medium px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">{{ __('Verified') }}</span>
                                @endif
                            </div>
                        </div>

                        @if ($activeTab === 'personal')
                            <div class="flex items-center gap-1.5 sm:pb-1">
                                <label for="avatar-upload"
                                       class="inline-flex cursor-pointer items-center gap-1 rounded-full border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 px-2.5 py-1 text-[10px] font-medium text-slate-700 dark:text-zinc-300 hover:bg-slate-50 dark:hover:bg-zinc-800 transition">
                                    {{ $existingAvatarUrl ? __('Change') : __('Upload') }}
                                </label>
                                @if ($existingAvatarUrl)
                                    <button type="button" wire:click="removeAvatar" wire:confirm="{{ __('Hapus avatar?') }}"
                                            class="inline-flex cursor-pointer items-center gap-1 rounded-full border border-red-200 dark:border-red-900/50 bg-white dark:bg-zinc-900 px-2.5 py-1 text-[10px] font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30 transition">
                                        {{ __('Delete') }}
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Email verification notice --}}
            @if ($this->hasUnverifiedEmail)
                <div class="rounded-xl shadow-sm border border-amber-200 dark:border-amber-900/50 bg-amber-50 dark:bg-amber-950/30 px-3 py-2.5">
                    <div class="flex items-start gap-2.5">
                        <div class="shrink-0 w-6 h-6 rounded-md bg-amber-100 dark:bg-amber-900/50 flex items-center justify-center">
                            <svg class="w-3.5 h-3.5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-[11px] font-semibold text-amber-800 dark:text-amber-300">{{ __('Email has not been verified') }}</p>
                            <p class="mt-0.5 text-[10px] text-amber-700 dark:text-amber-400">{{ __('Please verify your email to secure your account!') }}</p>
                            <button type="button"
                                    onclick="window.dispatchEvent(new CustomEvent('open-email-verification-modal'))"
                                    class="mt-1.5 text-[10px] font-medium underline text-amber-800 hover:text-amber-900 dark:text-amber-300 dark:hover:text-amber-200">
                                {{ __('Verifikasi Email Sekarang') }}
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Navigation Tabs --}}
            <div class="flex items-center gap-1 overflow-x-auto rounded-full border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-950 p-1 shadow-sm">
                @php
                    $tabs = [
                        'personal' => __('Personal'),
                        'password' => __('Security'),
                        'academic' => __('Academic'),
                    ];
                @endphp
                @foreach ($tabs as $key => $label)
                    <button type="button" wire:click="$set('activeTab', '{{ $key }}')"
                        @class([
                            'relative inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-medium transition',
                            'bg-violet-600 text-white shadow-sm' => $activeTab === $key,
                            'text-slate-600 dark:text-zinc-400 hover:bg-slate-100 dark:hover:bg-zinc-800' => $activeTab !== $key,
                        ])>
                        {{ $label }}
                        @if ($key === 'academic' && ! $this->hasAcademicProfile)
                            <span class="absolute top-1 right-1 size-1.5 rounded-full bg-amber-400 dark:bg-amber-300 ring-2 ring-white dark:ring-zinc-950"></span>
                        @endif
                    </button>
                @endforeach
            </div>

            {{-- Child component per tab --}}
            @if ($activeTab === 'personal')
                <livewire:settings.personal-info wire:key="settings-tab-personal" />
            @elseif ($activeTab === 'password')
                <livewire:settings.security wire:key="settings-tab-security" />
            @elseif ($activeTab === 'academic')
                <livewire:settings.academic wire:key="settings-tab-academic" />
            @endif
        </div>

        <livewire:email-verification-modal />
    </x-pages::settings.layout>
</section>
