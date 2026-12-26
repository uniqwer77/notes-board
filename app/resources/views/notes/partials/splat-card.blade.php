@php
    $allowedColors = ['blue', 'yellow', 'green', 'pink'];
    $color = in_array($note->color, $allowedColors, true) ? $note->color : 'blue';
    $hasDistinctContent = trim($note->content) !== '' && trim($note->content) !== trim($note->title);
@endphp

<article
    class="snow-splat snow-splat--{{ $color }} {{ $note->is_pinned ? 'snow-splat--pinned' : '' }}"
    data-note-id="{{ $note->id }}"
    data-color="{{ $color }}"
    data-index="{{ $loopIndex ?? 0 }}"
    style="--float-delay: {{ (($loopIndex ?? 0) % 5) * -1.1 }}s;"
>
    {{-- Пушистый круглый снежок --}}
    <div class="snow-splat__orb" aria-hidden="true"></div>

    {{-- Содержимое заметки --}}
    <div class="snow-splat__body">
        @if ($note->is_pinned)
            <span class="snow-splat__pin" title="Закреплённая заметка" aria-label="Закреплена">❄</span>
        @endif

        <h3 class="snow-splat__title">{{ $note->title }}</h3>

        @if ($hasDistinctContent)
            <p class="snow-splat__content">{{ \Illuminate\Support\Str::limit($note->content, 150) }}</p>
        @endif

        @if (!empty($note->tags) || $note->word_count || $note->reading_time_sec)
            <div class="snow-splat__meta">
                @if (!empty($note->tags) && is_array($note->tags))
                    @foreach (array_slice($note->tags, 0, 3) as $tag)
                        <span class="snow-splat__tag">#{{ $tag }}</span>
                    @endforeach
                @endif
                @if ($note->reading_time_sec)
                    <span class="snow-splat__stat">{{ max(1, (int) ceil($note->reading_time_sec / 60)) }} мин</span>
                @elseif ($note->word_count)
                    <span class="snow-splat__stat">{{ $note->word_count }} сл.</span>
                @endif
            </div>
        @endif

        {{-- Действия при наведении --}}
        <div class="snow-splat__actions">
            <a
                href="{{ route('notes.edit', $note) }}"
                class="splat-action"
                title="Редактировать заметку"
                aria-label="Редактировать «{{ $note->title }}»"
            >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 20h9"/>
                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                </svg>
            </a>

            <form
                action="{{ route('notes.destroy', $note) }}"
                method="POST"
                class="splat-delete-form"
            >
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="splat-action splat-action--danger"
                    title="Удалить заметку"
                    aria-label="Удалить «{{ $note->title }}»"
                >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                        <path d="M10 11v6"/>
                        <path d="M14 11v6"/>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</article>
