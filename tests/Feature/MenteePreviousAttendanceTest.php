<?php

namespace Tests\Feature;

use App\Filament\Pages\MenteeDashboard;
use App\Models\ClassAttendance;
use App\Models\ClassModule;
use App\Models\ClassParticipant;
use App\Models\MenteeModuleProgress;
use App\Models\MentorshipClass;
use App\Models\Program;
use App\Models\ProgramModule;
use App\Models\Training;
use App\Models\User;
use App\Services\PreviousAttendance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class MenteePreviousAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $mentee;

    private ProgramModule $programModule;

    private ClassModule $first;

    private ClassModule $second;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mentee = User::factory()->create();
        Permission::firstOrCreate(['name' => 'page_MenteeDashboard', 'guard_name' => 'web']);
        $this->mentee->givePermissionTo('page_MenteeDashboard');

        $program = Program::factory()->create(['name' => 'Newborn Care']);
        $this->programModule = ProgramModule::factory()->create(['program_id' => $program->id]);
        $this->first = $this->invite($program, 'Grace');
        ClassAttendance::create([
            'class_id' => $this->first->mentorship_class_id,
            'class_module_id' => $this->first->id,
            'user_id' => $this->mentee->id,
            'marked_by' => $this->mentee->id,
            'marked_at' => now()->subMonth(),
            'source' => 'manual',
        ]);
        $this->second = $this->invite($program, 'Peter');
        $this->actingAs($this->mentee);
    }

    private function invite(Program $program, string $mentorName): ClassModule
    {
        $mentor = User::factory()->create(['first_name' => $mentorName, 'last_name' => 'Mentor']);
        $training = Training::factory()->facilityMentorship()->create(['program_id' => $program->id, 'mentor_id' => $mentor->id]);
        $class = MentorshipClass::factory()->create(['training_id' => $training->id, 'status' => 'active']);
        $module = ClassModule::factory()->create([
            'mentorship_class_id' => $class->id,
            'program_module_id' => $this->programModule->id,
            'status' => 'in_progress',
            'attendance_link_active' => true,
            'attendance_token' => 'token-'.strtolower($mentorName),
        ]);
        $participant = ClassParticipant::factory()->create([
            'mentorship_class_id' => $class->id,
            'user_id' => $this->mentee->id,
            'status' => 'active',
        ]);
        MenteeModuleProgress::create([
            'class_participant_id' => $participant->id,
            'class_module_id' => $module->id,
            'status' => 'not_started',
        ]);

        return $module;
    }

    public function test_only_the_repeat_invitation_is_flagged_with_the_earlier_mentor(): void
    {
        $mentors = app(PreviousAttendance::class)->mentorsByModule($this->mentee->id, [$this->first, $this->second]);

        $this->assertSame([$this->second->id], array_keys($mentors));
        $this->assertStringContainsString('Grace', $mentors[$this->second->id]);
    }

    public function test_dashboard_disables_the_buttons_and_names_the_earlier_mentor(): void
    {
        Livewire::test(MenteeDashboard::class)
            ->assertSee('Previously attended this class under')
            ->assertSee('Grace')
            ->assertDontSeeHtml(route('module.attend', ['token' => 'token-peter']))
            ->assertNotSet('nextAction.label', 'Confirm Attendance');
    }

    public function test_class_page_shows_the_note_and_no_confirm_link(): void
    {
        $this->get(route('mentee.class.progress', ['class' => $this->second->mentorship_class_id]))
            ->assertOk()
            ->assertSee('Previously attended this class under')
            ->assertDontSee(route('module.attendance', ['token' => 'token-peter']));
    }

    public function test_attendance_links_do_not_record_a_repeat_attendance(): void
    {
        $this->get(route('module.attend', ['token' => 'token-peter']))->assertOk()->assertSee('Previously Attended');
        $this->get(route('module.attendance', ['token' => 'token-peter']))->assertRedirect();

        $this->assertSame(0, ClassAttendance::where('class_module_id', $this->second->id)->count());
    }
}
