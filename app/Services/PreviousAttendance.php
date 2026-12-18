<?php

namespace App\Services;

use App\Models\ClassAttendance;
use App\Models\ClassParticipant;
use App\Models\MenteeModuleProgress;
use Illuminate\Support\Collection;

/**
 * Finds modules a mentee already attended in an earlier class, so a repeat invitation
 * does not ask them to confirm attendance again.
 *
 * "Earlier" means the mentee joined that class before this one, so the original class is never flagged.
 */
class PreviousAttendance
{
    /**
     * @param  iterable<\App\Models\ClassModule>  $classModules
     * @return array<int, string> class_module_id => mentor of the most recent earlier class
     */
    public function mentorsByModule(int $userId, iterable $classModules): array
    {
        $participants = ClassParticipant::with('mentorshipClass.training.mentor')
            ->where('user_id', $userId)
            ->get()
            ->keyBy('mentorship_class_id');

        $history = $this->history($userId, $participants);

        $mentors = [];
        foreach ($classModules as $module) {
            $current = $participants->get($module->mentorship_class_id);
            if (! $current) {
                continue;
            }

            $earlier = $history->get($module->program_module_id, collect())
                ->map(fn (int $classId) => $participants->get($classId))
                ->filter(fn (?ClassParticipant $p) => $p && $p->id < $current->id)
                ->sortByDesc('id')
                ->first();

            if ($earlier) {
                $mentor = $earlier->mentorshipClass?->training?->mentor;
                $mentors[$module->id] = $mentor?->full_name ?: ($mentor?->name ?: 'another mentor');
            }
        }

        return $mentors;
    }

    /** Class ids where the mentee attended or completed each program module. */
    private function history(int $userId, Collection $participants): Collection
    {
        $attended = ClassAttendance::with('classModule')
            ->where('user_id', $userId)
            ->whereNotNull('class_module_id')
            ->get()
            ->map(fn (ClassAttendance $a) => $a->classModule);

        $completed = MenteeModuleProgress::with('classModule')
            ->whereIn('class_participant_id', $participants->pluck('id'))
            ->where('status', 'completed')
            ->get()
            ->map(fn (MenteeModuleProgress $p) => $p->classModule);

        return $attended->concat($completed)
            ->filter()
            ->groupBy('program_module_id')
            ->map(fn (Collection $modules) => $modules->pluck('mentorship_class_id')->unique());
    }
}
