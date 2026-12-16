@php use App\Filament\Pages\EmoncCourseReview as P; @endphp
@forelse ($items as $i => $c)
    <div class="cr-item" wire:key="c-{{ $c->id }}">
        <div class="cr-item-head">
            <div class="cr-item-title">{{ $c->title }}</div>
            @if ($canEdit)
                <div class="cr-tools">
                    <button class="cr-mini" wire:click="move('content', {{ $c->id }}, 'up')" @disabled($i === 0) title="Move up">↑</button>
                    <button class="cr-mini" wire:click="move('content', {{ $c->id }}, 'down')" @disabled($i === $items->count() - 1) title="Move down">↓</button>
                    {{ ($this->editContentAction)(['id' => $c->id]) }}
                    <button class="cr-mini del" wire:click="deleteContent({{ $c->id }})" wire:confirm="Remove this section?" title="Remove">✕</button>
                </div>
            @endif
        </div>
        @if ($c->type === 'video')
            @if ($c->youtubeEmbedUrl())
                <div class="cr-video"><iframe style="width:100%;height:100%;border:0" src="{{ $c->youtubeEmbedUrl() }}" allowfullscreen loading="lazy"></iframe></div>
            @elseif ($c->video_url)
                <a href="{{ $c->video_url }}" target="_blank" rel="noopener" style="color:var(--cr-accent);text-decoration:underline;font-size:.9rem">{{ $c->video_url }}</a>
            @else
                <div class="cr-text" style="color:var(--cr-mute)">No video link yet.</div>
            @endif
            @if ($c->content)<div class="cr-text" style="margin-top:.6rem">{!! P::fmt($c->content) !!}</div>@endif
        @else
            <div class="cr-text">{!! P::fmt($c->content) !!}</div>
        @endif
    </div>
@empty
    <div class="cr-empty">Nothing here yet for this module.</div>
@endforelse
@if ($canEdit)
    <div class="cr-add">{{ ($this->editContentAction)(['type' => $type])->label('Add')->icon('heroicon-o-plus')->outlined() }}</div>
@endif
