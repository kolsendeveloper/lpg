<?php

namespace App\Livewire\Profiles;

use App\Models\Profile;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Manager extends Component
{
    public ?int $profileId = null;

    public string $school = '';

    public string $circuit = '';

    public string $district = '';

    public string $teacher = '';

    public string $communityType = '';

    public string $localContext = '';

    public array $resources = [];

    public string $specialNeedsText = '';

    public bool $saved = false;

    public function mount(): void
    {
        $profile = auth()->user()->profiles()->latest('id')->first();

        if (! $profile) {
            $this->resources = [['name' => '', 'quantity' => 1]];

            return;
        }

        $this->profileId = $profile->id;
        $this->school = $profile->school;
        $this->circuit = $profile->circuit ?? '';
        $this->district = $profile->district ?? '';
        $this->teacher = $profile->teacher ?? '';
        $this->communityType = $profile->community_type ?? '';
        $this->localContext = $profile->local_context ?? '';
        $this->resources = ! empty($profile->resources)
            ? $profile->resources
            : [['name' => '', 'quantity' => 1]];
        $this->specialNeedsText = is_array($profile->special_needs)
            ? implode("\n", $profile->special_needs)
            : '';
    }

    public function addResource(): void
    {
        $this->resources[] = ['name' => '', 'quantity' => 1];
    }

    public function removeResource(int $index): void
    {
        unset($this->resources[$index]);
        $this->resources = array_values($this->resources);
    }

    public function save(): mixed
    {
        $this->saved = false;
        $validated = $this->validate([
            'school' => ['required', 'string', 'max:255'],
            'circuit' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:255'],
            'teacher' => ['nullable', 'string', 'max:255'],
            'communityType' => ['nullable', 'string', 'max:255'],
            'localContext' => ['nullable', 'string'],
            'resources' => ['array'],
            'resources.*.name' => ['required', 'string', 'max:255'],
            'resources.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'specialNeedsText' => ['nullable', 'string'],
        ]);

        $specialNeeds = array_values(array_filter(
            array_map('trim', preg_split('/\R/', $this->specialNeedsText) ?: []),
            fn (string $need) => $need !== ''
        ));

        $profile = $this->profileId
            ? auth()->user()->profiles()->whereKey($this->profileId)->firstOrFail()
            : new Profile(['user_id' => auth()->id()]);

        $profile->fill([
            'school' => $validated['school'],
            'circuit' => $validated['circuit'] ?: null,
            'district' => $validated['district'] ?: null,
            'teacher' => $validated['teacher'] ?: null,
            'community_type' => $validated['communityType'] ?: null,
            'local_context' => $validated['localContext'] ?: null,
            'resources' => array_values($validated['resources']),
            'special_needs' => $specialNeeds,
        ]);
        $profile->user()->associate(auth()->user());
        $profile->save();

        $this->profileId = $profile->id;
        $this->saved = true;

        return null;
    }

    public function render(): View
    {
        return view('livewire.profiles.manager');
    }
}
