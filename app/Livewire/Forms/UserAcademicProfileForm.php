<?php

namespace App\Livewire\Forms;

use App\Models\UserAcademicProfile;
use Livewire\Form;

class UserAcademicProfileForm extends Form
{
    public ?UserAcademicProfile $profile = null;

    public ?int $user_id = null;
    public ?string $prefix_title = null;
    public ?string $suffix_title = null;
    public ?string $department = null;
    public ?string $faculty = null;
    public ?string $expertise = null;
    public ?string $scopus_id = null;
    public ?string $sinta_id = null;
    public ?string $research_gate = null;
    public ?string $linked_in = null;
    public ?string $researcher_id = null;
    public ?string $google_scholar_id = null;
    public ?string $orchid_id = null;
    public ?string $academia_edu_id = null;
    public ?string $publon_id = null;
    public ?string $garuda_id = null;

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'prefix_title' => ['nullable', 'string', 'max:255'],
            'suffix_title' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'faculty' => ['nullable', 'string', 'max:255'],
            'expertise' => ['nullable', 'string', 'max:255'],
            'scopus_id' => ['nullable', 'string', 'max:255'],
            'sinta_id' => ['nullable', 'string', 'max:255'],
            'research_gate' => ['nullable', 'string', 'max:255'],
            'linked_in' => ['nullable', 'string', 'max:255'],
            'researcher_id' => ['nullable', 'string', 'max:255'],
            'google_scholar_id' => ['nullable', 'string', 'max:255'],
            'orchid_id' => ['nullable', 'string', 'max:255'],
            'academia_edu_id' => ['nullable', 'string', 'max:255'],
            'publon_id' => ['nullable', 'string', 'max:255'],
            'garuda_id' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function bindForUpdate(UserAcademicProfile $profile): void
    {
        $this->profile = $profile;
    }

    public function setProfile(UserAcademicProfile $profile): void
    {
        $this->profile = $profile;
        $this->user_id = $profile->user_id;
        $this->prefix_title = $profile->prefix_title;
        $this->suffix_title = $profile->suffix_title;
        $this->department = $profile->department;
        $this->faculty = $profile->faculty;
        $this->expertise = $profile->expertise;
        $this->scopus_id = $profile->scopus_id;
        $this->sinta_id = $profile->sinta_id;
        $this->research_gate = $profile->research_gate;
        $this->linked_in = $profile->linked_in;
        $this->researcher_id = $profile->researcher_id;
        $this->google_scholar_id = $profile->google_scholar_id;
        $this->orchid_id = $profile->orchid_id;
        $this->academia_edu_id = $profile->academia_edu_id;
        $this->publon_id = $profile->publon_id;
        $this->garuda_id = $profile->garuda_id;
    }

    public function create(): UserAcademicProfile
    {
        $this->validate();

        $profile = UserAcademicProfile::create($this->toArray());
        $this->setProfile($profile);

        return $profile;
    }

    public function update(): UserAcademicProfile
    {
        if (!$this->profile) {
            throw new \RuntimeException('No profile loaded. Call setProfile() before update().');
        }

        $this->validate();

        // Gunakan instance profile yang sudah di-load, lalu update
        $this->profile->update($this->toArray());

        return $this->profile;
    }

    // Helper untuk mengekstrak nilai input form
    public function toArray(): array
    {
        return [
            'user_id' => $this->user_id,
            'prefix_title' => $this->prefix_title,
            'suffix_title' => $this->suffix_title,
            'department' => $this->department,
            'faculty' => $this->faculty,
            'expertise' => $this->expertise,
            'scopus_id' => $this->scopus_id,
            'sinta_id' => $this->sinta_id,
            'research_gate' => $this->research_gate,
            'linked_in' => $this->linked_in,
            'researcher_id' => $this->researcher_id,
            'google_scholar_id' => $this->google_scholar_id,
            'orchid_id' => $this->orchid_id,
            'academia_edu_id' => $this->academia_edu_id,
            'publon_id' => $this->publon_id,
            'garuda_id' => $this->garuda_id,
        ];
    }
}
