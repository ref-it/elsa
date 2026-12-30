<flux:dropdown align="end">
    <flux:button variant="ghost" class="gap-1! px-2!" :title="__('common.infoMenu')" :aria-label="__('common.infoMenu')">
        <flux:icon.info class="size-5" />
        <flux:icon.chevron-down class="size-4" />
    </flux:button>
    <flux:menu>
        <flux:modal.trigger name="info">
            <flux:menu.item icon="info">{{ __('common.about') }} {{ config('app.name') }} &hellip;</flux:menu.item>
        </flux:modal.trigger>
        <flux:menu.separator />
        <flux:menu.item icon="badge-info" wire:navigate :href="route('imprint')">{{ __('common.imprint') }}</flux:menu.item>
        <flux:menu.item icon="hat-glasses" wire:navigate :href="route('privacy')">{{ __('common.privacyPolicy') }}</flux:menu.item>
        <flux:menu.item icon="accessibility" wire:navigate :href="route('accessibility')">{{ __('common.accessibility') }}</flux:menu.item>
    </flux:menu>
</flux:dropdown>

{{-- Outside the dropdown: it would otherwise close together with the menu. --}}
<x-info-modal />
