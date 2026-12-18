<?php

namespace Tests\Feature;

use App\Models\ClassModule;
use App\Models\ClassParticipant;
use App\Models\MenteeModuleProgress;
use App\Models\MentorshipClass;
use App\Models\Program;
use App\Models\ProgramModule;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MenteeVideoLinkTest extends TestCase
{
    use RefreshDatabase;

    public static function links(): array
    {
        return [
            'drive link' => ['https://drive.google.com/file/d/abc/view?usp=sharing', 'https://drive.google.com/file/d/abc/view?usp=sharing'],
            'no scheme' => ['drive.google.com/file/d/abc', 'https://drive.google.com/file/d/abc'],
            'script text is made harmless' => ['javascript:alert(1)', 'https://javascript:alert(1)'],
        ];
    }

    #[DataProvider('links')]
    public function test_a_submitted_link_is_saved(string $input, string $saved): void
    {
        $mentee = User::factory()->create();
        $program = Program::factory()->create();
        $training = Training::factory()->facilityMentorship()->create(['program_id' => $program->id]);
        $class = MentorshipClass::factory()->create(['training_id' => $training->id, 'status' => 'active']);
        $module = ClassModule::factory()->create([
            'mentorship_class_id' => $class->id,
            'program_module_id' => ProgramModule::factory()->create(['program_id' => $program->id])->id,
            'status' => 'in_progress',
        ]);
        ClassParticipant::factory()->create(['mentorship_class_id' => $class->id, 'user_id' => $mentee->id, 'status' => 'active']);

        $this->actingAs($mentee)
            ->post(route('mentee.class.video.upload', [$class->id, $module->id]), [
                'video_input_type' => 'link',
                'hands_on_video_link' => $input,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($saved, MenteeModuleProgress::sole()->hands_on_video_url);
    }
}
