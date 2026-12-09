<?php

use App\Models\UserAcademicProfile;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts.auth')] #[Title('Experts')] class extends Component {
    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'faculty', except: '')]
    public string $faculty = '';

    #[Url(as: 'dept', except: '')]
    public string $department = '';

    #[Url(as: 'sort', except: 'name')]
    public string $sort = 'name';

    /** Batch size & jumlah yang saat ini ditampilkan */
    public int $perPage = 9;

    public function updatingSearch(): void
    {
        $this->resetBatch();
    }
    public function updatingFaculty(): void
    {
        $this->resetBatch();
    }
    public function updatingDepartment(): void
    {
        $this->resetBatch();
    }
    public function updatingSort(): void
    {
        $this->resetBatch();
    }

    protected function resetBatch(): void
    {
        $this->perPage = 9;

        // Bust computed cache agar hasil filter baru langsung dipakai
        unset($this->experts, $this->hasMore);
    }

    protected function baseQuery()
    {
        return UserAcademicProfile::query()
            ->with('user:id,full_name,nidn,email,avatar,role_id')
            ->whereHas('user')
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($q) use ($term) {
                    $q->where('prefix_title', 'like', $term)
                        ->orWhere('suffix_title', 'like', $term)
                        ->orWhere('expertise', 'like', $term)
                        ->orWhere('department', 'like', $term)
                        ->orWhere('faculty', 'like', $term)
                        ->orWhereHas('user', function ($q) use ($term) {
                            $q->where('full_name', 'like', $term)->orWhere('nidn', 'like', $term);
                        });
                });
            })
            ->when($this->faculty !== '', fn($q) => $q->where('faculty', $this->faculty))
            ->when($this->department !== '', fn($q) => $q->where('department', $this->department))
            ->when($this->sort === 'name', fn($q) => $q->orderBy(\App\Models\User::select('full_name')->whereColumn('users.id', 'user_academic_profiles.user_id')))
            ->when($this->sort === 'newest', fn($q) => $q->latest())
            ->when($this->sort === 'department', fn($q) => $q->orderBy('department'));
    }

    #[Computed]
    public function experts()
    {
        // page=1 eksplisit → abaikan ?page= di URL (kita tidak memakai pagination link)
        return $this->baseQuery()->paginate($this->perPage, ['*'], 'page', 1);
    }

    #[Computed]
    public function hasMore(): bool
    {
        return $this->experts->hasMorePages();
    }

    public function loadMore(): void
    {
        if (! $this->hasMore) {
            return;
        }

        $this->perPage += 9;

        // WAJIB di Livewire 4: bust computed cache agar render berikutnya
        // memakai perPage yang baru.
        unset($this->experts, $this->hasMore);
    }

    #[Computed]
    public function faculties(): array
    {
        return UserAcademicProfile::query()
            ->whereNotNull('faculty')->where('faculty', '!=', '')
            ->distinct()->orderBy('faculty')->pluck('faculty')->all();
    }

    #[Computed]
    public function departments(): array
    {
        return UserAcademicProfile::query()
            ->whereNotNull('department')->where('department', '!=', '')
            ->when($this->faculty !== '', fn($q) => $q->where('faculty', $this->faculty))
            ->distinct()->orderBy('department')->pluck('department')->all();
    }

    #[Computed]
    public function totalExperts(): int
    {
        return UserAcademicProfile::query()->whereHas('user')->count();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'faculty', 'department', 'sort');
        $this->perPage = 9;

        unset($this->experts, $this->hasMore);
    }
}; ?>

