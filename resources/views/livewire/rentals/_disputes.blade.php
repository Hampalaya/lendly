<x-rental-panel title="Disputes" icon="chat" subtitle="Keep any issues and resolutions in one place.">
    @if (! $showDisputeForm)
        <x-slot:action>
            <x-danger-button type="button" wire:click="$set('showDisputeForm', true)">Report an issue</x-danger-button>
        </x-slot:action>
    @endif
    @forelse ($rental->disputes as $dispute)
        <div class="mt-4 rounded-lg border border-slate-200 p-3" wire:key="dispute-{{ $dispute->id }}">
            <div class="flex flex-wrap items-center gap-2">
                <p class="text-sm font-semibold text-slate-800">{{ $dispute->reason->label() }}</p>
                <x-badge :color="$dispute->status->badgeColor()">{{ $dispute->status->label() }}</x-badge>
            </div>
            <p class="mt-1 text-sm text-slate-500">{{ $dispute->description }}</p>
            @if ($dispute->status->value === 'resolved')
                <p class="mt-1 text-sm text-blue-700">Resolution: {{ $dispute->resolutionLabel() }}</p>
                @if ($dispute->resolution_notes)
                    <p class="mt-1 text-sm text-slate-500">{{ $dispute->resolution_notes }}</p>
                @endif
            @endif
        </div>
    @empty
        <p class="mt-4 border-t border-slate-100 pt-3 text-sm text-slate-500">No disputes filed for this rental.</p>
    @endforelse

    @if ($showDisputeForm)
        <form wire:submit="createDispute" class="mt-3 space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
            <div>
                <x-input-label required for="dispute_reason" value="Reason" />
                <select wire:model="dispute_reason" id="dispute_reason" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Select a reason</option>
                    @foreach (\App\Enums\DisputeReason::cases() as $reason)
                        <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('dispute_reason')" class="mt-2" />
            </div>
            <div>
                <x-input-label required for="dispute_description" value="Describe what happened" />
                <textarea wire:model="dispute_description" id="dispute_description" rows="3" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                <x-input-error :messages="$errors->get('dispute_description')" class="mt-2" />
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-primary-button class="min-h-11 rounded-xl" wire:loading.attr="disabled">Submit dispute</x-primary-button>
                <button type="button" wire:click="$set('showDisputeForm', false)" class="text-sm font-medium text-slate-500 hover:text-slate-700">Cancel</button>
            </div>
        </form>
    @endif
</x-rental-panel>
