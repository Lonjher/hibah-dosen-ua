<?php

namespace App\Livewire\Forms;

use App\Models\UserAcademicProfile;
use App\Models\User;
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

    // ═══════════════ Validation ═══════════════

    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],

            'prefix_title' => [
                'nullable',
                'string',
                'max:255',
            ],

            'suffix_title' => [
                'nullable',
                'string',
                'max:255',
            ],

            'department' => [
                'nullable',
                'string',
                'max:255',
            ],

            'faculty' => [
                'nullable',
                'string',
                'max:255',
            ],

            'expertise' => [
                'nullable',
                'string',
                'max:255',
            ],

            'scopus_id' => [
                'nullable',
                'string',
                'max:255',
            ],

            'sinta_id' => [
                'nullable',
                'string',
                'max:255',
            ],

            'research_gate' => [
                'nullable',
                'string',
                'max:255',
            ],

            'linked_in' => [
                'nullable',
                'string',
                'max:255',
            ],

            'researcher_id' => [
                'nullable',
                'string',
                'max:255',
            ],

            'google_scholar_id' => [
                'nullable',
                'string',
                'max:255',
            ],

            'orchid_id' => [
                'nullable',
                'string',
                'max:255',
            ],

            'academia_edu_id' => [
                'nullable',
                'string',
                'max:255',
            ],

            'publon_id' => [
                'nullable',
                'string',
                'max:255',
            ],

            'garuda_id' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'User is required.',
            'user_id.integer' => 'User must be a valid integer.',
            'user_id.exists' => 'Selected user does not exist.',

            'prefix_title.max' => 'Prefix title must not exceed 255 characters.',
            'suffix_title.max' => 'Suffix title must not exceed 255 characters.',
            'department.max' => 'Department must not exceed 255 characters.',
            'faculty.max' => 'Faculty must not exceed 255 characters.',
            'expertise.max' => 'Expertise must not exceed 255 characters.',
            'scopus_id.max' => 'Scopus ID must not exceed 255 characters.',
            'sinta_id.max' => 'Sinta ID must not exceed 255 characters.',
            'research_gate.max' => 'Research Gate must not exceed 255 characters.',
            'linked_in.max' => 'LinkedIn must not exceed 255 characters.',
            'researcher_id.max' => 'Researcher ID must not exceed 255 characters.',
            'google_scholar_id.max' => 'Google Scholar ID must not exceed 255 characters.',
            'orchid_id.max' => 'Orchid ID must not exceed 255 characters.',
            'academia_edu_id.max' => 'Academia.edu ID must not exceed 255 characters.',
            'publon_id.max' => 'Publon ID must not exceed 255 characters.',
            'garuda_id.max' => 'Garuda ID must not exceed 255 characters.',
        ];
    }

    // ═══════════════ Load ═══════════════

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

    // ═══════════════ Actions ═══════════════

    public function create(): UserAcademicProfile
    {
        $this->validate();

        $profile = UserAcademicProfile::create([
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
        ]);

        $this->reset();

        return $profile;
    }

    public function update(): UserAcademicProfile
    {
        if (!$this->profile) {
            throw new \RuntimeException(
                'No profile loaded. Call setProfile() before update().'
            );
        }

        $this->validate();

        $this->profile->update([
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
        ]);

        $updated = $this->profile;

        $this->reset();

        return $updated;
    }
}
