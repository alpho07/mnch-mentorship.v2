@php
    use App\Filament\Pages\EmoncCourseReview as P;
    $modules = $this->modules();
    $m = $this->current();
    $canEdit = $this->canEdit();
    $byType = $m ? $m->contents->where('is_active', true)->groupBy('type') : collect();
    $n = 0;
@endphp

<x-filament-panels::page>
    <style>
        .cr { --cr-line:#e2e8f0; --cr-soft:#f8fafc; --cr-ink:#0f172a; --cr-mute:#64748b; --cr-card:#fff; --cr-accent:#4f46e5;
              font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; color:var(--cr-ink); }
        .dark .cr { --cr-line:#334155; --cr-soft:#1e293b; --cr-ink:#f1f5f9; --cr-mute:#94a3b8; --cr-card:#0f172a; --cr-accent:#818cf8; }
        .cr *{box-sizing:border-box}
        .cr-grid{display:grid;gap:1.5rem;grid-template-columns:1fr}
        @media(min-width:1024px){.cr-grid{grid-template-columns:19rem minmax(0,1fr);align-items:start}}

        /* module list */
        .cr-side{background:var(--cr-card);border:1px solid var(--cr-line);border-radius:1.1rem;padding:1rem;box-shadow:0 1px 3px rgba(15,23,42,.06)}
        @media(min-width:1024px){.cr-side{position:sticky;top:5rem}}
        .cr-side-title{font-size:.7rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--cr-mute);padding:.25rem .5rem .6rem}
        .cr-list{display:flex;flex-direction:column;gap:.2rem;max-height:68vh;overflow-y:auto;padding-right:.15rem}
        .cr-mod{display:block;width:100%;text-align:left;padding:.65rem .8rem;border-radius:.7rem;font-size:.875rem;line-height:1.35;border:1px solid transparent;color:var(--cr-ink);transition:.15s}
        .cr-mod:hover{background:var(--cr-soft);border-color:var(--cr-line)}
        .cr-bar{height:.4rem;border-radius:9999px;background:rgba(100,116,139,.25);overflow:hidden;margin-top:.45rem}
        .cr-bar>i{display:block;height:100%;border-radius:9999px;transition:width .3s}
        .cr-pct{float:right;font-size:.72rem;font-weight:700;opacity:.85}
        .cr-hero .cr-bar{background:rgba(255,255,255,.25);height:.6rem;max-width:30rem;margin-top:.9rem}
        .cr-hero .cr-bar>i{background:#fff}
        .cr-mod.on{background:var(--cr-accent);color:#fff;font-weight:600;box-shadow:0 4px 10px rgba(79,70,229,.3)}
        .cr-mod.sub{margin-left:1.1rem;width:calc(100% - 1.1rem);font-size:.8rem;color:var(--cr-mute);padding:.5rem .7rem}
        .cr-mod.sub.on{color:#fff}

        /* header */
        .cr-hero{background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;border-radius:1.1rem;padding:1.5rem 1.75rem;box-shadow:0 8px 24px rgba(79,70,229,.25)}
        .cr-hero small{opacity:.8;font-size:.78rem;letter-spacing:.04em}
        .cr-hero h2{font-size:1.5rem;font-weight:800;line-height:1.25;margin:.2rem 0 .5rem}
        .cr-hero p{font-size:.88rem;opacity:.92;line-height:1.55;max-width:46rem}

        /* sections */
        .cr-stack{display:flex;flex-direction:column;gap:1rem;margin-top:1.25rem}
        .cr-sec{background:var(--cr-card);border:1px solid var(--cr-line);border-left-width:5px;border-radius:1.1rem;box-shadow:0 1px 3px rgba(15,23,42,.06);overflow:hidden;transition:box-shadow .15s}
        .cr-sec:hover{box-shadow:0 6px 18px rgba(15,23,42,.1)}
        .cr-head{display:flex;align-items:center;gap:.9rem;width:100%;padding:1.1rem 1.4rem;text-align:left;cursor:pointer;background:transparent}
        .cr-step{flex:none;width:2.2rem;height:2.2rem;border-radius:.7rem;display:grid;place-items:center;font-weight:800;font-size:.9rem;color:#fff}
        .cr-title{flex:1;font-size:1.02rem;font-weight:700;letter-spacing:-.005em}
        .cr-badge{font-size:.72rem;font-weight:600;padding:.25rem .65rem;border-radius:9999px;background:var(--cr-soft);color:var(--cr-mute);border:1px solid var(--cr-line);white-space:nowrap}
        .cr-chev{color:var(--cr-mute);font-size:.8rem;width:1.2rem;text-align:center}
        .cr-body{padding:.25rem 1.4rem 1.4rem;border-top:1px solid var(--cr-line);display:flex;flex-direction:column;gap:1rem;padding-top:1.2rem}
        .cr-toolbar{display:flex;justify-content:flex-end;gap:.5rem}

        /* items (notes, questions) */
        .cr-item{background:var(--cr-soft);border:1px solid var(--cr-line);border-radius:.9rem;padding:1.1rem 1.25rem}
        .cr-item-head{display:flex;align-items:flex-start;gap:.75rem;margin-bottom:.6rem}
        .cr-item-title{flex:1;font-weight:700;font-size:.98rem}
        .cr-text{font-size:.94rem;line-height:1.75;color:var(--cr-ink)}
        .cr-text ul{list-style:disc;padding-left:1.4rem}.cr-text ol{list-style:decimal;padding-left:1.4rem}.cr-text p{margin-bottom:.6rem}
        .cr-tools{display:flex;align-items:center;gap:.35rem;flex:none}
        .cr-mini{min-width:2rem;height:2rem;padding:0 .55rem;border-radius:.55rem;border:1px solid var(--cr-line);background:var(--cr-card);font-size:.85rem;font-weight:600;color:var(--cr-ink);transition:.15s}
        .cr-mini:hover:not(:disabled){border-color:var(--cr-accent);color:var(--cr-accent)}
        .cr-mini:disabled{opacity:.3;cursor:not-allowed}
        .cr-mini.del:hover:not(:disabled){border-color:#dc2626;color:#dc2626}
        .cr-obj{counter-reset:o;display:flex;flex-direction:column;gap:.5rem}
        .cr-obj li{counter-increment:o;display:flex;gap:.7rem;background:var(--cr-soft);border:1px solid var(--cr-line);border-radius:.7rem;padding:.6rem .85rem;font-size:.92rem;line-height:1.55}
        .cr-obj li::before{content:counter(o);flex:none;width:1.5rem;height:1.5rem;border-radius:9999px;background:var(--cr-accent);color:#fff;font-size:.75rem;font-weight:700;display:grid;place-items:center;margin-top:.1rem}

        /* questions */
        .cr-q-num{flex:none;width:1.9rem;height:1.9rem;border-radius:9999px;background:#fef3c7;color:#92400e;font-weight:800;font-size:.8rem;display:grid;place-items:center}
        .cr-opts{list-style:none;margin:.7rem 0 0 2.65rem;display:flex;flex-direction:column;gap:.4rem}
        .cr-opt{display:flex;gap:.6rem;align-items:flex-start;padding:.5rem .75rem;border-radius:.6rem;border:1px solid var(--cr-line);background:var(--cr-card);font-size:.9rem}
        .cr-opt.ok{border-color:#10b981;background:rgba(16,185,129,.1);font-weight:600}
        .cr-opt b{flex:none;color:var(--cr-mute);width:1.2rem}
        .cr-expl{margin:.7rem 0 0 2.65rem;font-size:.82rem;color:var(--cr-mute);line-height:1.6}
        .cr-meta{display:flex;flex-wrap:wrap;gap:.5rem}
        .cr-video{aspect-ratio:16/9;width:100%;max-width:44rem;border-radius:.9rem;overflow:hidden;border:1px solid var(--cr-line);background:#000}
        .cr-empty{padding:1.2rem;text-align:center;font-size:.88rem;color:var(--cr-mute);border:2px dashed var(--cr-line);border-radius:.9rem}
        .cr-eq{display:grid;grid-template-columns:repeat(auto-fill,minmax(15rem,1fr));gap:.5rem;list-style:none}
        .cr-eq li{padding:.5rem .75rem;border:1px solid var(--cr-line);background:var(--cr-card);border-radius:.6rem;font-size:.88rem}
        .cr-sub{font-weight:700;font-size:.85rem;margin-bottom:.1rem}
        .cr-add{align-self:flex-start}
        @media(max-width:640px){.cr-head{padding:.95rem 1rem}.cr-body{padding:1rem}.cr-item-head{flex-wrap:wrap}.cr-opts,.cr-expl{margin-left:0}.cr-hero{padding:1.2rem}}
    </style>

    @if (! $m)
        <div class="cr"><div class="cr-empty">No EmONC modules found.</div></div>
    @else
    <div class="cr">
    <div class="cr-grid">

        {{-- ───── Module list ───── --}}
        <aside class="cr-side" x-data="{ open: window.innerWidth >= 1024 }">
            <button type="button" class="cr-side-title w-full flex justify-between lg:cursor-default" @click="open = !open">
                <span>Modules ({{ $modules->count() }})</span><span class="lg:hidden" x-text="open ? '−' : '+'"></span>
            </button>
            <div x-show="open" x-cloak class="cr-list">
                @foreach ($modules as $mod)
                    @php $pg = $this->progress($mod); @endphp
                    <button type="button" wire:click="selectModule({{ $mod->id }})" class="cr-mod {{ $m->id === $mod->id ? 'on' : '' }}" title="{{ $pg['missing'] ? 'Missing: '.implode(', ', $pg['missing']) : 'Complete' }}"><span class="cr-pct">{{ $pg['pct'] }}%</span>{{ $mod->name }}<span class="cr-bar"><i style="width:{{ $pg['pct'] }}%;background:{{ $pg['pct'] >= 100 ? '#10b981' : ($pg['pct'] >= 50 ? '#f59e0b' : '#ef4444') }}"></i></span></button>
                    @foreach ($mod->children as $t)
                        @php $pt = $this->progress($t); @endphp
                        <button type="button" wire:click="selectModule({{ $t->id }})" class="cr-mod sub {{ $m->id === $t->id ? 'on' : '' }}" title="{{ $pt['missing'] ? 'Missing: '.implode(', ', $pt['missing']) : 'Complete' }}"><span class="cr-pct">{{ $pt['pct'] }}%</span>↳ {{ $t->name }}<span class="cr-bar"><i style="width:{{ $pt['pct'] }}%;background:{{ $pt['pct'] >= 100 ? '#10b981' : ($pt['pct'] >= 50 ? '#f59e0b' : '#ef4444') }}"></i></span></button>
                    @endforeach
                @endforeach
            </div>
        </aside>

        {{-- ───── Selected module ───── --}}
        <div style="min-width:0" wire:key="mod-{{ $m->id }}">
            <div class="cr-hero">
                @if ($m->parent)<small>{{ $m->parent->name }}</small>@else<small>EmONC MODULE</small>@endif
                <h2>{{ $m->name }}</h2>
                @php $cp = $this->progress($m); @endphp
                <div style="font-size:.85rem;font-weight:600">Content complete: {{ $cp['done'] }} of {{ $cp['total'] }} sections ({{ $cp['pct'] }}%)</div>
                <div class="cr-bar"><i style="width:{{ $cp['pct'] }}%"></i></div>
                @if ($cp['missing'])<div style="font-size:.78rem;opacity:.9;margin-top:.5rem">Still missing: {{ implode(', ', $cp['missing']) }}</div>@endif
                <p style="margin-top:.9rem">This is what a mentee sees, in the same order. Click a section to open it.@if ($canEdit) Use <b>Edit</b> to change a section and the arrows to reorder.@endif</p>
            </div>

            <div class="cr-stack">

                {{-- Overview --}}
                <section class="cr-sec" style="border-left-color:#4f46e5" x-data="{ o: true }">
                    <button type="button" class="cr-head" @click="o = !o">
                        <span class="cr-step" style="background:#4f46e5">{{ ++$n }}</span>
                        <span class="cr-title">Overview &amp; learning objectives</span>
                        <span class="cr-chev" x-text="o ? '▲' : '▼'"></span>
                    </button>
                    <div x-show="o" x-collapse class="cr-body">
                        @if ($canEdit)<div class="cr-toolbar">{{ ($this->editOverviewAction) }}</div>@endif
                        @if ($m->description)<div class="cr-text">{!! P::fmt($m->description) !!}</div>@endif
                        @if (collect($m->objectives)->isNotEmpty())
                            <div>
                                <div style="font-weight:700;font-size:.85rem;margin-bottom:.6rem">By the end, the mentee will be able to:</div>
                                <ol class="cr-obj">@foreach ($m->objectives as $o)<li>{{ $o }}</li>@endforeach</ol>
                            </div>
                        @endif
                        @if (collect($m->content)->isNotEmpty())
                            <div class="cr-meta">@foreach ($m->content as $c)<span class="cr-badge">{{ $c['label'] ?? '' }} · {{ $c['duration'] ?? '' }}</span>@endforeach</div>
                        @endif
                        @if ($m->activities->isNotEmpty())
                            <div class="cr-text"><b>Activities:</b> {{ $m->activities->pluck('name')->implode(', ') }}</div>
                        @endif
                    </div>
                </section>

                {{-- Notes / outcomes / case scenarios / video, in mentee order --}}
                @php
                    $contentSections = [
                        ['type' => 'expected_learning_outcome', 'title' => 'Expected learning outcomes', 'color' => '#059669'],
                        ['type' => 'introduction', 'title' => 'Introduction', 'color' => '#0284c7'],
                        ['type' => 'case_scenario', 'title' => 'Case scenario', 'color' => '#ea580c'],
                        ['type' => 'case_scenario_progression', 'title' => 'Case scenario progression', 'color' => '#f97316'],
                        ['type' => 'video', 'title' => 'Introduction / reference video', 'color' => '#e11d48'],
                    ];
                @endphp
                @foreach ($contentSections as $s)
                    @php $items = $byType->get($s['type'], collect())->values(); @endphp
                    @continue($items->isEmpty() && ! $canEdit && in_array($s['type'], ['case_scenario_progression']))
                    <section class="cr-sec" style="border-left-color:{{ $s['color'] }}" x-data="{ o: false }">
                        <button type="button" class="cr-head" @click="o = !o">
                            <span class="cr-step" style="background:{{ $s['color'] }}">{{ ++$n }}</span>
                            <span class="cr-title">{{ $s['title'] }}</span>
                            <span class="cr-badge">{{ $items->count() }}</span>
                            <span class="cr-chev" x-text="o ? '▲' : '▼'"></span>
                        </button>
                        <div x-show="o" x-collapse x-cloak class="cr-body">
                            @include('filament.pages.partials.course-review-contents', ['items' => $items, 'canEdit' => $canEdit, 'type' => $s['type']])
                        </div>
                    </section>
                @endforeach

                {{-- Tests --}}
                @php $blocks = $this->testBlocks($m); @endphp
                @forelse ($blocks as $b)
                    @php $qs = $b['quizzes']->flatMap->questions->where('is_active', true)->values(); $quizId = $b['quizzes']->first()->id; $quiz = $b['quizzes']->first(); @endphp
                    <section class="cr-sec" style="border-left-color:#d97706" x-data="{ o: false }">
                        <button type="button" class="cr-head" @click="o = !o">
                            <span class="cr-step" style="background:#d97706">{{ ++$n }}</span>
                            <span class="cr-title">{{ $b['label'] }}</span>
                            @if ($b['badge'])<span class="cr-badge hidden sm:inline-block">{{ $b['badge'] }}</span>@endif
                            <span class="cr-badge">{{ $qs->count() }} questions</span>
                            <span class="cr-chev" x-text="o ? '▲' : '▼'"></span>
                        </button>
                        <div x-show="o" x-collapse x-cloak class="cr-body">
                            @if ($quiz->pass_mark_percentage)
                                <div class="cr-meta">
                                    <span class="cr-badge">Pass mark {{ rtrim(rtrim($quiz->pass_mark_percentage, '0'), '.') }}%</span>
                                    @if ($quiz->time_limit_minutes)<span class="cr-badge">{{ $quiz->time_limit_minutes }} minutes</span>@endif
                                </div>
                            @endif
                            @foreach ($qs as $i => $q)
                                <div class="cr-item" wire:key="q-{{ $q->id }}">
                                    <div class="cr-item-head" style="margin-bottom:0">
                                        <span class="cr-q-num">{{ $i + 1 }}</span>
                                        <div class="cr-text" style="flex:1;font-weight:600">{!! P::fmt($q->question_text) !!}</div>
                                        @if ($canEdit)
                                        <div class="cr-tools">
                                            <button class="cr-mini" wire:click="move('question', {{ $q->id }}, 'up')" @disabled($i === 0) title="Move up">↑</button>
                                            <button class="cr-mini" wire:click="move('question', {{ $q->id }}, 'down')" @disabled($i === $qs->count() - 1) title="Move down">↓</button>
                                            {{ ($this->editQuestionAction)(['id' => $q->id]) }}
                                            <button class="cr-mini del" wire:click="deleteQuestion({{ $q->id }})" wire:confirm="Remove this question?" title="Remove">✕</button>
                                        </div>
                                        @endif
                                    </div>
                                    <ul class="cr-opts">
                                        @foreach ($q->options as $o)
                                            <li class="cr-opt {{ $o->is_correct ? 'ok' : '' }}"><b>{{ chr(65 + $loop->index) }}.</b><span style="flex:1">{{ $o->option_text }}</span>@if ($o->is_correct)<span style="color:#059669">✓ Correct</span>@endif</li>
                                        @endforeach
                                    </ul>
                                    @if ($q->explanation)<div class="cr-expl"><b>Explanation:</b> {!! P::fmt($q->explanation) !!}</div>@endif
                                </div>
                            @endforeach
                            @if ($canEdit)
                                <div class="cr-add">{{ ($this->editQuestionAction)(['quiz' => $quizId])->label('Add a question')->icon('heroicon-o-plus')->outlined() }}</div>
                            @endif
                        </div>
                    </section>
                @empty
                    <div class="cr-empty">No pre/post test set up for this module.</div>
                @endforelse

                {{-- Rubric definition --}}
                @foreach ($m->rubrics as $rb)
                    @php $items = $rb->items->where('is_active', true)->values(); @endphp
                    <section class="cr-sec" style="border-left-color:#0d9488" x-data="{ o: false }">
                        <button type="button" class="cr-head" @click="o = !o">
                            <span class="cr-step" style="background:#0d9488">{{ ++$n }}</span>
                            <span class="cr-title">Rubric definition</span>
                            <span class="cr-badge hidden sm:inline-block">{{ $rb->title }}</span>
                            <span class="cr-badge">{{ $items->count() }} items</span>
                            <span class="cr-chev" x-text="o ? '▲' : '▼'"></span>
                        </button>
                        <div x-show="o" x-collapse x-cloak class="cr-body">
                            <div class="cr-item-head" style="margin-bottom:0">
                                <div style="flex:1">
                                    <div class="cr-item-title">{{ $rb->title }}</div>
                                    @if ($rb->description)<div class="cr-text" style="color:var(--cr-mute)">{{ $rb->description }}</div>@endif
                                </div>
                                @if ($canEdit)<div class="cr-tools">{{ ($this->editRubricAction)(['id' => $rb->id]) }}</div>@endif
                            </div>
                            <div class="cr-meta">
                                <span class="cr-badge">Total marks: {{ $rb->total_marks }}</span>
                                <span class="cr-badge">Pass mark: {{ $rb->pass_marks }} ({{ rtrim(rtrim((string) $rb->pass_percentage, '0'), '.') }}%)</span>
                            </div>

                            @if ($rb->case_scenario)
                                <div class="cr-item"><div class="cr-sub">Scenario and task</div><div class="cr-text">{!! P::fmt($rb->case_scenario) !!}</div></div>
                            @endif

                            <div>
                                <div class="cr-sub" style="margin-bottom:.6rem">Checklist (Yes = 1, No = 0)</div>
                                <div style="display:flex;flex-direction:column;gap:.6rem">
                                    @foreach ($items as $i => $it)
                                        <div class="cr-item" wire:key="ri-{{ $it->id }}" style="padding:.8rem 1rem">
                                            <div class="cr-item-head" style="margin-bottom:0">
                                                <span class="cr-q-num" style="background:#ccfbf1;color:#115e59">{{ $i + 1 }}</span>
                                                <div style="flex:1">
                                                    <div class="cr-text" style="font-weight:600">{{ $it->description }}</div>
                                                    @if ($it->guidance)<div class="cr-text" style="font-size:.82rem;color:var(--cr-mute)">Assessor note: {{ $it->guidance }}</div>@endif
                                                </div>
                                                @if ($canEdit)
                                                <div class="cr-tools">
                                                    <button class="cr-mini" wire:click="move('rubric_item', {{ $it->id }}, 'up')" @disabled($i === 0) title="Move up">↑</button>
                                                    <button class="cr-mini" wire:click="move('rubric_item', {{ $it->id }}, 'down')" @disabled($i === $items->count() - 1) title="Move down">↓</button>
                                                    {{ ($this->editRubricItemAction)(['id' => $it->id]) }}
                                                    <button class="cr-mini del" wire:click="deleteRubricItem({{ $it->id }})" wire:confirm="Remove this checklist item? The rubric total will change." title="Remove">✕</button>
                                                </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                @if ($canEdit)<div class="cr-add" style="margin-top:.8rem">{{ ($this->editRubricItemAction)(['rubric' => $rb->id])->label('Add a checklist item')->icon('heroicon-o-plus')->outlined() }}</div>@endif
                            </div>

                            @if (collect($rb->equipment_supplies)->isNotEmpty())
                                <div><div class="cr-sub" style="margin-bottom:.6rem">Equipment and supplies</div>
                                    <ul class="cr-eq">@foreach ($rb->equipment_supplies as $e)<li>{{ $e }}</li>@endforeach</ul></div>
                            @endif
                            @if (collect($rb->debrief_questions)->isNotEmpty())
                                <div><div class="cr-sub" style="margin-bottom:.6rem">Debrief questions</div>
                                    <ol class="cr-obj">@foreach ($rb->debrief_questions as $d)<li>{{ $d }}</li>@endforeach</ol></div>
                            @endif
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </div>
    </div>
    @endif

    <x-filament-actions::modals />
</x-filament-panels::page>
