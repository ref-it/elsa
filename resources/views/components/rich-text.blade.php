{{-- The Flux editor, limited to what App\Support\RichText lets through. --}}
@props(['tables' => false])

<flux:editor {{ $attributes }}>
    <flux:editor.toolbar>
        <flux:editor.heading />
        <flux:editor.separator />
        <flux:editor.bold />
        <flux:editor.italic />
        <flux:editor.strike />
        <flux:editor.underline />
        <flux:editor.separator />
        <flux:editor.bullet />
        <flux:editor.ordered />
        <flux:editor.blockquote />
        <flux:editor.separator />
        <flux:editor.link />
        @if ($tables)
            <flux:editor.separator />
            <flux:dropdown>
                <flux:editor.button :aria-label="__('admin.table')" data-table-menu>
                    <flux:icon.table-cells variant="mini" />
                </flux:editor.button>
                <flux:menu>
                    <flux:menu.item data-editor="table">{{ __('admin.tableInsert') }}</flux:menu.item>
                    <flux:menu.item data-editor="table-add-row-after">{{ __('admin.tableAddRow') }}</flux:menu.item>
                    <flux:menu.item data-editor="table-delete-row">{{ __('admin.tableDeleteRow') }}</flux:menu.item>
                    <flux:menu.item data-editor="table-add-column-after">{{ __('admin.tableAddColumn') }}</flux:menu.item>
                    <flux:menu.item data-editor="table-delete-column">{{ __('admin.tableDeleteColumn') }}</flux:menu.item>
                    <flux:menu.item data-editor="table-delete" variant="danger">{{ __('admin.tableDelete') }}</flux:menu.item>
                </flux:menu>
            </flux:dropdown>
        @endif
    </flux:editor.toolbar>
    <flux:editor.content />
</flux:editor>
