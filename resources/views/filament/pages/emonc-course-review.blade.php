@php
    use App\Filament\Pages\EmoncCourseReview as P;
    $modules = $this->modules();
    $m = $this->current();
    $canEdit = $this->canEdit();
    $byType = $m ? $m->contents->where('is_active', true)->groupBy('type') : collect();
@endphp

<x-filament-panels::page>
    <style>
        .cr-card{border:1px solid rgb(229 231 235);border-radius:1rem;background:#fff}
        .dark .cr-card{background:rgb(17 24 39);border-color:rgb(55 65 81)}
        .cr-head{display:flex;align-items:center;gap:.75rem;padding:1rem 1.25rem;cursor:pointer;width:100%;text-align:left}
        .cr-step{flex:none;width:2rem;height:2rem;border-radius:9999px;display:grid;place-items:center;font-weight:700;font-size:.85rem;color:#fff}
        .cr-badge{font-size:.7rem;font-weight:600;padding:.15rem .55rem;border-radius:9999px;background:rgb(243 244 246);color:rgb(55 65 81)}
        .dark .cr-badge{background:rgb(55 65 81);color:rgb(229 231 235)}
        .cr-text{white-space:normal;line-height:1.65;font-size:.95rem}
        .cr-text ul{list-style:disc;padding-left:1.4rem}.cr-text ol{list-style:decimal;padding-left:1.4rem}
        .cr-mod{display:block;width:100%;text-align:left;padding:.55rem .75rem;border-radius:.6rem;font-size:.85rem}
        .cr-mod:hover{background:rgb(243 244 246)}.dark .cr-mod:hover{background:rgb(31 41 55)}
        .cr-mod.on{background:rgb(238 242 255);color:rgb(55 48 163);font-weight:600}
        .dark .cr-mod.on{background:rgb(49 46 129);color:#fff}
        .cr-mini{padding:.2rem .45rem;border-radius:.4rem;border:1px solid rgb(209 213 219);font-size:.8rem;line-height:1}
        .cr-mini:disabled{opacity:.3}
    </style>

    @if (! $m)
        <div class="cr-card p-8 text-center text-gray-500">No EmONC modules found.</div>
    @else
    <div class="grid gap-6 lg:grid-cols-[18rem_1fr]">

        {{-- ───── Module list ───── --}}
        <aside class="cr-card p-3 h-fit lg:sticky lg:top-20" x-data="{ open: window.innerWidth >= 1024 }">
            <button type="button" class="lg:hidden w-full flex justify-between font-semibold p-2" @click="open = !open">
                <span>Modules</span><span x-text="open ? '−' : '+'"></span>
            </button>
            <div x-show="open" x-cloak class="space-y-0.5 max-h-[70vh] overflow-y-auto">
                @foreach ($modules as $mod)
                    <button type="button" wire:click="selectModule({{ $mod->id }})"
                            class="cr-mod {{ $m->id === $mod->id ? 'on' : '' }}">{{ $mod->name }}</button>
                    @foreach ($mod->children as $t)
                        <button type="button" wire:click="selectModule({{ $t->id }})"
                                class="cr-mod ml-4 !text-xs {{ $m->id === $t->id ? 'on' : '' }}">↳ {{ $t->name }}</button>
                    @endforeach
                @endforeach
            </div>
        </aside>

        {{-- ───── Selected module ───── --}}
        <div class="space-y-4 min-w-0" wire:key="mod-{{ $m->id }}">
            <div>
                @if ($m->parent)<div class="text-xs text-gray-500">{{ $m->parent->name }}</div>@endif
                <h2 class="text-xl font-bold">{{ $m->name }}</h2>
                <p class="text-sm text-gray-500 mt-1">
                    This is what a mentee sees, in the same order. Click a section to open it.
                    @if ($canEdit) Use <b>Edit</b> to change it and the arrows to reorder. @endif
                </p>
            </div>

            {{-- 1. Overview --}}
            <section class="cr-card" x-data="{ o: true }">
                <button type="button" class="cr-head" @click="o = !o">
                    <span class="cr-step bg-indigo-600">1</span>
                    <span class="font-semibold flex-1">Overview &amp; learning objectives</span>
                    <span class="text-gray-400" x-text="o ? '▲' : '▼'"></span>
                </button>
                <div x-show="o" x-collapse class="px-5 pb-5 space-y-4">
                    @if ($canEdit)<div class="flex justify-end">{{ ($this->editOverviewAction) }}</div>@endif
                    @if ($m->description)<div class="cr-text">{!! P::fmt($m->description) !!}</div>@endif
                    @if (collect($m->objectives)->isNotEmpty())
                        <div>
                            <div class="font-semibold text-sm mb-1">By the end, the mentee will be able to:</div>
                            <ol class="cr-text list-decimal pl-6 space-y-1">
                                @foreach ($m->objectives as $o)<li>{{ $o }}</li>@endforeach
                            </ol>
                        </div>
                    @endif
                    @if (collect($m->content)->isNotEmpty())
                        <div class="flex flex-wrap gap-2">
                            @foreach ($m->content as $c)
                                <span class="cr-badge">{{ $c['label'] ?? '' }} · {{ $c['duration'] ?? '' }}</span>
                            @endforeach
                        </div>
                    @endif
                    @if ($m->activities->isNotEmpty())
                        <div class="text-sm"><b>Activities:</b> {{ $m->activities->pluck('name')->implode(', ') }}</div>
                    @endif
                </div>
            </section>

            {{-- Reusable renderer for content sections --}}
            @php
                $contentSections = [
                    ['n' => 2, 'type' => 'expected_learning_outcome', 'title' => 'Expected learning outcomes', 'color' => 'bg-emerald-600'],
                    ['n' => 3, 'type' => 'introduction', 'title' => 'Introduction', 'color' => 'bg-sky-600'],
                    ['n' => 4, 'type' => 'video', 'title' => 'Introduction / reference video', 'color' => 'bg-rose-600'],
                ];
            @endphp

            @foreach ($contentSections as $s)
                @php $items = $byType->get($s['type'], collect())->values(); @endphp
                <section class="cr-card" x-data="{ o: false }">
                    <button type="button" class="cr-head" @click="o = !o">
                        <span class="cr-step {{ $s['color'] }}">{{ $s['n'] }}</span>
                        <span class="font-semibold flex-1">{{ $s['title'] }}</span>
                        <span class="cr-badge">{{ $items->count() }}</span>
                        <span class="text-gray-400" x-text="o ? '▲' : '▼'"></span>
                    </button>
                    <div x-show="o" x-collapse x-cloak class="px-5 pb-5 space-y-4">
                        @include('filament.pages.partials.course-review-contents', ['items' => $items, 'canEdit' => $canEdit, 'type' => $s['type']])
                    </div>
                </section>
            @endforeach

            {{-- 5. Tests --}}
            @php $blocks = $this->testBlocks($m); $n = 5; @endphp
            @forelse ($blocks as $b)
                @php $qs = $b['quizzes']->flatMap->questions->where('is_active', true)->values(); $quizId = $b['quizzes']->first()->id; @endphp
                <section class="cr-card" x-data="{ o: false }">
                    <button type="button" class="cr-head" @click="o = !o">
                        <span class="cr-step bg-amber-600">{{ $n++ }}</span>
                        <span class="font-semibold flex-1">{{ $b['label'] }}</span>
                        @if ($b['badge'])<span class="cr-badge">{{ $b['badge'] }}</span>@endif
                        <span class="cr-badge">{{ $qs->count() }} questions</span>
                        <span class="text-gray-400" x-text="o ? '▲' : '▼'"></span>
                    </button>
                    <div x-show="o" x-collapse x-cloak class="px-5 pb-5 space-y-3">
                        @if ($b['quizzes']->first()->pass_mark_percentage)
                            <div class="text-xs text-gray-500">Pass mark {{ rtrim(rtrim($b['quizzes']->first()->pass_mark_percentage, '0'), '.') }}%@if ($b['quizzes']->first()->time_limit_minutes) · {{ $b['quizzes']->first()->time_limit_minutes }} minutes @endif</div>
                        @endif
                        @foreach ($qs as $i => $q)
                            <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4" wire:key="q-{{ $q->id }}">
                                <div class="flex items-start gap-3">
                                    <span class="font-bold text-gray-400">{{ $i + 1 }}.</span>
                                    <div class="flex-1 cr-text font-medium">{!! P::fmt($q->question_text) !!}</div>
                                    @if ($canEdit)
                                    <div class="flex items-center gap-1 flex-none">
                                        <button class="cr-mini" wire:click="move('question', {{ $q->id }}, 'up')" @disabled($i === 0) title="Move up">↑</button>
                                        <button class="cr-mini" wire:click="move('question', {{ $q->id }}, 'down')" @disabled($i === $qs->count() - 1) title="Move down">↓</button>
                                        {{ ($this->editQuestionAction)(['id' => $q->id]) }}
                                        <button class="cr-mini text-red-600" wire:click="deleteQuestion({{ $q->id }})" wire:confirm="Remove this question?" title="Remove">✕</button>
                                    </div>
                                    @endif
                                </div>
                                <ul class="mt-2 ml-7 space-y-1 text-sm">
                                    @foreach ($q->options as $o)
                                        <li class="{{ $o->is_correct ? 'text-emerald-700 dark:text-emerald-400 font-semibold' : '' }}">
                                            {{ chr(65 + $loop->index) }}. {{ $o->option_text }} @if ($o->is_correct) ✓ @endif
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($q->explanation)<div class="mt-2 ml-7 text-xs text-gray-500">Explanation: {!! P::fmt($q->explanation) !!}</div>@endif
                            </div>
                        @endforeach
                        @if ($canEdit)
                            {{ ($this->editQuestionAction)(['quiz' => $quizId])->label('+ Add a question')->icon('heroicon-o-plus')->outlined() }}
                        @endif
                    </div>
                </section>
            @empty
                <div class="cr-card p-4 text-sm text-gray-500">No pre/post test set up for this module.</div>
            @endforelse

            {{-- Case scenarios --}}
            @foreach ([['case_scenario', 'Case scenario', 'bg-orange-600'], ['case_scenario_progression', 'Case scenario progression', 'bg-orange-500']] as [$type, $title, $color])
                @php $items = $byType->get($type, collect())->values(); @endphp
                @if ($items->isNotEmpty())
                <section class="cr-card" x-data="{ o: false }">
                    <button type="button" class="cr-head" @click="o = !o">
                        <span class="cr-step {{ $color }}">{{ $n++ }}</span>
                        <span class="font-semibold flex-1">{{ $title }}</span>
                        <span class="cr-badge">{{ $items->count() }}</span>
                        <span class="text-gray-400" x-text="o ? '▲' : '▼'"></span>
                    </button>
                    <div x-show="o" x-collapse x-cloak class="px-5 pb-5 space-y-4">
                        @include('filament.pages.partials.course-review-contents', ['items' => $items, 'canEdit' => $canEdit, 'type' => $type])
                    </div>
                </section>
                @endif
            @endforeach
        </div>
    </div>
    @endif

    <x-filament-actions::modals />
</x-filament-panels::page>
