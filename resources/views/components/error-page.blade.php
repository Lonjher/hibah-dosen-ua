@props([
    'code' => '500',
    'title' => 'Something Went Wrong',
    'message' => 'An error occurred on the server. Please try again later.',
])

{{-- Background blobs — fixed to viewport --}}
<div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
    <div class="absolute -top-32 -left-32 h-80 w-80 rounded-full
                bg-gradient-to-br from-emerald-200/40 to-teal-200/20 blur-3xl animate-blob
                dark:from-emerald-900/20 dark:to-teal-900/10"></div>
    <div class="absolute -bottom-32 -right-32 h-80 w-80 rounded-full
                bg-gradient-to-bl from-teal-200/30 to-emerald-200/20 blur-3xl animate-blob
                dark:from-teal-900/15 dark:to-emerald-900/10"
        style="animation-delay: -6s;"></div>
</div>

<section class="relative flex min-h-[70vh] items-center justify-center overflow-hidden px-4 py-12">
    <div class="w-full max-w-md text-center">
        {{-- Logo --}}
        <div class="mx-auto mb-5 flex items-center justify-center">
            <img src="{{ asset('images/logo.webp') }}" alt="{{ config('app.name') }}" class="w-16">
        </div>

        {{-- Error code — gradient + flowing color animation --}}
        <div class="opacity-0-init animate-fade-up delay-200">
            <h1 class="font-display text-[6.5rem] font-bold leading-none sm:text-[9rem]
                       bg-linear-to-r from-emerald-600 via-teal-500 to-violet-600
                       bg-size-[200%_auto] bg-clip-text text-transparent
                       animate-gradient-flow
                       dark:from-emerald-400 dark:via-teal-300 dark:to-violet-400">
                {{ $code }}
            </h1>
        </div>

        {{-- Title --}}
        <h2 class="mt-4 text-lg sm:text-xl font-bold text-slate-900 dark:text-white">
            {{ $title }}
        </h2>

        {{-- Message --}}
        <p class="mt-2 text-xs sm:text-sm leading-relaxed text-slate-600 dark:text-zinc-400">
            {{ $message }}
        </p>

        {{-- Actions --}}
        <div class="mt-8 flex flex-wrap items-center justify-center gap-2">
            <a href="{{ route('home') }}"
                class="inline-flex items-center gap-1.5 rounded-full
                       bg-emerald-700 px-4 py-2 text-xs font-medium text-white
                       shadow-sm transition-all duration-300
                       hover:-translate-y-0.5 hover:bg-emerald-800 hover:shadow-md">
                <flux:icon.home variant="micro" class="size-3.5" />
                {{ __('Back to Home') }}
            </a>

            <button type="button" onclick="history.back()"
                class="inline-flex items-center gap-1.5 rounded-full
                       bg-white/80 px-4 py-2 text-xs font-medium
                       text-slate-700 shadow-sm backdrop-blur-md
                       border border-slate-200 transition-all duration-300
                       hover:-translate-y-0.5 hover:bg-white hover:text-emerald-700
                       hover:border-emerald-200
                       dark:bg-zinc-900/80 dark:text-zinc-200 dark:border-zinc-800
                       dark:hover:border-emerald-700/50">
                <flux:icon.arrow-left variant="micro" class="size-3.5" />
                {{ __('Go Back') }}
            </button>
        </div>

        {{-- Help text --}}
        <p class="mt-6 text-[10px] text-slate-400 dark:text-zinc-500">
            {{ __('If the problem persists, please contact the administrator.') }}
        </p>
    </div>
</section>
