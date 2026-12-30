<?php

use App\Support\RichText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Every column holding formatted texts, as JSON in the shape [DE, EN] -
     * for the answers, each of the two is a list of its own.
     */
    private const array COLUMNS = [
        'elections' => ['infotext'],
        'committees' => ['description'],
        'lists' => ['description'],
        'legal_texts' => ['imprint', 'privacy', 'accessibility'],
        'candidates' => ['answers'],
    ];

    /**
     * The texts used to be written in Markdown and are now edited as HTML.
     * All or nothing: a second pass over half of them would garble that half.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (self::COLUMNS as $table => $columns) {
                foreach (DB::table($table)->orderBy('id')->get(['id', ...$columns]) as $row) {
                    $converted = [];

                    foreach ($columns as $column) {
                        $texts = json_decode($row->{$column} ?? '', true);

                        if (is_array($texts)) {
                            $converted[$column] = json_encode($this->convert($texts), JSON_THROW_ON_ERROR);
                        }
                    }

                    if ($converted !== []) {
                        DB::table($table)->where('id', $row->id)->update($converted);
                    }
                }
            }
        });
    }

    /**
     * Nothing to undo: Markdown allows HTML, so the previous version of the
     * application displays the converted texts as they are.
     */
    public function down(): void
    {
        //
    }

    /**
     * @param  array<mixed>  $texts
     * @return array<mixed>
     */
    private function convert(array $texts): array
    {
        return array_map(fn (mixed $text): mixed => match (true) {
            is_array($text) => $this->convert($text),
            is_string($text) => RichText::clean(Str::markdown($text)),
            default => $text,
        }, $texts);
    }
};
