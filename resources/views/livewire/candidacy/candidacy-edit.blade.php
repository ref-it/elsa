<div class="flex flex-col p-6 sm:p-8 overflow-y-auto h-full">
    <div class="xl:flex xl:items-center">
        <div class="sm:flex-auto">
            <h1 class="text-2xl font-bold leading-6 text-zinc-800 dark:text-white">{{ __('candidacy.editTitle') }}</h1>
        </div>
    </div>
    <div class="mt-4 mb-12">
        <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-6">
            <flux:field>
                <flux:label>{{ __('admin.firstname') }}</flux:label>
                <flux:input type="text" wire:model="firstname" class="w-full" disabled />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('admin.lastname') }}</flux:label>
                <flux:input type="text" wire:model="lastname" class="w-full" disabled />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('admin.emailAddress') }}</flux:label>
                <flux:input type="text" wire:model="email" class="w-full" disabled />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('admin.faculty') }}</flux:label>
                <flux:select variant="listbox" wire:model="faculty" disabled>
                    @foreach($faculties as $faculty)
                        <flux:select.option value="{{ $faculty->id }}">{{ json_decode($faculty->name)[0] }}</flux:select.option>
                    @endforeach
                </flux:select>
            </flux:field>
            <flux:field>
                <flux:label>{{ __('admin.course') }}</flux:label>
                <flux:select variant="listbox" wire:model="course" disabled>
                    @foreach($courses as $course)
                        <flux:select.option value="{{ $course->id }}">{{ json_decode($course->name)[0] }}</flux:select.option>
                    @endforeach
                </flux:select>
            </flux:field>
        </div>
        <div class="mt-6 grid sm:grid-cols-2 xl:grid-cols-3 gap-6">
            <flux:field>
                <flux:label>{{ __('admin.election') }}</flux:label>
                <flux:select variant="listbox" wire:model.live.change="election" disabled>
                    @foreach($elections as $election)
                        <flux:select.option value="{{ $election->id }}">{{ json_decode($election->name)[0] }}</flux:select.option>
                    @endforeach
                </flux:select>
            </flux:field>
            <flux:field>
                <flux:label>{{ __('admin.committee') }}</flux:label>
                <flux:select variant="listbox" wire:model.live.change="committee" disabled>
                    @foreach ($committees as $committee)
                        <flux:select.option value="{{ $committee->id }}">{{ json_decode($committee->name)[0] }}</flux:select.option>
                    @endforeach
                </flux:select>
            </flux:field>
            @if(count($lists) > 0)
                <flux:field>
                    <flux:label>{{ __('admin.list') }}</flux:label>
                    <flux:select variant="listbox" wire:model="list" disabled placeholder="{{ __('common.selectAnOption') }}">
                        @foreach ($lists as $list)
                            <flux:select.option value="{{ $list->id }}">{{ json_decode($list->name)[0] }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </flux:field>
            @endif
        </div>
        <div class="mt-6">
            <flux:table class="w-full">
                <flux:table.columns>
                    <flux:table.column>{{ __('admin.answersDE') }}</flux:table.column>
                    <flux:table.column>{{ __('admin.answersEN') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach($questions[0] as $index => $question)
                        <flux:table.row>
                            <flux:table.cell>
                                <div class="card-header overflow-x-auto">{{ $questions[0][$index] }}</div>
                                <x-rich-text wire:model="answersDE.{{ $index }}" class="rounded-t-none! **:data-[slot=content]:min-h-24!" />
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="card-header overflow-x-auto">{{ $questions[1][$index] }}</div>
                                <x-rich-text wire:model="answersEN.{{ $index }}" class="rounded-t-none! **:data-[slot=content]:min-h-24!" />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>
        <div class="mt-6 flex items-center justify-end gap-x-4">
            <flux:button icon="ban" wire:navigate href="{{ url()->previous() }}">
                {{ __('common.cancel') }}
            </flux:button>
            <flux:button variant="primary" icon="save" wire:click="save">
                {{ __('common.save') }}
            </flux:button>
        </div>
    </div>

    <flux:separator />

    <div x-data="cropper">
        @if ($pictureUrl)
        <img src="{{ $pictureUrl }}" class="max-h-60 rounded-md shadow-sm">
        <div class="flex justify-end gap-x-4 mt-6">
            <flux:button variant="danger" icon="trash-2" @click="removeImage">
                {{ __('admin.delete') }}
            </flux:button>
        </div>
        @else
        <div>
            <input
                id="imageInput"
                type="file"
                accept="image/*"
                class="w-full h-60 px-3 py-2 border border-zinc-200 rounded-md cursor-pointer"
                x-ref="input"
                x-show="!imageIsSelected"
                x-on:change="loadImage"
            >
            <x-image-cropper />
        </div>
        <div class="flex justify-end gap-x-4 mt-6">
            <flux:button icon="ban" @click="cancelImage">
                {{ __('common.cancel') }}
            </flux:button>
            <flux:button variant="primary" icon="save" loading x-bind:data-loading="saving || null" x-bind:disabled="saving" @click="cropImage">
                {{ __('admin.cropAndSave') }}
            </flux:button>
        </div>
        @endif
    </div>
</div>
