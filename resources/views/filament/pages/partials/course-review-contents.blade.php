@php use App\Filament\Pages\EmoncCourseReview as P; @endphp
@forelse ($items as $i => $c)
    <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4" wire:key="c-{{ $c->id }}">
        <div class="flex items-start gap-2 mb-2">
            <div class="font-semibold flex-1">{{ $c->title }}</div>
            @if ($canEdit)
                <div class="flex items-center gap-1 flex-none">
                    <button class="cr-mini" wire:click="move('content', {{ $c->id }}, 'up')" @disabled($i === 0) title="Move up">↑</button>
                    <button class="cr-mini" wire:click="move('content', {{ $c->id }}, 'down')" @disabled($i === $items->count() - 1) title="Move down">↓</button>
                    {{ ($this->editContentAction)(['id' => $c->id]) }}
                    <button class="cr-mini text-red-600" wire:click="deleteContent({{ $c->id }})" wire:confirm="Remove this section?" title="Remove">✕</button>
                </div>
            @endif
        </div>
        @if ($c->type === 'video')
            @if ($c->youtubeEmbedUrl())
                <div class="aspect-video w-full max-w-2xl"><iframe class="w-full h-full rounded-lg" src="{{ $c->youtubeEmbedUrl() }}" allowfullscreen loading="lazy"></iframe></div>
            @elseif ($c->video_url)
                <a href="{{ $c->video_url }}" target="_blank" rel="noopener" class="text-primary-600 underline text-sm">{{ $c->video_url }}</a>
            @else
                <div class="text-sm text-gray-500">No video link yet.</div>
            @endif
            @if ($c->content)<div class="cr-text mt-2">{!! P::fmt($c->content) !!}</div>@endif
        @else
            <div class="cr-text">{!! P::fmt($c->content) !!}</div>
        @endif
    </div>
@empty
    <div class="text-sm text-gray-500">Nothing here yet for this module.</div>
@endforelse
@if ($canEdit)
    {{ ($this->editContentAction)(['type' => $type])->label('+ Add')->icon('heroicon-o-plus')->outlined() }}
@endif
