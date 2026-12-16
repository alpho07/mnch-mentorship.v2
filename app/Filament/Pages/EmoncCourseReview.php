<?php

namespace App\Filament\Pages;

use App\Models\ModuleRubric;
use App\Models\Program;
use App\Models\ProgramModule;
use App\Models\ProgramModuleContent;
use App\Models\ProgramModuleQuiz;
use App\Models\QuizQuestion;
use App\Models\RubricItem;
use App\Support\ProgramArea;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

/**
 * "Course Review" — shows each EmONC module the way a mentee sees it
 * (overview → introduction → video → pre-test → case scenarios → post-test)
 * with an Edit button and up/down reordering on every section, built for
 * non-technical reviewers.
 */
class EmoncCourseReview extends Page
{
    protected static string $view = 'filament.pages.emonc-course-review';

    protected static ?string $slug = 'emonc-course-review';

    protected static ?string $title = 'EmONC Course Review';

    protected static ?string $navigationGroup = 'Curriculum';

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationLabel = 'Course Review (EmONC)';

    protected static ?int $navigationSort = 20;

    public ?int $moduleId = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user || ! \App\Models\Setting::getBool(\App\Models\Setting::COURSE_REVIEW_ENABLED, true)) {
            return false;
        }

        if (ProgramArea::forUser($user) === ProgramArea::NEWBORN_CHILD) {
            return false;
        }

        return $user->can('view_any_program::module');
    }

    public function mount(): void
    {
        $this->moduleId = (int) request()->query('module') ?: $this->modules()->first()?->id;
    }

    public function selectModule(int $id): void
    {
        $this->moduleId = $id;
    }

    // ───────────────────────────── data ─────────────────────────────

    private function programIds(): array
    {
        return Program::query()->get()->filter->isEmonc()->pluck('id')->all();
    }

    /** Top-level modules with their tracks, in order. */
    public function modules()
    {
        return ProgramModule::query()
            ->whereIn('program_id', $this->programIds())
            ->whereNull('parent_id')
            ->with([
                'contents' => fn ($q) => $q->where('is_active', true),
                'rubrics.items' => fn ($q) => $q->where('is_active', true),
                'quizzes.questions' => fn ($q) => $q->where('is_active', true),
                'children.contents' => fn ($q) => $q->where('is_active', true),
                'children.rubrics.items' => fn ($q) => $q->where('is_active', true),
                'children.quizzes.questions' => fn ($q) => $q->where('is_active', true),
            ])
            ->orderBy('order_sequence')->orderBy('id')
            ->get();
    }

    /** How complete a module's content is: each expected section is either filled in or missing. */
    public function progress(ProgramModule $m): array
    {
        $has = fn (string $type) => $m->contents->where('type', $type)->filter(fn ($c) => filled(trim(strip_tags((string) $c->content))) || filled($c->video_url))->isNotEmpty();

        $checks = [
            'Overview' => filled($m->description) || collect($m->objectives)->isNotEmpty(),
            'Learning outcomes' => $has('expected_learning_outcome'),
            'Introduction' => $has('introduction'),
            'Case scenario' => $has('case_scenario'),
            'Video' => $m->contents->where('type', 'video')->filter(fn ($c) => filled($c->video_url))->isNotEmpty(),
            'Rubric' => $m->rubrics->flatMap->items->isNotEmpty(),
            'Test questions' => $m->quizzes->flatMap->questions->isNotEmpty(),
        ];

        $done = count(array_filter($checks));

        return [
            'done' => $done,
            'total' => count($checks),
            'pct' => (int) round($done / count($checks) * 100),
            'missing' => array_keys(array_filter($checks, fn ($v) => ! $v)),
        ];
    }

    public function current(): ?ProgramModule
    {
        if (! $this->moduleId) {
            return null;
        }

        return ProgramModule::query()
            ->whereIn('program_id', $this->programIds())
            ->with(['parent', 'contents', 'quizzes.questions.options', 'activities', 'rubrics.items' => fn ($q) => $q->where('is_active', true)])
            ->find($this->moduleId);
    }

    /** Pre/post test blocks, mirroring what the mentee app serves. */
    public function testBlocks(ProgramModule $module): array
    {
        $both = $module->quizzes->filter(fn ($q) => $q->type === 'both')->values();
        $pre = $module->quizzes->filter(fn ($q) => $q->type === 'pre_test')->values();
        $post = $module->quizzes->filter(fn ($q) => $q->type === 'post_test')->values();

        $sig = fn ($quizzes) => $quizzes->flatMap->questions->pluck('question_text')
            ->map(fn ($t) => trim(strip_tags((string) $t)))->sort()->values()->all();

        $blocks = [];
        foreach ($both as $q) {
            $blocks[] = ['key' => 'both-'.$q->id, 'label' => 'Pre-test & Post-test (same questions)', 'badge' => 'Same questions before and after', 'quizzes' => collect([$q])];
        }
        if ($pre->isNotEmpty()) {
            $blocks[] = ['key' => 'pre', 'label' => 'Pre-test', 'badge' => null, 'quizzes' => $pre];
        }
        if ($post->isNotEmpty()) {
            $same = $pre->isNotEmpty() && $sig($pre) === $sig($post);
            $blocks[] = ['key' => 'post', 'label' => 'Post-test', 'badge' => $same ? 'Same questions as the pre-test' : 'Different from the pre-test', 'quizzes' => $post];
        }

        return $blocks;
    }

    public static function isHtml(?string $text): bool
    {
        return $text !== null && $text !== strip_tags($text);
    }

    public static function fmt(?string $text): string
    {
        $text = (string) $text;
        if (self::isHtml($text)) {
            return strip_tags($text, '<p><br><ul><ol><li><strong><b><em><i><u><h1><h2><h3><h4><a><table><thead><tbody><tr><td><th>');
        }

        return nl2br(e($text));
    }

    // ─────────────────────────── reordering ───────────────────────────

    public function canEdit(): bool
    {
        return (bool) auth()->user()?->can('update_program::module');
    }

    private function guard(): void
    {
        abort_unless($this->canEdit(), 403);
    }

    public function move(string $kind, int $id, string $direction): void
    {
        $this->guard();
        [$model, $scope] = match ($kind) {
            'content' => [ProgramModuleContent::class, fn ($r) => ['program_module_id', $r->program_module_id]],
            'question' => [QuizQuestion::class, fn ($r) => ['program_module_quiz_id', $r->program_module_quiz_id]],
            'rubric_item' => [RubricItem::class, fn ($r) => ['module_rubric_id', $r->module_rubric_id]],
            default => abort(404),
        };

        $record = $model::findOrFail($id);
        [$col, $val] = $scope($record);

        DB::transaction(function () use ($model, $col, $val, $record, $direction, $kind) {
            $siblings = $model::where($col, $val)
                ->when($kind === 'content', fn ($q) => $q->where('type', $record->type))
                ->when($kind === 'rubric_item', fn ($q) => $q->where('is_active', true))
                ->orderBy('order_sequence')->orderBy('id')->get()->values();

            $i = $siblings->search(fn ($s) => $s->id === $record->id);
            $j = $direction === 'up' ? $i - 1 : $i + 1;
            if ($i === false || $j < 0 || $j >= $siblings->count()) {
                return;
            }

            $moved = $siblings->splice($i, 1)->first();
            $siblings->splice($j, 0, [$moved]);
            foreach ($siblings->values() as $n => $s) {
                $s->update(['order_sequence' => $n + 1]);
            }
        });
    }

    // ───────────────────────────── actions ─────────────────────────────

    public function editOverviewAction(): Action
    {
        return Action::make('editOverview')
            ->label('Edit')->icon('heroicon-o-pencil-square')->color('primary')->size('sm')
            ->modalHeading('Edit module overview')->slideOver()->modalWidth('3xl')
            ->fillForm(function () {
                $m = ProgramModule::find($this->moduleId);

                return [
                    'name' => $m->name,
                    'description' => $m->description,
                    'objectives' => collect($m->objectives ?? [])->map(fn ($o) => ['text' => $o])->all(),
                ];
            })
            ->form([
                Forms\Components\TextInput::make('name')->label('Module title')->required()->maxLength(255),
                Forms\Components\Textarea::make('description')->label('Overview / description')->rows(5),
                Forms\Components\Repeater::make('objectives')->label('Learning objectives')
                    ->schema([Forms\Components\Textarea::make('text')->hiddenLabel()->rows(2)->required()])
                    ->reorderableWithButtons()->addActionLabel('Add an objective')->defaultItems(0),
            ])
            ->action(function (array $data) {
                $this->guard();
                ProgramModule::findOrFail($this->moduleId)->update([
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'objectives' => collect($data['objectives'] ?? [])->pluck('text')->filter()->values()->all(),
                ]);
                $this->saved('Overview saved');
            });
    }

    public function editContentAction(): Action
    {
        return Action::make('editContent')
            ->label('Edit')->icon('heroicon-o-pencil-square')->color('primary')->size('sm')
            ->modalHeading(fn (array $arguments) => $arguments['id'] ?? null ? 'Edit section' : 'Add a section')
            ->slideOver()->modalWidth('4xl')
            ->fillForm(function (array $arguments) {
                if (empty($arguments['id'])) {
                    return ['type' => $arguments['type'] ?? 'introduction'];
                }
                $c = ProgramModuleContent::findOrFail($arguments['id']);

                return [
                    'type' => $c->type,
                    'title' => $c->title,
                    'video_url' => $c->video_url,
                    'text' => $c->content,
                    'html' => self::isHtml($c->content),
                ];
            })
            ->form(fn (array $arguments) => [
                Forms\Components\Hidden::make('type'),
                Forms\Components\Hidden::make('html'),
                Forms\Components\TextInput::make('title')->label('Title')->required()->maxLength(255),
                Forms\Components\TextInput::make('video_url')->label('Video link (YouTube)')->url()
                    ->visible(fn (Forms\Get $get) => $get('type') === 'video'),
                Forms\Components\RichEditor::make('text')->label('Text')
                    ->visible(fn (Forms\Get $get) => $get('type') !== 'video' && $get('html')),
                Forms\Components\Textarea::make('text')->label('Text')->rows(16)
                    ->visible(fn (Forms\Get $get) => $get('type') !== 'video' && ! $get('html')),
            ])
            ->action(function (array $data, array $arguments) {
                $this->guard();
                $payload = [
                    'title' => $data['title'],
                    'video_url' => $data['video_url'] ?? null,
                    'content' => $data['text'] ?? null,
                ];
                if (! empty($arguments['id'])) {
                    ProgramModuleContent::findOrFail($arguments['id'])->update($payload);
                } else {
                    $max = ProgramModuleContent::where('program_module_id', $this->moduleId)->max('order_sequence') ?? 0;
                    ProgramModuleContent::create($payload + [
                        'program_module_id' => $this->moduleId,
                        'type' => $data['type'],
                        'order_sequence' => $max + 1,
                        'is_active' => true,
                    ]);
                }
                $this->saved('Saved');
            });
    }

    public function editQuestionAction(): Action
    {
        return Action::make('editQuestion')
            ->label('Edit')->icon('heroicon-o-pencil-square')->color('primary')->size('sm')
            ->modalHeading(fn (array $arguments) => ! empty($arguments['id']) ? 'Edit question' : 'Add a question')
            ->modalDescription(fn (array $arguments) => $this->sharedWarning($arguments))
            ->slideOver()->modalWidth('3xl')
            ->fillForm(function (array $arguments) {
                if (empty($arguments['id'])) {
                    return ['options' => [['option_text' => '', 'is_correct' => true], ['option_text' => '', 'is_correct' => false]]];
                }
                $q = QuizQuestion::with('options')->findOrFail($arguments['id']);

                return [
                    'question_text' => $q->question_text,
                    'explanation' => $q->explanation,
                    'options' => $q->options->map(fn ($o) => ['id' => $o->id, 'option_text' => $o->option_text, 'is_correct' => $o->is_correct])->all(),
                ];
            })
            ->form([
                Forms\Components\Textarea::make('question_text')->label('Question')->rows(3)->required(),
                Forms\Components\Repeater::make('options')->label('Answer choices')
                    ->helperText('Tick "Correct answer" on exactly one choice. Use the arrows to reorder.')
                    ->schema([
                        Forms\Components\Hidden::make('id'),
                        Forms\Components\TextInput::make('option_text')->hiddenLabel()->placeholder('Answer text')->required(),
                        Forms\Components\Toggle::make('is_correct')->label('Correct answer')->inline(),
                    ])
                    ->columns(['default' => 1, 'sm' => 2])
                    ->reorderableWithButtons()->addActionLabel('Add a choice')->minItems(2)->maxItems(8)
                    ->rules([fn () => function (string $a, $value, \Closure $fail) {
                        if (collect($value)->where('is_correct', true)->count() !== 1) {
                            $fail('Please mark exactly one choice as the correct answer.');
                        }
                    }]),
                Forms\Components\Textarea::make('explanation')->label('Explanation shown after answering (optional)')->rows(3),
            ])
            ->action(function (array $data, array $arguments) {
                $this->guard();
                DB::transaction(function () use ($data, $arguments) {
                    if (! empty($arguments['id'])) {
                        $q = QuizQuestion::findOrFail($arguments['id']);
                        $q->update(['question_text' => $data['question_text'], 'explanation' => $data['explanation']]);
                    } else {
                        $max = QuizQuestion::where('program_module_quiz_id', $arguments['quiz'])->max('order_sequence') ?? 0;
                        $q = QuizQuestion::create([
                            'program_module_quiz_id' => $arguments['quiz'],
                            'question_text' => $data['question_text'],
                            'explanation' => $data['explanation'],
                            'order_sequence' => $max + 1,
                            'is_active' => true,
                        ]);
                    }

                    // Update in place (keeps answer history); only remove choices dropped here and never answered.
                    $keep = [];
                    foreach (array_values($data['options']) as $n => $o) {
                        $fields = ['option_text' => $o['option_text'], 'is_correct' => (bool) $o['is_correct'], 'order_sequence' => $n + 1];
                        $opt = ! empty($o['id']) ? $q->options()->where('id', $o['id'])->first() : null;
                        $opt ? $opt->update($fields) : ($opt = $q->options()->create($fields));
                        $keep[] = $opt->id;
                    }
                    $q->options()->whereNotIn('id', $keep)->whereDoesntHave('responses')->delete();
                });
                $this->saved('Question saved');
            });
    }

    public function editRubricAction(): Action
    {
        return Action::make('editRubric')
            ->label('Edit rubric')->icon('heroicon-o-pencil-square')->color('primary')->size('sm')
            ->modalHeading('Edit rubric definition')
            ->modalDescription('The checklist items are edited separately below. Total marks follow the number of checklist items.')
            ->slideOver()->modalWidth('3xl')
            ->fillForm(function (array $arguments) {
                $r = ModuleRubric::findOrFail($arguments['id']);

                return [
                    'title' => $r->title,
                    'description' => $r->description,
                    'case_scenario' => $r->case_scenario,
                    'pass_marks' => $r->pass_marks,
                    'equipment' => collect($r->equipment_supplies ?? [])->map(fn ($t) => ['text' => $t])->all(),
                    'debrief' => collect($r->debrief_questions ?? [])->map(fn ($t) => ['text' => $t])->all(),
                ];
            })
            ->form([
                Forms\Components\TextInput::make('title')->label('Rubric title')->required()->maxLength(255),
                Forms\Components\Textarea::make('description')->label('What this rubric assesses')->rows(3),
                Forms\Components\Textarea::make('case_scenario')->label('Scenario and task given to the mentee')->rows(6),
                Forms\Components\TextInput::make('pass_marks')->label('Pass mark (number of items the mentee must get right)')->numeric()->minValue(0)->required(),
                Forms\Components\Repeater::make('equipment')->label('Equipment and supplies')
                    ->schema([Forms\Components\TextInput::make('text')->hiddenLabel()->required()])
                    ->reorderableWithButtons()->addActionLabel('Add an item')->defaultItems(0),
                Forms\Components\Repeater::make('debrief')->label('Debrief questions')
                    ->schema([Forms\Components\Textarea::make('text')->hiddenLabel()->rows(2)->required()])
                    ->reorderableWithButtons()->addActionLabel('Add a question')->defaultItems(0),
            ])
            ->action(function (array $data, array $arguments) {
                $this->guard();
                $r = ModuleRubric::findOrFail($arguments['id']);
                $r->update([
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'case_scenario' => $data['case_scenario'],
                    'pass_marks' => $data['pass_marks'],
                    'equipment_supplies' => collect($data['equipment'] ?? [])->pluck('text')->filter()->values()->all(),
                    'debrief_questions' => collect($data['debrief'] ?? [])->pluck('text')->filter()->values()->all(),
                ]);
                $this->syncRubricTotals($r);
                $this->saved('Rubric saved');
            });
    }

    public function editRubricItemAction(): Action
    {
        return Action::make('editRubricItem')
            ->label('Edit')->icon('heroicon-o-pencil-square')->color('primary')->size('sm')
            ->modalHeading(fn (array $arguments) => ! empty($arguments['id']) ? 'Edit checklist item' : 'Add a checklist item')
            ->modalDescription('Each item is scored Yes (1) or No (0). Changing the number of items changes the rubric total.')
            ->slideOver()->modalWidth('2xl')
            ->fillForm(fn (array $arguments) => empty($arguments['id']) ? [] : RubricItem::findOrFail($arguments['id'])->only(['description', 'guidance']))
            ->form([
                Forms\Components\Textarea::make('description')->label('What the mentee must do')->rows(3)->required(),
                Forms\Components\Textarea::make('guidance')->label('Note for the assessor (optional)')->rows(3),
            ])
            ->action(function (array $data, array $arguments) {
                $this->guard();
                if (! empty($arguments['id'])) {
                    $item = RubricItem::findOrFail($arguments['id']);
                    $item->update($data);
                } else {
                    $max = RubricItem::where('module_rubric_id', $arguments['rubric'])->max('order_sequence') ?? 0;
                    $item = RubricItem::create($data + ['module_rubric_id' => $arguments['rubric'], 'order_sequence' => $max + 1, 'is_active' => true]);
                }
                $this->syncRubricTotals($item->rubric);
                $this->saved('Checklist item saved');
            });
    }

    public function deleteRubricItem(int $id): void
    {
        $this->guard();
        $item = RubricItem::findOrFail($id);
        $rubric = $item->rubric;
        if ($item->responses()->exists()) {
            $item->update(['is_active' => false]);
            $msg = 'Assessors have already scored this item, so it was hidden instead of deleted';
        } else {
            $item->delete();
            $msg = 'Checklist item removed';
        }
        $this->syncRubricTotals($rubric);
        $this->saved($msg);
    }

    /** Total marks = number of active checklist items (1 mark each); keep pass mark within range. */
    private function syncRubricTotals(ModuleRubric $r): void
    {
        $total = $r->items()->where('is_active', true)->count();
        $pass = min((int) $r->pass_marks, $total);
        $r->update([
            'total_marks' => $total,
            'pass_marks' => $pass,
            'pass_percentage' => $total > 0 ? round($pass / $total * 100, 2) : 0,
        ]);
    }

    public function deleteQuestion(int $id): void
    {
        $this->guard();
        $q = QuizQuestion::findOrFail($id);
        if ($q->responses()->exists()) {
            $q->update(['is_active' => false]);
            $this->saved('Mentees have already answered this question, so it was hidden instead of deleted');

            return;
        }
        $q->options()->delete();
        $q->delete();
        $this->saved('Question removed');
    }

    public function deleteContent(int $id): void
    {
        $this->guard();
        ProgramModuleContent::findOrFail($id)->delete();
        $this->saved('Section removed');
    }

    private function sharedWarning(array $arguments): ?string
    {
        $quiz = ProgramModuleQuiz::find($arguments['quiz'] ?? QuizQuestion::find($arguments['id'] ?? 0)?->program_module_quiz_id);

        return $quiz?->type === 'both'
            ? 'This test is used for BOTH the pre-test and the post-test, so your change appears in both.'
            : null;
    }

    private function saved(string $title): void
    {
        Notification::make()->title($title)->success()->send();
    }
}
