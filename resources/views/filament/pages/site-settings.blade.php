<x-filament-panels::page>

    <form wire:submit="save">

        {{ $this->form }}

        <x-filament::button
            type="submit"
            class="mt-6"
            icon="heroicon-o-check"
        >
            Save Settings
        </x-filament::button>

    </form>

</x-filament-panels::page>
