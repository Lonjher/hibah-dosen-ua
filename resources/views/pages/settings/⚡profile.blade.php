<?php

use App\Concerns\PasswordValidationRules;
use App\Livewire\Forms\UserAcademicProfileForm;
use App\Livewire\Forms\UserForm;
use Flux\Flux;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new #[Title('Profile settings')] class extends Component
{
    use PasswordValidationRules;
    use WithFileUploads;

    /* ── Form object (personal info) ── */
    public UserForm $form;

    /* ── Form object (academic profile) ── */
    public UserAcademicProfileForm $academicForm;

    /* ── Avatar ── */
    public ?TemporaryUploadedFile $avatar = null;

    public ?string $existingAvatarUrl = null;

    /* ── Password (terpisah, karena butuh current_password) ── */
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    /* ── Email code verification ── */
    public bool $showVerificationModal = false;

    public string $verification_code = '';

    /* ── Verification state tracking ── */
    public bool $wasUnverified = false;

    /* ── Tab aktif ── */
    public string $activeTab = 'personal';

    public function mount(): void
    {
        $user = Auth::user();

        $this->form->setUser($user);

        // Load atau siapkan academic profile form
        $profile = $user->userAcademicProfile;

        if ($profile) {
            $this->academicForm->setProfile($profile);
        } else {
            $this->academicForm->user_id = $user->id;
        }

        $this->existingAvatarUrl = $user->avatar ? asset('storage/'.$user->avatar) : null;
        $this->wasUnverified = $this->hasUnverifiedEmail;
    }

    public function updateProfileInformation(): void
    {
        $user = Auth::user();
        $oldEmail = $user->email;

        // Avatar divalidasi terpisah (bukan bagian dari UserForm)
        if ($this->avatar) {
            $this->validate(
                [
                    'avatar' => ['nullable', 'image', 'max:2048'],
                ],
                [
                    'avatar.image' => 'File must be an image.',
                    'avatar.max' => 'The image must be 2MB in maximun size.',
                ],
            );
        }
        // Validasi + simpan via UserForm (menggunakan rules & messages dari form)
        $this->form->update();
        $user = $user->fresh();
        // Reset verifikasi email kalau email berubah
        if ($user->email !== $oldEmail) {
            $user->email_verified_at = null;
            $user->save();
        }
        // Handle upload avatar
        if ($this->avatar) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = $this->avatar->store('avatars', 'public');
            $user->save();
        }
        // Re-load form dengan data user yang fresh (form->update() sudah reset state)
        $this->form->setUser($user);
        $this->avatar = null;
        $this->existingAvatarUrl = $user->avatar ? asset('storage/'.$user->avatar) : null;
        $this->dispatch('avatar-updated');
        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    public function updateAcademicProfile(): void
    {
        $user = Auth::user();
        $this->academicForm->user_id = $user->id;

        $existing = $user->userAcademicProfile()->first();

        if ($existing) {
            if (! $this->academicForm->profile) {
                $this->academicForm->profile = $existing;
            }
            $this->academicForm->update();
        } else {
            $this->academicForm->create();
        }

        // Sinkronisasi UI setelah data benar-benar tersimpan
        $user->refresh();
        $user->load('userAcademicProfile');

        if ($user->userAcademicProfile) {
            $this->academicForm->setProfile($user->userAcademicProfile);
        }

        Flux::toast(variant: 'success', text: __('Academic profile saved.'));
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

    /**
     * Buka modal & kirim kode verifikasi.
     */
    public function openVerificationModal(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $this->sendVerificationCode();

        $this->verification_code = '';
        $this->resetErrorBag('verification_code');
        $this->showVerificationModal = true;
    }

    /**
     * Kirim ulang kode (dari dalam modal).
     */
    public function resendVerificationCode(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            return;
        }

        $this->sendVerificationCode();
    }

    #[On('email-verified')]
    public function onEmailVerified(): void
    {
        $this->wasUnverified = false;
        unset($this->hasUnverifiedEmail);
    }

    /**
     * Verifikasi kode yang diinput user.
     */
    public function verifyEmailCode(): void
    {
        $this->validate(
            [
                'verification_code' => ['required', 'string', 'digits:6'],
            ],
            [
                'verification_code.required' => 'Kode verifikasi wajib diisi.',
                'verification_code.digits' => 'Kode verifikasi harus 6 digit angka.',
            ],
        );

        $user = Auth::user();

        if (! $user->verifyEmailWithCode($this->verification_code)) {
            $this->addError('verification_code', 'Kode verifikasi tidak valid atau sudah kedaluwarsa.');

            return;
        }

        $this->showVerificationModal = false;
        $this->verification_code = '';
        $this->wasUnverified = false;

        unset($this->hasUnverifiedEmail);

        Flux::toast(variant: 'success', text: __('Email berhasil diverifikasi.'));
    }

    /**
     * Tutup modal.
     */
    public function closeVerificationModal(): void
    {
        $this->showVerificationModal = false;
        $this->verification_code = '';
        $this->resetErrorBag('verification_code');
    }

    /**
     * Cek apakah email sudah terverifikasi (dipanggil via wire:poll).
     */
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
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function userInitials(): string
    {
        $name = $this->form->full_name ?: 'U';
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
}; ?>

<section class="w-full" @if ($this->hasUnverifiedEmail) wire:poll.15s="checkEmailVerification" @endif>
    <x-pages::settings.layout>
        <div class="m-4 space-y-4 text-xs">
            <div class="overflow-hidden rounded-full border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-950 shadow-sm">
                {{-- Banner --}}
                <div class="banner-animated relative h-20 sm:h-24 overflow-hidden">

                    {{-- ── Animated blobs (light: pastel; dark: muted) ── --}}
                    <div
                        class="banner-blob-1 absolute -top-8 -left-8 h-32 w-32 sm:h-40 sm:w-40
                        rounded-full blur-3xl
                        bg-violet-300/50 dark:bg-violet-600/30">
                    </div>
                    <div
                        class="banner-blob-2 absolute -bottom-10 -right-6 h-32 w-32 sm:h-40 sm:w-40
                        rounded-full blur-3xl
                        bg-teal-300/50 dark:bg-teal-600/25">
                    </div>
                    <div class="banner-blob-1 absolute top-1/2 left-1/2 h-24 w-24 sm:h-32 sm:w-32
                            -translate-x-1/2 -translate-y-1/2
                            rounded-full blur-3xl
                            bg-blue-300/40 dark:bg-blue-700/25"
                        style="animation-delay: -3s;">
                    </div>

                    {{-- ── Texture layers ── --}}
                    <div class="banner-texture-dots     absolute inset-0 pointer-events-none"></div>
                    <div class="banner-texture-noise    absolute inset-0 pointer-events-none"></div>
                    <div class="banner-texture-vignette absolute inset-0 pointer-events-none"></div>

                    {{-- ── Radial highlights ── --}}
                    <div class="absolute inset-0 pointer-events-none opacity-30 dark:opacity-15"
                        style="background-image:
                            radial-gradient(circle at 20% 30%, rgba(255,255,255,0.7) 0, transparent 45%),
                            radial-gradient(circle at 80% 70%, rgba(255,255,255,0.5) 0, transparent 40%);">
                    </div>

                    {{-- ── Shine sweep ── --}}
                    <div class="banner-shine absolute inset-y-0 w-1/3 pointer-events-none"></div>

                    {{-- ── Border bawah halus ── --}}
                    <div
                        class="absolute bottom-0 inset-x-0 h-px
                            bg-gradient-to-r from-transparent via-white/40 to-transparent
                            dark:via-white/15">
                    </div>
                </div>

                {{-- Avatar + Info --}}
                <div class="relative px-4 sm:px-5 pb-4">
                    <div class="flex flex-col items-center gap-3 sm:flex-row sm:items-end sm:gap-4">

                        {{-- Avatar --}}
                        <div class="-mt-10 shrink-0 sm:-mt-12">
                            <div x-data="{
                                previewUrl: null,
                                fileName: '',
                                existingUrl: @js($existingAvatarUrl),
                                handleFile(e) {
                                    const file = e.target.files[0];
                                    if (!file) {
                                        this.previewUrl = null;
                                        this.fileName = '';
                                        return;
                                    }
                                    this.fileName = file.name;
                                    const reader = new FileReader();
                                    reader.onload = ev => { this.previewUrl = ev.target.result; };
                                    reader.readAsDataURL(file);
                                },
                                get currentImage() { return this.previewUrl || this.existingUrl; }
                            }" x-init="$watch('$wire.existingAvatarUrl', value => {
                                existingUrl = value;
                                previewUrl = null;
                                fileName = '';
                            });"
                                @avatar-updated.window="
                                    existingUrl = @js($existingAvatarUrl);
                                    previewUrl  = null;
                                    fileName    = '';
                                ">
                                <div class="group relative">
                                    {{-- Preview --}}
                                    <template x-if="currentImage">
                                        <img :src="currentImage" alt="{{ $form->full_name }}"
                                            x-on:error="existingUrl = null"
                                            class="h-20 w-20 sm:h-24 sm:w-24 rounded-full object-cover
                                                border-white dark:border-zinc-950
                                                   shadow-lg ring-1 ring-slate-200 dark:ring-zinc-800" />
                                    </template>

                                    {{-- Initials fallback --}}
                                    <template x-if="!currentImage">
                                        <div
                                            class="flex h-20 w-20 sm:h-24 sm:w-24 items-center justify-center
                                                    rounded-full border-white dark:border-zinc-950
                                                    bg-gradient-to-br from-violet-500 to-indigo-600
                                                    text-xl sm:text-2xl font-bold text-white
                                                    shadow-lg ring-1 ring-slate-200 dark:ring-zinc-800">
                                            {{ $this->userInitials }}
                                        </div>
                                    </template>

                                    @if ($activeTab === "personal")
                                        {{-- Hover overlay --}}
                                        <label for="avatar-upload"
                                            class="absolute inset-0 flex cursor-pointer items-center justify-center
                                                rounded-full bg-black/50 opacity-0 transition-opacity
                                                group-hover:opacity-100">
                                            <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor"
                                                stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z" />
                                            </svg>
                                        </label>
                                        <input x-ref="fileInput" wire:model.live="avatar" type="file" accept="image/*"
                                            class="hidden" id="avatar-upload" x-on:change="handleFile($event)" />
                                    @endif
                                </div>

                                {{-- Loading --}}
                                <div wire:loading wire:target="avatar"
                                    class="mt-1.5 flex items-center justify-center gap-1
                                           text-[10px] text-violet-600 dark:text-violet-400">
                                    <svg class="h-3 w-3 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10"
                                            stroke="currentColor" stroke-width="4"></circle>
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
                                {{ $form->full_name ?: __('User') }}
                            </h3>
                            <div class="mt-0.5 flex items-center justify-center gap-1.5 text-[11px]
                                    text-slate-500 dark:text-zinc-400
                                    sm:justify-start min-w-0">
                            <span class="truncate">{{ $form->email ?: '—' }}</span>

                            @if ($form->nidn)
                                <span class="shrink-0 w-0.5 h-0.5 rounded-full bg-current opacity-50"></span>
                                <span class="shrink-0 text-slate-600 dark:text-zinc-300 text-[10px]">
                                    NIDN&nbsp;{{ $form->nidn }}
                                </span>
                            @endif
                        </div>
                            <p class="mt-0.5 text-[10px] text-slate-400 dark:text-zinc-500">
                                {{ __('Join since :month', ['month' => $this->memberSince]) }}
                            </p>

                            <div class="mt-1.5 flex flex-wrap items-center justify-center sm:justify-start gap-1.5">
                                @if ($this->hasUnverifiedEmail)
                                    <span
                                        class="inline-flex items-center gap-1 text-[10px] font-medium
                                                 px-1.5 py-0.5 rounded-full
                                                 bg-amber-100 text-amber-700
                                                 dark:bg-amber-900/40 dark:text-amber-300">
                                        <svg class="w-2.5 h-2.5" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd"
                                                d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 6a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 6Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"
                                                clip-rule="evenodd" />
                                        </svg>
                                        {{ __('Unverified') }}
                                    </span>
                                @else
                                    <span
                                        class="inline-flex items-center gap-1 text-[10px] font-medium
                                                 px-1.5 py-0.5 rounded-full
                                                 bg-emerald-100 text-emerald-700
                                                 dark:bg-emerald-900/40 dark:text-emerald-300">
                                        <svg class="w-2.5 h-2.5" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd"
                                                d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z"
                                                clip-rule="evenodd" />
                                        </svg>
                                        {{ __('Verified') }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        @if ($activeTab === 'personal')
                            {{-- Action buttons --}}
                            <div class="flex items-center gap-1.5 sm:pb-1">
                                <label for="avatar-upload"
                                    class="inline-flex cursor-pointer items-center gap-1
                                        rounded-full border border-slate-200 dark:border-zinc-800
                                        bg-white dark:bg-zinc-900
                                        px-2.5 py-1 text-[10px] font-medium
                                        text-slate-700 dark:text-zinc-300
                                        hover:bg-slate-50 dark:hover:bg-zinc-800 transition">
                                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z" />
                                    </svg>
                                    {{ $existingAvatarUrl ? __('Change') : __('Upload') }}
                                </label>

                                @if ($existingAvatarUrl)
                                    <button type="button" wire:click="removeAvatar"
                                        wire:confirm="{{ __('Hapus avatar?') }}"
                                        class="inline-flex cursor-pointer items-center gap-1
                                            rounded-full border border-red-200 dark:border-red-900/50
                                            bg-white dark:bg-zinc-900
                                            px-2.5 py-1 text-[10px] font-medium
                                            text-red-600 dark:text-red-400
                                            hover:bg-red-50 dark:hover:bg-red-950/30 transition">
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                        </svg>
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
                <div class="sm:col-span-2">
                    <div
                        class="rounded-xl shadow-sm border border-amber-200 dark:border-amber-900/50
                                            bg-amber-50 dark:bg-amber-950/30 px-3 py-2.5">
                        <div class="flex items-start gap-2.5">
                            <div
                                class="shrink-0 w-6 h-6 rounded-md
                                                    bg-amber-100 dark:bg-amber-900/50
                                                    flex items-center justify-center">
                                <svg class="w-3.5 h-3.5 text-amber-600 dark:text-amber-400" fill="none"
                                    stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-[11px] font-semibold text-amber-800 dark:text-amber-300">
                                    {{ __('Email has not been verified') }}
                                </p>
                                <p class="mt-0.5 text-[10px] text-amber-700 dark:text-amber-400">
                                    {{ __('Please verify your email to secure your account!') }}
                                </p>
                                <button type="button"
                                    onclick="window.dispatchEvent(new CustomEvent('open-email-verification-modal'))"
                                    class="mt-1.5 text-[10px] font-medium underline
                                        text-amber-800 hover:text-amber-900
                                        dark:text-amber-300 dark:hover:text-amber-200">
                                    {{ __('Verifikasi Email Sekarang') }}
                                </button>

                                @if (session('status') === 'verification-link-sent')
                                    <p class="mt-1.5 text-[10px] font-medium text-emerald-600 dark:text-emerald-400">
                                        {{ __('A new verification link has been sent to your account!') }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Navigation Tabs --}}
            <div class="flex items-center gap-1 overflow-x-auto rounded-full border border-slate-200
                        dark:border-zinc-800 bg-white dark:bg-zinc-950 p-1 shadow-sm">
                @php
                    $tabs = [
                        'personal' => __('Personal'),
                        'password' => __('Password'),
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
                            <span class="absolute top-1 right-1 size-1.5 rounded-full
                                        bg-amber-400 dark:bg-amber-300
                                        ring-2 ring-white dark:ring-zinc-950"></span>
                        @endif
                    </button>
                @endforeach
            </div>

            {{-- Personal Information --}}
            @if ($activeTab === 'personal')
                <div
                    class="overflow-hidden rounded-full border border-slate-200 dark:border-zinc-800
                            bg-white dark:bg-zinc-950 shadow-sm">

                    <div
                        class="flex items-center gap-2.5 border-b border-slate-100 dark:border-zinc-800/70 px-4 sm:px-5 py-3">
                        <div
                            class="flex h-7 w-7 items-center justify-center rounded-lg
                                    bg-violet-100 dark:bg-violet-900/40">
                            <svg class="h-3.5 w-3.5 text-violet-700 dark:text-violet-400" fill="none"
                                stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-semibold text-slate-800 dark:text-zinc-100">
                                {{ __('Personal Information') }}
                            </h3>
                            <p class="text-[10px] text-slate-500 dark:text-zinc-400">
                                {{ __('Update your personal details and contact information') }}
                            </p>
                        </div>
                    </div>

                    <form wire:submit="updateProfileInformation" class="p-4 sm:p-5 space-y-4">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            {{-- Full name --}}
                            <x-input wire:model="form.full_name" name="full_name" id="full_name"
                                :label="__('Full Name')" type="text" required
                                autofocus autocomplete="name" icon="user" />

                            {{-- Email --}}
                            <x-input wire:model.live="form.email" name="email" id="email"
                                :label="__('Email')" type="email" required
                                autocomplete="email" icon="envelope" />

                            {{-- NIDN --}}
                            <x-input wire:model="form.nidn" name="nidn" id="nidn"
                                :label="__('NIDN')" type="text"
                                inputmode="numeric" pattern="[0-9]*" maxlength="10"
                                placeholder="{{ __('National Lecturer Identification Number') }}"
                                autocomplete="off" icon="identification" />

                            {{-- Birthday --}}
                            <x-input wire:model="form.birthday" name="birthday" id="birthday"
                                :label="__('Birthday')" type="date" required
                                icon="calendar" />

                            {{-- Gender --}}
                            <flux:select wire:model="form.gender" :label="__('Gender')" required size="lg" icon="user-circle">
                                <flux:select.option value="">{{ __('Select Gender') }}</flux:select.option>
                                <flux:select.option value="laki-laki">{{ __('Male') }}</flux:select.option>
                                <flux:select.option value="perempuan">{{ __('Female') }}</flux:select.option>
                            </flux:select>

                            {{-- Phone --}}
                            <div>
                                <x-input wire:model="form.phone_number" name="phone_number" id="phone_number"
                                    :label="__('Phone Number')" type="text"
                                    autocomplete="tel" icon="phone" />
                            </div>

                            {{-- Address (full width) --}}
                            <div class="sm:col-span-2">
                                <x-textarea
                                    wire:model="form.address"
                                    label="Address"
                                    required
                                    rows="5"
                                    placeholder="Street, City, Province..."
                                    class="rounded-2xl resize-none" />
                            </div>
                        </div>

                        <div class="flex justify-end border-t border-slate-100 dark:border-zinc-800/70 pt-4">
                            <flux:button variant="primary" type="submit" size="sm"
                                data-test="update-profile-button" wire:loading.attr="disabled"
                                wire:target="updateProfileInformation">
                                <span wire:loading.remove wire:target="updateProfileInformation">
                                    {{ __('Submit') }}
                                </span>
                                <span wire:loading wire:target="updateProfileInformation">
                                    {{ __('Saving...') }}
                                </span>
                            </flux:button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Password Form --}}
            @if ($activeTab === 'password')
                <div
                    class="overflow-hidden rounded-full border border-slate-200 dark:border-zinc-800
                            bg-white dark:bg-zinc-950 shadow-sm">

                    <div
                        class="flex items-center gap-2.5 border-b border-slate-100 dark:border-zinc-800/70 px-4 sm:px-5 py-3">
                        <div
                            class="flex h-7 w-7 items-center justify-center rounded-lg
                                    bg-violet-100 dark:bg-violet-900/40">
                            <svg class="h-3.5 w-3.5 text-violet-700 dark:text-violet-400" fill="none"
                                stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-semibold text-slate-800 dark:text-zinc-100">
                                {{ __('Change Password') }}
                            </h3>
                            <p class="text-[10px] text-slate-500 dark:text-zinc-400">
                                {{ __('Use unique and long password to keep your account save.') }}
                            </p>
                        </div>
                    </div>

                    <form wire:submit="updatePassword" class="p-4 sm:p-5">
                        <div class="space-y-4 max-w-lg">
                            <x-input
                                wire:model="current_password"
                                name="current_password"
                                id="current_password"
                                :label="__('Recent Password')"
                                type="password"
                                icon="lock-closed"
                                required
                                autocomplete="current-password"
                                :hint="__('Masukkan password Anda saat ini untuk konfirmasi.')" />

                            <x-input
                                wire:model="password"
                                name="password"
                                id="password"
                                :label="__('New Password')"
                                type="password"
                                icon="key"
                                required
                                autocomplete="new-password"
                                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}" />

                            <x-input
                                wire:model="password_confirmation"
                                name="password_confirmation"
                                id="password_confirmation"
                                :label="__('Password Confirmation')"
                                type="password"
                                icon="shield-check"
                                required
                                autocomplete="new-password"
                                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}" />
                        </div>

                        <div class="mt-5 flex justify-end border-t border-slate-100 dark:border-zinc-800/70 pt-4 max-w-lg">
                            <flux:button variant="primary" type="submit" size="sm"
                                data-test="update-password-button" wire:loading.attr="disabled"
                                wire:target="updatePassword">
                                <span wire:loading.remove wire:target="updatePassword">
                                    {{ __('Submit') }}
                                </span>
                                <span wire:loading wire:target="updatePassword">
                                    {{ __('Saving...') }}
                                </span>
                            </flux:button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Academic Profile --}}
            @if ($activeTab === 'academic')
                <div
                    class="overflow-hidden rounded-full border border-slate-200 dark:border-zinc-800
                            bg-white dark:bg-zinc-950 shadow-sm">

                    <div
                        class="flex items-center gap-2.5 border-b border-slate-100 dark:border-zinc-800/70 px-4 sm:px-5 py-3">
                        <div
                            class="flex h-7 w-7 items-center justify-center rounded-lg
                                    bg-violet-100 dark:bg-violet-900/40">
                            <svg class="h-3.5 w-3.5 text-violet-700 dark:text-violet-400" fill="none"
                                stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-semibold text-slate-800 dark:text-zinc-100">
                                {{ __('Academic Profile') }}
                            </h3>
                            <p class="text-[10px] text-slate-500 dark:text-zinc-400">
                                {{ __('Add your academic titles, department, and researcher identifiers') }}
                            </p>
                        </div>
                    </div>

                    <form wire:submit="updateAcademicProfile" class="p-4 sm:p-5 space-y-4">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            {{-- Prefix Title --}}
                            <x-input wire:model.live="academicForm.prefix_title" name="prefix_title" id="prefix_title"
                                :label="__('Prefix Title')" type="text"
                                placeholder="{{ __('e.g. Dr., Prof.') }}" icon="academic-cap" />

                            {{-- Suffix Title --}}
                            <x-input wire:model.live="academicForm.suffix_title" name="suffix_title" id="suffix_title"
                                :label="__('Suffix Title')" type="text"
                                placeholder="{{ __('e.g. M.Kom., Ph.D.') }}" icon="academic-cap" />

                            {{-- Department --}}
                            <x-input wire:model.live="academicForm.department" name="department" id="department"
                                :label="__('Department')" type="text"
                                placeholder="{{ __('e.g. Informatics') }}" icon="building-office" />

                            {{-- Faculty --}}
                            <x-input wire:model.live="academicForm.faculty" name="faculty" id="faculty"
                                :label="__('Faculty')" type="text"
                                placeholder="{{ __('e.g. Faculty of Computer Science') }}" icon="building-library" />

                            {{-- Expertise (full width) --}}
                            <div class="sm:col-span-2">
                                <x-input wire:model.live="academicForm.expertise" name="expertise" id="expertise"
                                    :label="__('Expertise')" type="text"
                                    placeholder="{{ __('e.g. Machine Learning; Data Mining') }}" icon="light-bulb" />
                                <p class="mt-1 text-[10px] text-orange-500 dark:text-orange-400">
                                    {{ __('Use a semicolon (;) to separate each expertise.') }}
                                </p>
                            </div>

                            {{-- Scopus ID --}}
                            <x-input wire:model.live="academicForm.scopus_id" name="scopus_id" id="scopus_id"
                                :label="__('Scopus ID')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="identification" />

                            {{-- Sinta ID --}}
                            <x-input wire:model.live="academicForm.sinta_id" name="sinta_id" id="sinta_id"
                                :label="__('Sinta ID')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="identification" />

                            {{-- Research Gate --}}
                            <x-input wire:model.live="academicForm.research_gate" name="research_gate" id="research_gate"
                                :label="__('ResearchGate')" type="text"
                                placeholder="{{ __('Profile URL or ID') }}" icon="link" />

                            {{-- LinkedIn --}}
                            <x-input wire:model.live="academicForm.linked_in" name="linked_in" id="linked_in"
                                :label="__('LinkedIn')" type="text"
                                placeholder="{{ __('Profile URL or ID') }}" icon="link" />

                            {{-- Researcher ID --}}
                            <x-input wire:model.live="academicForm.researcher_id" name="researcher_id" id="researcher_id"
                                :label="__('Researcher ID')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="identification" />

                            {{-- Google Scholar --}}
                            <x-input wire:model.live="academicForm.google_scholar_id" name="google_scholar_id" id="google_scholar_id"
                                :label="__('Google Scholar ID')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="identification" />

                            {{-- ORCID --}}
                            <x-input wire:model.live="academicForm.orchid_id" name="orchid_id" id="orchid_id"
                                :label="__('ORCID ID')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="identification" />

                            {{-- Academia.edu --}}
                            <x-input wire:model.live="academicForm.academia_edu_id" name="academia_edu_id" id="academia_edu_id"
                                :label="__('Academia.edu ID')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="identification" />

                            {{-- Publons --}}
                            <x-input wire:model.live="academicForm.publon_id" name="publon_id" id="publon_id"
                                :label="__('Publons ID')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="identification" />

                            {{-- Garuda --}}
                            <x-input wire:model.live="academicForm.garuda_id" name="garuda_id" id="garuda_id"
                                :label="__('Garuda ID')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="identification" />
                        </div>

                        <div class="flex justify-end border-t border-slate-100 dark:border-zinc-800/70 pt-4">
                            <flux:button variant="primary" type="submit" size="sm"
                                data-test="update-academic-profile-button" wire:loading.attr="disabled"
                                wire:target="updateAcademicProfile">
                                <span wire:loading.remove wire:target="updateAcademicProfile">
                                    {{ __('Submit') }}
                                </span>
                                <span wire:loading wire:target="updateAcademicProfile">
                                    {{ __('Saving...') }}
                                </span>
                            </flux:button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
        <livewire:email-verification-modal />
    </x-pages::settings.layout>
</section>
