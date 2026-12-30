<?php

namespace App\Livewire\Admin\Candidates;

use App\Support\AuditLog;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use LdapRecord\LdapRecordException;
use LdapRecord\Models\Entry;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class CandidatesAdd extends Component
{
    public ?string $election = null;

    public ?string $committee = null;

    public ?string $list = null;

    /** @var Collection<int, array<string, mixed>> */
    public Collection $candidates;

    public function mount(): void
    {
        $this->fill([
            'candidates' => collect([[
                'email' => '',
                'faculty' => null,
                'course' => null,
            ]]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'election' => 'required|integer|exists:elections,id',
            'committee' => 'required|integer|exists:committees,id',
            'list' => 'nullable|integer|exists:lists,id',
            'candidates' => 'required|array|min:1',
            'candidates.*.email' => 'required|email|max:255',
            'candidates.*.faculty' => 'required|integer|exists:faculties,id',
            'candidates.*.course' => 'required|integer|exists:courses,id',
        ];
    }

    public function render(): View
    {
        $elections = DB::table('elections')->orderByDesc('id')->get();
        $committees = DB::table('committees')->orderBy('id')->get();
        $lists = DB::table('lists')
            ->where('election', $this->election)
            ->where('committee', $this->committee)
            ->orderBy('id')
            ->get();

        $faculties = DB::table('faculties')->orderBy('id')->get();
        $courses = DB::table('courses')->orderBy('id')->get();

        return view('livewire.admin.candidates.candidates-add', [
            'elections' => $elections,
            'committees' => $committees,
            'lists' => $lists,
            'faculties' => $faculties,
            'courses' => $courses,
        ]);
    }

    public function addCandidate(): void
    {
        $this->candidates->push([
            'email' => '',
            'faculty' => '',
            'course' => '',
        ]);
    }

    public function removeCandidate(int $index): void
    {
        $this->candidates->pull($index);
    }

    public function save(): void
    {
        $this->validate();

        $candidates = $this->candidates->toArray();
        foreach ($candidates as $candidate) {
            try {
                $entry = Entry::where('mail', '=', $candidate['email'])->first();
            } catch (LdapRecordException $e) {
                Log::error('Connecting to LDAP failed.', ['exception' => $e]);
                Flux::toast(variant: 'danger', text: __('admin.ldapUnavailable'));

                return;
            }

            if (! $entry) {
                Log::error($candidate['email'].' not found in LDAP.');

                continue;
            }

            $alreadyCandidate = DB::table('candidates')
                ->where('election', $this->election)
                ->where('committee', $this->committee)
                ->whereRaw('LOWER(email) = LOWER(?)', [$candidate['email']])
                ->exists();

            if ($alreadyCandidate) {
                Log::info($candidate['email'].' is already a candidate for this committee.');

                continue;
            }

            AuditLog::insert('candidates', [
                'election' => $this->election,
                'committee' => $this->committee,
                'lastname' => $entry->getFirstAttribute('sn'),
                'firstname' => $entry->getFirstAttribute('givenname'),
                'email' => $candidate['email'],
                'picture' => null,
                'course' => $candidate['course'],
                'faculty' => $candidate['faculty'],
                'list' => $this->list,
                'answers' => null,
                'candidacy_received' => date('Y-m-d H:i:s'),
                'approved' => false,
                'votes' => null,
                'resigned' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Flux::toast(variant: 'success', text: __('admin.added'));
        $this->redirect('/admin/candidates', navigate: true);
    }
}
