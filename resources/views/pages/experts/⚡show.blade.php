<?php

use App\Models\UserAcademicProfile;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public ?int $expertId = null;

    protected $listeners = ['open-expert-profile' => 'loadExpert'];

    public function loadExpert(int $expertId): void
    {
        $this->expertId = $expertId;
    }

    public function close(): void
    {
        $this->expertId = null;
    }

    #[Computed]
    public function expert(): ?UserAcademicProfile
    {
        if (! $this->expertId) {
            return null;
        }

        return UserAcademicProfile::query()
            ->with('user:id,full_name,nidn,email,avatar,phone_number')
            ->find($this->expertId);
    }

    #[Computed]
    public function fullName(): string
    {
        $e = $this->expert;
        if (! $e) return '';

        return trim(
            ($e->prefix_title ? $e->prefix_title . ' ' : '') .
            ($e->user?->full_name ?? '') .
            ($e->suffix_title ? ', ' . $e->suffix_title : '')
        );
    }

    #[Computed]
    public function initials(): string
    {
        $name = $this->expert?->user?->full_name ?? 'U';

        return collect(preg_split('/\s+/', trim($name)))
            ->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('');
    }

    #[Computed]
    public function expertises(): array
    {
        $raw = $this->expert?->expertise;
        if (! $raw) return [];

        return collect(explode(';', $raw))
            ->map(fn ($t) => trim($t))
            ->filter()
            ->values()
            ->all();
    }

    #[Computed]
    public function identifierLinks(): array
    {
        $e = $this->expert;
        if (! $e) return [];

        $map = [
            'Scopus'         => [$e->scopus_id,         'https://www.scopus.com/authid/detail.uri?authorId=%s'],
            'Sinta'          => [$e->sinta_id,          'https://sinta.kemdikbud.go.id/authors/profile/%s'],
            'Google Scholar' => [$e->google_scholar_id, 'https://scholar.google.com/citations?user=%s'],
            'ORCID'          => [$e->orchid_id,         'https://orcid.org/%s'],
            'Researcher ID'  => [$e->researcher_id,     'https://www.researcherid.com/rid/%s'],
            'Publons'        => [$e->publon_id,         'https://publons.com/researcher/%s'],
            'Garuda'         => [$e->garuda_id,         'https://garuda.kemdikbud.go.id/author/view/%s'],
            'ResearchGate'   => [$e->research_gate,     null],
            'Academia.edu'   => [$e->academia_edu_id,   null],
            'LinkedIn'       => [$e->linked_in,         null],
        ];

        $out = [];
        foreach ($map as $label => [$value, $pattern]) {
            if (! $value) continue;

            if (str_starts_with($value, 'http')) {
                $url = $value;
            } elseif ($pattern) {
                $url = sprintf($pattern, rawurlencode($value));
            } else {
                $url = 'https://www.google.com/search?q=' . urlencode($label . ' ' . $value);
            }

            $out[$label] = $url;
        }

        return $out;
    }
}; ?>

