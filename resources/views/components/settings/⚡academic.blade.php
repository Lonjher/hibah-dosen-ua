<?php

use App\Livewire\Forms\UserAcademicProfileForm;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public UserAcademicProfileForm $academicForm;

    public function mount(): void
    {
        $user = Auth::user();

        if ($user->userAcademicProfile) {
            $this->academicForm->setProfile($user->userAcademicProfile);
        } else {
            $this->academicForm->user_id = $user->id;
        }
    }

    public function updateAcademicProfile(): void
    {
        $user = Auth::user();
        $this->academicForm->user_id = $user->id;

        $existing = $user->userAcademicProfile()->first();

        if ($existing) {
            // JANGAN setProfile() — akan menimpa input user
            $this->academicForm->profile = $existing;
            $this->academicForm->update();
        } else {
            $this->academicForm->create();
        }

        $user->refresh();
        $user->load('userAcademicProfile');

        if ($user->userAcademicProfile) {
            $this->academicForm->setProfile($user->userAcademicProfile);
        }

        // Supaya indikator "belum punya profil" di tab parent hilang
        $this->dispatch('user-updated');

        Flux::toast(variant: 'success', text: __('Academic profile saved.'));
    }
};
?>

<div class="overflow-hidden rounded-3xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-950 shadow-sm">
    <div class="flex items-center gap-2.5 border-b border-slate-100 dark:border-zinc-800/70 px-4 sm:px-5 py-3">
        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-violet-100 dark:bg-violet-900/40">
            <svg class="h-3.5 w-3.5 text-violet-700 dark:text-violet-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5"/>
            </svg>
        </div>
        <div>
            <h3 class="text-xs font-semibold text-slate-800 dark:text-zinc-100">{{ __('Academic Profile') }}</h3>
            <p class="text-[10px] text-slate-500 dark:text-zinc-400">{{ __('Add your academic titles, department, and researcher identifiers') }}</p>
        </div>
    </div>

    <form wire:submit="updateAcademicProfile" class="p-4 sm:p-5 space-y-4">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-input wire:model.live="academicForm.prefix_title" name="prefix_title" id="prefix_title" :label="__('Prefix Title')" type="text" placeholder="{{ __('e.g. Dr., Prof.') }}" icon="academic-cap" />
            <x-input wire:model.live="academicForm.suffix_title" name="suffix_title" id="suffix_title" :label="__('Suffix Title')" type="text" placeholder="{{ __('e.g. M.Kom., Ph.D.') }}" icon="academic-cap" />
            <x-input wire:model.live="academicForm.department" name="department" id="department" :label="__('Department')" type="text" placeholder="{{ __('e.g. Informatics') }}" icon="building-office" />
            <x-input wire:model.live="academicForm.faculty" name="faculty" id="faculty" :label="__('Faculty')" type="text" placeholder="{{ __('e.g. Faculty of Computer Science') }}" icon="building-library" />

            <div class="sm:col-span-2">
                <x-input wire:model.live="academicForm.expertise" name="expertise" id="expertise" :label="__('Expertise')" type="text" placeholder="{{ __('e.g. Machine Learning; Data Mining') }}" icon="light-bulb" />
                <p class="mt-1 text-[10px] text-orange-500 dark:text-orange-400">{{ __('Use a semicolon (;) to separate each expertise.') }}</p>
            </div>

            <x-input wire:model.live="academicForm.scopus_id" name="scopus_id" id="scopus_id" :label="__('Scopus ID')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="identification" />
            <x-input wire:model.live="academicForm.sinta_id" name="sinta_id" id="sinta_id" :label="__('Sinta ID')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="identification" />
            <x-input wire:model.live="academicForm.research_gate" name="research_gate" id="research_gate" :label="__('ResearchGate')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="link" />
            <x-input wire:model.live="academicForm.linked_in" name="linked_in" id="linked_in" :label="__('LinkedIn')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="link" />
            <x-input wire:model.live="academicForm.researcher_id" name="researcher_id" id="researcher_id" :label="__('Researcher ID')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="identification" />
            <x-input wire:model.live="academicForm.google_scholar_id" name="google_scholar_id" id="google_scholar_id" :label="__('Google Scholar ID')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="identification" />
            <x-input wire:model.live="academicForm.orchid_id" name="orchid_id" id="orchid_id" :label="__('ORCID ID')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="identification" />
            <x-input wire:model.live="academicForm.academia_edu_id" name="academia_edu_id" id="academia_edu_id" :label="__('Academia.edu ID')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="identification" />
            <x-input wire:model.live="academicForm.publon_id" name="publon_id" id="publon_id" :label="__('Publons ID')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="identification" />
            <x-input wire:model.live="academicForm.garuda_id" name="garuda_id" id="garuda_id" :label="__('Garuda ID')" type="text" placeholder="{{ __('Profile URL or ID') }}" icon="identification" />
        </div>

        <div class="flex justify-end border-t border-slate-100 dark:border-zinc-800/70 pt-4">
            <flux:button variant="primary" type="submit" size="sm" wire:loading.attr="disabled" wire:target="updateAcademicProfile">
                <span wire:loading.remove wire:target="updateAcademicProfile">{{ __('Submit') }}</span>
                <span wire:loading wire:target="updateAcademicProfile">{{ __('Saving...') }}</span>
            </flux:button>
        </div>
    </form>
</div>
