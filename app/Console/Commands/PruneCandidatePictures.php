<?php

namespace App\Console\Commands;

use App\Support\CandidatePicture;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PruneCandidatePictures extends Command
{
    protected $signature = 'candidates:prune-pictures {--force : Delete the pictures instead of only listing them}';

    protected $description = 'Find pictures on disk that no candidate refers to any more';

    public function handle(): int
    {
        $disk = Storage::disk(CandidatePicture::DISK);

        $used = DB::table('candidates')
            ->whereNotNull('picture')
            ->pluck('picture')
            ->map(fn (string $id): string => CandidatePicture::path($id))
            ->flip();

        // Recent files are left alone: a picture is on disk a moment before
        // its candidate points to it.
        $orphans = collect($disk->files(CandidatePicture::DIRECTORY))
            ->filter(fn (string $path): bool => str_ends_with($path, '.avif')
                && ! $used->has($path)
                && $disk->lastModified($path) < now()->subHour()->getTimestamp());

        foreach ($orphans as $path) {
            $this->line($path);

            if ($this->option('force')) {
                $disk->delete($path);
            }
        }

        $this->info($orphans->count().($this->option('force')
            ? ' picture(s) deleted.'
            : ' unused picture(s) found. Run again with --force to delete them.'));

        return self::SUCCESS;
    }
}
