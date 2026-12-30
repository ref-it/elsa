<flux:modal name="info" class="max-w-lg">
    <flux:heading size="lg" class="modal-header">{{ config('app.name') }}</flux:heading>
    <div class="text-center">
        <h3 class="text-xl font-bold text-zinc-800 dark:text-white">{{ config('app.name') }} <span class="font-normal ml-1"> 1.1.0</span></h3>
        <div class="mt-2">
            <p class="text-zinc-800 dark:text-white hyphens-none"><b>El</b>ektronisches <b>S</b>ystem für <b>A</b>bstimmungen</p>
        </div>
        <div class="mt-6">
            <p class="text-zinc-800 dark:text-white mb-2">&copy; 2024 &ndash; {{ date('Y') }} Marc Schlagenhauf</p>
        </div>
    </div>
</flux:modal>