<div
    x-data="{
        show: false,
        init() {
            window.addEventListener('open-expert-profile', (e) => {
                $wire.loadExpert(e.detail.expertId);
                this.show = true;
            });
            window.addEventListener('close-expert-profile', () => {
                $wire.close();
                this.show = false;
            });
        }
    }"
    x-show="show"
    x-transition.opacity
    x-cloak
    x-on:keydown.escape.window="show = false; $wire.close()"
    class="fixed inset-0 z-[100] flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/40 dark:bg-black/60 backdrop-blur-sm"
    @click.self="show = false; $wire.close()">

    <div
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        class="flex max-h-[92vh] w-full sm:max-w-2xl flex-col overflow-hidden
               bg-white dark:bg-zinc-900 rounded-t-3xl sm:rounded-3xl shadow-2xl
               border border-slate-200 dark:border-zinc-700"
        @click.stop>

        @if ($this->expert)
            {{-- ══════════ HEADER ══════════ --}}
            <div class="shrink-0 bg-gradient-to-r from-emerald-600 to-emerald-500 px-5 py-3.5">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center shrink-0">
                            <flux:icon.user-circle class="size-4 text-white" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm font-semibold text-white leading-tight truncate">
                                {{ __('Expert Profile') }}
                            </h3>
                            <p class="text-[11px] text-white/75 mt-0.5 leading-tight truncate">
                                {{  __('Review the expert profile deeper') }}
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="show = false; $wire.close()" aria-label="Close"
                        class="shrink-0 w-7 h-7 rounded-full flex items-center justify-center
                               text-white/80 hover:text-white hover:bg-white/10 transition-colors">
                        <flux:icon.x-mark class="size-3.5" />
                    </button>
                </div>
            </div>

            {{-- ══════════ BODY ══════════ --}}
            <div class="flex-1 overflow-y-auto px-5 py-4 space-y-5">

                {{-- ─── Section: Identity ─── --}}
                <section class="space-y-3">
                    <header class="flex items-center gap-2">
                        <flux:icon.identification class="size-3.5 text-violet-600 dark:text-violet-400" />
                        <h4 class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-500 dark:text-zinc-400">
                            Identity
                        </h4>
                        <div class="flex-1 h-px bg-slate-200 dark:bg-zinc-700"></div>
                    </header>

                    <div class="flex flex-col sm:flex-row gap-4 items-start">
                        {{-- Avatar / Initials --}}
                        <div class="shrink-0">
                            @if ($this->expert->user?->avatar)
                                <img src="{{ asset('storage/' . $this->expert->user->avatar) }}"
                                    alt="{{ $this->fullName }}"
                                    class="h-40 w-32 rounded-2xl object-cover ring-1 ring-slate-200 dark:ring-zinc-700 shadow-sm">
                            @else
                                <div class="h-40 w-32 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600
                                            text-white flex items-center justify-center font-bold text-4xl
                                            ring-1 ring-slate-200 dark:ring-zinc-700 shadow-sm">
                                    {{ strtoupper($this->initials ?: 'U') }}
                                </div>
                            @endif
                        </div>

                        {{-- Info grid --}}
                        <div class="flex-1 min-w-0">
                            {{-- Full name — selalu tampil --}}
                            <div class="p-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-800/40 border border-slate-200 dark:border-zinc-800 flex items-center gap-2">
                                <flux:icon.user class="size-4 text-sky-600 dark:text-sky-400" />
                                <p class="text-sm font-bold text-sky-600 dark:text-sky-400 leading-tight">
                                    {{ $this->fullName ?: __('Unknown') }}
                                </p>
                            </div>

                            <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                {{-- NIDN --}}
                                <div class="p-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-800/40 border border-slate-200 dark:border-zinc-800">
                                    <div class="flex items-center gap-1.5 mb-0.5">
                                        <flux:icon.identification class="size-3 text-sky-600 dark:text-sky-400" />
                                        <p class="text-[9.5px] font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">NIDN</p>
                                    </div>
                                    @if ($this->expert->user?->nidn)
                                        <p class="text-[11px] font-semibold truncate text-sky-600 dark:text-sky-400">{{ $this->expert->user->nidn }}</p>
                                    @else
                                        <span class="expert-skeleton inline-block align-middle h-3 w-20 rounded-full bg-slate-300 dark:bg-zinc-700"
                                              aria-label="{{ __('NIDN not set') }}"></span>
                                    @endif
                                </div>

                                {{-- Email --}}
                                <div class="p-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-800/40 border border-slate-200 dark:border-zinc-800">
                                    <div class="flex items-center gap-1.5 mb-0.5">
                                        <flux:icon.envelope class="size-3 text-sky-600 dark:text-sky-400" />
                                        <p class="text-[9.5px] font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Email</p>
                                    </div>
                                    @if ($this->expert->user?->email)
                                        <p class="text-[11px] font-semibold truncate text-sky-600 dark:text-sky-400">{{ $this->expert->user->email }}</p>
                                    @else
                                        <span class="expert-skeleton inline-block align-middle h-3 w-32 rounded-full bg-slate-300 dark:bg-zinc-700"
                                              aria-label="{{ __('Email not set') }}"></span>
                                    @endif
                                </div>

                                {{-- Department --}}
                                <div class="p-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-800/40 border border-slate-200 dark:border-zinc-800">
                                    <div class="flex items-center gap-1.5 mb-0.5">
                                        <flux:icon.academic-cap class="size-3 text-sky-600 dark:text-sky-400" />
                                        <p class="text-[9.5px] font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Department</p>
                                    </div>
                                    @if ($this->expert->department)
                                        <p class="text-[11px] font-semibold truncate text-sky-600 dark:text-sky-400">{{ $this->expert->department }}</p>
                                    @else
                                        <span class="expert-skeleton inline-block align-middle h-3 w-24 rounded-full bg-slate-300 dark:bg-zinc-700"
                                              aria-label="{{ __('Department not set') }}"></span>
                                    @endif
                                </div>

                                {{-- Faculty --}}
                                <div class="p-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-800/40 border border-slate-200 dark:border-zinc-800">
                                    <div class="flex items-center gap-1.5 mb-0.5">
                                        <flux:icon.building-library class="size-3 text-sky-600 dark:text-sky-400" />
                                        <p class="text-[9.5px] font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Faculty</p>
                                    </div>
                                    @if ($this->expert->faculty)
                                        <p class="text-[11px] font-semibold truncate text-sky-600 dark:text-sky-400">{{ $this->expert->faculty }}</p>
                                    @else
                                        <span class="expert-skeleton inline-block align-middle h-3 w-28 rounded-full bg-slate-300 dark:bg-zinc-700"
                                              aria-label="{{ __('Faculty not set') }}"></span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ─── Section: Expertise ─── --}}
                <section class="space-y-3">
                    <header class="flex items-center gap-2">
                        <flux:icon.light-bulb class="size-3.5 text-violet-600 dark:text-violet-400" />
                        <h4 class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-500 dark:text-zinc-400">
                            Expertise
                        </h4>
                        @if (! empty($this->expertises))
                            <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300">
                                {{ count($this->expertises) }}
                            </span>
                        @endif
                        <div class="flex-1 h-px bg-slate-200 dark:bg-zinc-700"></div>
                    </header>

                    @if (! empty($this->expertises))
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($this->expertises as $tag)
                                <span class="inline-flex items-center px-2 py-1 rounded-full
                                             bg-emerald-50 text-emerald-700 border border-emerald-200
                                             text-[10px] font-medium
                                             dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-800/60">
                                    {{ $tag }}
                                </span>
                            @endforeach
                        </div>
                    @else
                        <div class="flex flex-wrap gap-1.5">
                            <span class="expert-skeleton inline-block h-5 w-24 rounded-full bg-slate-200 dark:bg-zinc-800"
                                  aria-label="{{ __('Expertise not set') }}"></span>
                            <span class="expert-skeleton inline-block h-5 w-32 rounded-full bg-slate-200 dark:bg-zinc-800"
                                  aria-hidden="true"></span>
                            <span class="expert-skeleton inline-block h-5 w-20 rounded-full bg-slate-200 dark:bg-zinc-800"
                                  aria-hidden="true"></span>
                        </div>
                    @endif
                </section>

                {{-- ─── Section: Researcher Identifiers ─── --}}
                <section class="space-y-3">
                    <header class="flex items-center gap-2">
                        <flux:icon.globe-alt class="size-3.5 text-violet-600 dark:text-violet-400" />
                        <h4 class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-500 dark:text-zinc-400">
                            Researcher Identifiers
                        </h4>
                        <div class="flex-1 h-px bg-slate-200 dark:bg-zinc-700"></div>
                    </header>

                    <div class="rounded-2xl overflow-hidden border border-slate-200 dark:border-zinc-800 divide-y divide-slate-100 dark:divide-zinc-800/70">
                        @if (! empty($this->identifierLinks))
                            @foreach ($this->identifierLinks as $label => $url)
                                <div class="flex items-center justify-between gap-3 px-3 py-2 hover:bg-slate-50 dark:hover:bg-zinc-800/30 transition-colors">
                                    <span class="text-[11px] font-semibold text-slate-500 dark:text-zinc-400">
                                        {{ $label }}
                                    </span>
                                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1 text-[11px] font-medium text-sky-600 dark:text-sky-400 hover:underline">
                                        See Details
                                        <flux:icon.arrow-up-right class="size-3" />
                                    </a>
                                </div>
                            @endforeach
                        @else
                            @for ($i = 0; $i < 3; $i++)
                                <div class="flex items-center justify-between gap-3 px-3 py-2">
                                    <span class="expert-skeleton inline-block h-2.5 w-16 rounded-full bg-slate-200 dark:bg-zinc-800"
                                          @if ($i === 0) aria-label="{{ __('Researcher identifiers not set') }}" @else aria-hidden="true" @endif></span>
                                    <span class="expert-skeleton inline-block h-2.5 w-20 rounded-full bg-slate-200 dark:bg-zinc-800"
                                          aria-hidden="true"></span>
                                </div>
                            @endfor
                        @endif
                    </div>
                </section>

            </div>

            {{-- ══════════ FOOTER ══════════ --}}
            <div class="shrink-0 flex flex-col-reverse sm:flex-row sm:justify-between gap-2
                        px-5 py-3.5
                        border-t border-slate-200 dark:border-zinc-700
                        bg-slate-50/50 dark:bg-zinc-900/50">

                <div class="text-[10px] text-slate-400 dark:text-zinc-500 flex items-center gap-1.5">
                    <flux:icon.hashtag class="size-3" />
                    <span class="font-mono">ID: {{ $this->expert->id }}</span>
                </div>

                <button type="button" @click="show = false; $wire.close()"
                    class="w-full sm:w-auto px-4 py-1.5 text-[11px] font-medium rounded-full
                           text-slate-700 dark:text-zinc-300
                           bg-white dark:bg-zinc-800
                           border border-slate-300 dark:border-zinc-600
                           hover:bg-slate-50 dark:hover:bg-zinc-700
                           shadow-sm shadow-zinc-200/40
                           hover:scale-[1.02] active:scale-[0.97]
                           transition-all duration-150">
                    Close
                </button>
            </div>
        @else
            <div class="p-6 text-center text-[11px] text-slate-500 dark:text-zinc-400">
                Loading...
            </div>
        @endif
    </div>
</div>