<div class="relative min-h-screen flex flex-col bg-stone-50 dark:bg-zinc-950 text-slate-900 dark:text-zinc-100 overflow-hidden"
    x-data="{ scrolled: false }" x-init="window.addEventListener('scroll', () => scrolled = window.scrollY > 10)">

    {{-- ========== ANIMATED GRADIENT BACKGROUND (pakai utility app.css) ========== --}}
    <div
        class="pointer-events-none absolute inset-0 -z-10 opacity-60 dark:opacity-30
                bg-[linear-gradient(45deg,transparent_0%,transparent_40%,rgba(16,185,129,0.08)_50%,transparent_60%,transparent_100%)]
                bg-[length:200%_200%] animate-gradient-diag-1">
    </div>
    <div
        class="pointer-events-none absolute inset-0 -z-10 opacity-60 dark:opacity-30
                bg-[linear-gradient(-45deg,transparent_0%,transparent_40%,rgba(20,184,166,0.08)_50%,transparent_60%,transparent_100%)]
                bg-[length:200%_200%] animate-gradient-diag-2">
    </div>
    <div
        class="pointer-events-none absolute -top-32 -left-32 -z-10 h-[400px] w-[400px] rounded-full
                bg-gradient-to-br from-emerald-200/40 to-teal-200/20 blur-3xl animate-blob
                dark:from-emerald-900/20 dark:to-teal-900/10">
    </div>
    <div class="pointer-events-none absolute -bottom-32 -right-32 -z-10 h-[400px] w-[400px] rounded-full
                bg-gradient-to-bl from-teal-200/30 to-emerald-200/20 blur-3xl animate-blob
                dark:from-teal-900/15 dark:to-emerald-900/10"
        style="animation-delay:-6s;"></div>

    {{-- ==================== HEADER (sticky, ringkas) ==================== --}}
    <header
        class="sticky top-0 z-40 bg-white/70 dark:bg-zinc-950/70 backdrop-blur-xl
                   border-b border-slate-200/60 dark:border-zinc-800/60
                   shadow-[0_1px_8px_rgba(0,0,0,0.04)] transition-shadow duration-300"
        :class="scrolled ? 'shadow-md' : ''">
        <div class="h-14 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3">
            <a href="{{ url('/') }}" wire:navigate class="flex items-center gap-2.5 shrink-0 group">
                <span
                    class="flex h-8 w-8 items-center justify-center rounded-full text-white shadow-md
                             transition-transform duration-300 group-hover:scale-110 group-hover:rotate-[-6deg]">
                    <img src="{{ asset('images/logo.webp') }}" alt="Logo" class="w-5">
                </span>
                <div class="flex flex-col justify-center min-w-0">
                    <span
                        class="font-semibold text-slate-900 dark:text-white text-sm leading-tight tracking-tight truncate">
                        {{ config('app.name', 'Siap Riset') }}
                    </span>
                    <span class="text-[11px] text-slate-500 dark:text-zinc-400 leading-none truncate hidden sm:block">
                        {{ config('app.desc_name', 'Sistem Informasi dan Administrasi Pengabdian dan Riset') }}
                    </span>
                </div>
            </a>
            <div class="flex items-center gap-1.5">
                <button type="button" x-data
                    x-on:click="$flux.appearance = $flux.appearance === 'dark' ? 'light' : 'dark'"
                    :aria-label="$flux.appearance === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
                    class="rounded-full cursor-pointer p-2 text-stone-500 transition-all duration-300
                           hover:bg-stone-100 hover:scale-110 dark:text-zinc-400 dark:hover:bg-zinc-800">
                    <svg x-show="$flux.appearance !== 'dark'" class="h-4 w-4" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                    </svg>
                    <svg x-show="$flux.appearance === 'dark'" class="h-4 w-4" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </button>

                @guest
                    <a href="{{ Route::has('login') ? route('login') : '#' }}" wire:navigate
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full
                               bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium
                               shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-300">
                        {{ __('Sign In') }}
                    </a>
                @endguest
                @auth
                    <a href="{{ Route::has('dashboard') ? route('dashboard') : '#' }}" wire:navigate
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full
                               bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium
                               shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-300">
                        {{ __('Dashboard') }}
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- ==================== MAIN ==================== --}}
    <main class="relative flex-1">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

            {{-- Hero ringkas --}}
            <section class="mb-4">
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2">
                    <div class="min-w-0">
                        <h1
                            class="font-heading font-bold tracking-tight text-xl md:text-2xl text-slate-900 dark:text-white">
                            {{ __('Our Experts') }}
                        </h1>
                        <p class="text-slate-600 dark:text-zinc-300 text-xs leading-relaxed mt-0.5">
                            {{ __('Browse :count researchers and lecturers by faculty, department, and expertise.', ['count' => $this->totalExperts]) }}
                        </p>
                    </div>

                    <a href="{{ route('home') }}"
                        class="inline-flex items-center gap-1.5 self-start sm:self-auto px-3 py-1.5 rounded-full
                               bg-white/80 dark:bg-zinc-900/80 backdrop-blur-md
                               border border-slate-200 dark:border-zinc-800
                               text-slate-700 dark:text-zinc-200 text-[11px] font-medium
                               shadow-sm hover:bg-white hover:text-emerald-700
                               hover:border-emerald-200 dark:hover:border-emerald-700/50
                               transition-all duration-300 hover:-translate-y-0.5 active:translate-y-0">
                        <flux:icon.home class="size-4" />
                        {{ __('Back to Home') }}
                    </a>
                </div>
            </section>

            {{-- Filters --}}
            <section class="mb-4">
                <div
                    class="rounded-2xl bg-white/80 dark:bg-zinc-900/80 backdrop-blur-lg
                            border border-white/90 dark:border-zinc-800 shadow-sm p-2.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                            :placeholder="__('Search name, NIDN, expertise...')" class="sm:col-span-2 lg:col-span-1" />

                        <flux:select wire:model.live="faculty">
                            <flux:select.option value="">{{ __('All Faculties') }}</flux:select.option>
                            @foreach ($this->faculties as $f)
                                <flux:select.option value="{{ $f }}">{{ $f }}
                                </flux:select.option>
                            @endforeach
                        </flux:select>

                        <flux:select wire:model.live="department">
                            <flux:select.option value="">{{ __('All Departments') }}</flux:select.option>
                            @foreach ($this->departments as $d)
                                <flux:select.option value="{{ $d }}">{{ $d }}
                                </flux:select.option>
                            @endforeach
                        </flux:select>

                        <flux:select wire:model.live="sort">
                            <flux:select.option value="name">{{ __('Name (A-Z)') }}</flux:select.option>
                            <flux:select.option value="newest">{{ __('Newest') }}</flux:select.option>
                            <flux:select.option value="department">{{ __('Department') }}</flux:select.option>
                        </flux:select>
                    </div>

                    @if ($search !== '' || $faculty !== '' || $department !== '' || $sort !== 'name')
                        <div class="mt-2 flex items-center gap-2 text-[10.5px] text-slate-500 dark:text-zinc-400">
                            <span>{{ __('Active filters:') }}</span>
                            <flux:button wire:click="resetFilters" variant="subtle" size="xs" icon="x-mark">
                                {{ __('Reset') }}
                            </flux:button>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Grid --}}
            <div class="grid grid-cols-2 md:grid-cols-2 xl:grid-cols-3 gap-2 sm:gap-3">
                @forelse ($this->experts as $expert)
                    @php
                        $user = $expert->user;
                        $fullName = trim(
                            ($expert->prefix_title ? $expert->prefix_title . ' ' : '') .
                                ($user?->full_name ?? '') .
                                ($expert->suffix_title ? ', ' . $expert->suffix_title : ''),
                        );
                        $initials = collect(preg_split('/\s+/', trim($user?->full_name ?? 'U')))
                            ->filter()
                            ->take(2)
                            ->map(fn($p) => mb_substr($p, 0, 1))
                            ->implode('');
                        $avatarUrl = $user?->avatar ? asset('storage/' . $user->avatar) : null;
                    @endphp

                    <article wire:key="expert-{{ $expert->id }}"
                        class="group relative flex flex-col sm:flex-row rounded-xl sm:rounded-2xl overflow-hidden
                            bg-white/70 dark:bg-zinc-900/70 backdrop-blur-lg
                            border border-white/80 dark:border-zinc-800 shadow-sm
                            hover:shadow-xl hover:shadow-emerald-900/10
                            hover:bg-white/95 dark:hover:bg-zinc-900/95
                            hover:border-emerald-200 dark:hover:border-emerald-700/50
                            sm:hover:-translate-y-1 transition-all duration-300
                            animate-list-item">

                        {{-- FOTO --}}
                        <div
                            class="relative w-full sm:w-24 md:w-28 shrink-0
                                    h-20 sm:h-auto overflow-hidden
                                    bg-gradient-to-br from-emerald-500 to-teal-600
                                    flex items-center justify-center">
                            @if ($avatarUrl)
                                <img src="{{ $avatarUrl }}" alt="{{ $fullName }}"
                                    class="absolute inset-0 h-full w-full object-cover
                                        transition-transform duration-500 group-hover:scale-105">
                            @else
                                <span
                                    class="text-white font-bold text-lg sm:text-2xl select-none
                                            transition-transform duration-300 group-hover:scale-110">
                                    {{ strtoupper($initials ?: 'U') }}
                                </span>
                            @endif
                        </div>

                        {{-- INFO --}}
                        <div class="flex-1 min-w-0 p-2 sm:p-3 flex flex-col gap-1 sm:gap-1.5">
                            <div class="min-w-0">
                                <h3
                                    class="font-semibold text-slate-900 dark:text-white
                                        text-[11px] sm:text-[13px] leading-tight truncate">
                                    {{ $fullName ?: __('Unknown') }}
                                </h3>
                                @if ($user?->nidn)
                                    <p
                                        class="text-[9px] sm:text-[10px] text-slate-500 dark:text-zinc-400
                                            mt-0.5 font-mono truncate">
                                        NIDN {{ $user->nidn }}
                                    </p>
                                @endif
                                <p class="text-[9px] sm:text-[10px] truncate">
                                    @if ($expert->department || $expert->faculty)
                                        <span class="text-slate-500 dark:text-zinc-400">
                                            {{ collect([$expert->department, $expert->faculty])->filter()->implode(' · ') }}
                                        </span>
                                    @else
                                        <span
                                            class="skeleton-shimmer inline-block align-middle
                                                    h-2.5 sm:h-3 w-24 sm:w-32
                                                    rounded-full
                                                    bg-slate-200 dark:bg-zinc-800"
                                            aria-label="{{ __('Department & faculty not set') }}"></span>
                                    @endif
                                </p>
                            </div>

                            @if ($expert->expertise)
                                <div class="flex flex-wrap gap-1">
                                    @foreach (array_slice(preg_split('/[,;]+/', $expert->expertise), 0, 2) as $i => $tag)
                                        @php $tag = trim($tag); @endphp
                                        @if ($tag !== '')
                                            <span @class([
                                                'inline-flex items-center px-1.5 py-0.5 rounded-md',
                                                'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                                'text-[8px] sm:text-[9px] font-medium',
                                                'dark:bg-emerald-900/40 dark:text-emerald-300 dark:border-emerald-800',
                                                'hidden sm:inline-flex' => $i > 0,
                                            ])>
                                                {{ $tag }}
                                            </span>
                                        @endif
                                    @endforeach
                                </div>
                            @else
                                <div class="flex flex-wrap gap-1">
                                    <span
                                        class="expert-skeleton inline-block align-middle
                                                h-3 sm:h-3.5
                                                w-32 sm:w-44
                                                rounded-full
                                                bg-slate-200 dark:bg-zinc-800"
                                        aria-label="{{ __('Expertise not set') }}"></span>
                                </div>
                            @endif

                            @php
                                $ids = collect([
                                    'Scopus' => $expert->scopus_id,
                                    'Sinta' => $expert->sinta_id,
                                    'GS' => $expert->google_scholar_id,
                                    'ORCID' => $expert->orchid_id,
                                ])->filter();
                            @endphp

                            <div
                                class="hidden sm:flex flex-wrap gap-1 pt-1.5 border-t border-slate-100 dark:border-zinc-800">
                                @if ($ids->isNotEmpty())
                                    @foreach ($ids as $label => $val)
                                        <span
                                            class="inline-flex items-center px-1.5 py-0.5 rounded-md
                                                    bg-slate-50 text-slate-600 border border-slate-200
                                                    text-[8.5px] font-mono
                                                    dark:bg-zinc-950 dark:text-zinc-400 dark:border-zinc-800">
                                            {{ $label }}
                                        </span>
                                    @endforeach
                                @else
                                    {{-- Placeholder 4 pill sejajar meniru jumlah identifier maksimum --}}
                                    <span
                                        class="expert-skeleton inline-block align-middle
                                                h-3 w-10
                                                rounded-full bg-slate-200 dark:bg-zinc-800"
                                        aria-label="{{ __('Identifiers not set') }}"></span>
                                    <span
                                        class="expert-skeleton inline-block align-middle
                                                h-3 w-9
                                                rounded-full bg-slate-200 dark:bg-zinc-800"
                                        aria-hidden="true"></span>
                                    <span
                                        class="expert-skeleton inline-block align-middle
                                                h-3 w-8
                                                rounded-full bg-slate-200 dark:bg-zinc-800"
                                        aria-hidden="true"></span>
                                    <span
                                        class="expert-skeleton inline-block align-middle
                                                h-3 w-11
                                                rounded-full bg-slate-200 dark:bg-zinc-800"
                                        aria-hidden="true"></span>
                                @endif
                            </div>

                            <button type="button"
                                x-on:click="$dispatch('open-expert-profile', { expertId: {{ $expert->id }} })"
                                class="mt-auto inline-flex items-center justify-between w-full
                                    text-[10px] sm:text-[10.5px] font-medium
                                    text-emerald-600 dark:text-emerald-400
                                    hover:text-emerald-700 dark:hover:text-emerald-300
                                    transition-colors pt-0.5">
                                <span>{{ __('View profile') }}</span>
                                <flux:icon.chevrons-up-down variant="micro"
                                    class="size-3 transition-transform duration-300 group-hover:translate-x-0.5 rotate-90" />
                            </button>
                        </div>
                    </article>
                @empty
                    @php
                        $hasFilter = $search !== '' || $faculty !== '' || $department !== '';
                    @endphp

                    <div
                        class="col-span-full flex flex-col items-center justify-center
                                rounded-2xl border border-dashed border-slate-300 dark:border-zinc-700
                                bg-white/60 dark:bg-zinc-900/40 backdrop-blur-sm
                                px-6 py-12 sm:py-16 text-center animate-list-item">

                        {{-- Icon --}}
                        <div
                            class="mb-4 flex h-14 w-14 sm:h-16 sm:w-16 items-center justify-center
                                    rounded-full bg-emerald-100 dark:bg-emerald-900/40
                                    ring-8 ring-emerald-50/50 dark:ring-emerald-900/10">
                            @if ($hasFilter)
                                <flux:icon.magnifying-glass variant="outline"
                                    class="size-6 sm:size-7 text-emerald-600 dark:text-emerald-400" />
                            @else
                                <flux:icon.user-group variant="outline"
                                    class="size-6 sm:size-7 text-emerald-600 dark:text-emerald-400" />
                            @endif
                        </div>

                        {{-- Heading --}}
                        <h3 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-white">
                            @if ($hasFilter)
                                {{ __('No experts match your filters') }}
                            @else
                                {{ __('No experts listed yet') }}
                            @endif
                        </h3>

                        {{-- Description --}}
                        <p
                            class="mt-1.5 max-w-md text-[11px] sm:text-xs leading-relaxed text-slate-500 dark:text-zinc-400">
                            @if ($hasFilter)
                                {{ __('Try adjusting the search keyword, faculty, or department filter to find more results.') }}
                            @else
                                {{ __('The expert directory is currently empty. Academic profiles will appear here once they are added.') }}
                            @endif
                        </p>

                        {{-- Action --}}
                        @if ($hasFilter)
                            <flux:button wire:click="resetFilters" variant="primary" size="sm" icon="x-mark"
                                class="mt-5">
                                {{ __('Clear Filters') }}
                            </flux:button>
                        @else
                            <a href="{{ url('/') }}"
                                class="mt-5 inline-flex items-center gap-1.5 rounded-full
                                    bg-white/80 dark:bg-zinc-900/80 backdrop-blur-md
                                    border border-slate-200 dark:border-zinc-800
                                    px-3 py-1.5 text-[11px] font-medium
                                    text-slate-700 dark:text-zinc-200
                                    shadow-sm hover:bg-white hover:text-emerald-700
                                    hover:border-emerald-200 dark:hover:border-emerald-700/50
                                    transition-all duration-300 hover:-translate-y-0.5">
                                <flux:icon.arrow-left variant="micro" class="size-3" />
                                {{ __('Back to Home') }}
                            </a>
                        @endif
                    </div>
                @endforelse
            </div>

            {{-- Sentinel infinite scroll --}}
            @if ($this->hasMore)
                <div wire:intersect="loadMore" wire:key="infinite-sentinel" aria-live="polite"
                    class="col-span-full flex items-center justify-center pt-4 pb-2">

                    {{-- Idle state (belum terpicu) --}}
                    <div wire:loading.remove wire:target="loadMore"
                        class="flex items-center gap-1.5 text-[11px] text-slate-400 dark:text-zinc-500">
                        <flux:icon.arrow-down-circle variant="micro" class="size-3.5 animate-bounce" />
                        {{ __('Scroll for more') }}
                    </div>

                    {{-- Loading state --}}
                    <div wire:loading wire:target="loadMore"
                        class="flex items-center gap-2 text-[11px] text-emerald-600 dark:text-emerald-400">
                        <svg class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                        </svg>
                        {{ __('Loading more experts...') }}
                    </div>
                </div>
            @elseif ($this->experts->isNotEmpty())
                <div
                    class="col-span-full flex items-center justify-center gap-1.5
                    pt-4 pb-2 text-[11px] text-slate-400 dark:text-zinc-500">
                    <flux:icon.check-circle variant="micro" class="size-3.5" />
                    {{ __('You have reached the end — showing all :count experts.', ['count' => $this->experts->total()]) }}
                </div>
            @endif
        </div>
    </main>

    <footer class="relative mt-auto border-t border-slate-200/70 dark:border-zinc-800/70
               bg-white/60 dark:bg-zinc-950/60 backdrop-blur-xl">
        <div
            class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3
                    flex flex-col sm:flex-row items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="rounded-full flex h-6 w-6 items-center justify-center text-white">
                    <img src="{{ asset('images/logo.webp') }}" alt="Logo" class="w-4">
                </span>
                <span class="text-[10.5px] text-slate-500 dark:text-zinc-400">
                    © {{ date('Y') }} LPPM Universitas Annuqayah. All rights reserved.
                </span>
            </div>

            <div class="flex items-center gap-3 text-[10.5px] text-slate-500 dark:text-zinc-400">
                <a href="{{ url('/') }}"
                    class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">{{ __('Home') }}</a>
                <a href="{{ route('experts') }}" wire:navigate
                    class="text-emerald-600 dark:text-emerald-400 font-medium">{{ __('Experts') }}</a>
                <a href="{{ url('/') }}#faq"
                    class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">{{ __('Help') }}</a>
            </div>
        </div>
    </footer>
    <livewire:pages::experts.show />
</div>
