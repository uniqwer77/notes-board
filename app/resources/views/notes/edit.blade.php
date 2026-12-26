@extends('layouts.app')

@section('title', 'Редактировать — ' . $note->title . ' | SnowNotes')

@section('header-actions')
    <a href="{{ route('notes.index') }}" class="frost-btn">← На холст</a>
@endsection

@section('content')
    <section class="edit-stage">
        <div class="edit-splat edit-splat--{{ old('color', $note->color) }}" id="edit-card">
            <div class="edit-splat__head">
                <h1 class="edit-splat__heading">Редактировать снежок</h1>
                <span class="edit-splat__date">
                    Обновлено {{ $note->updated_at?->diffForHumans() ?? '' }}
                </span>
            </div>

            <form action="{{ route('notes.update', $note) }}" method="POST" class="edit-form">
                @csrf
                @method('PUT')

                <div class="form-field">
                    <label for="edit-title" class="form-label">Заголовок</label>
                    <input
                        type="text"
                        id="edit-title"
                        name="title"
                        class="form-input"
                        value="{{ old('title', $note->title) }}"
                        maxlength="150"
                        required
                    >
                </div>

                <div class="form-field">
                    <label for="edit-content" class="form-label">Текст заметки</label>
                    <textarea
                        id="edit-content"
                        name="content"
                        class="form-textarea"
                        rows="6"
                        maxlength="5000"
                        required
                    >{{ old('content', $note->content) }}</textarea>
                </div>

                <div class="edit-options">
                    <div class="form-field">
                        <span class="form-label">Оттенок снежка</span>
                        <div class="edit-colors" role="radiogroup" aria-label="Оттенок снежка">
                            @foreach ([
                                'blue' => 'Ледяной',
                                'yellow' => 'Солнечный',
                                'green' => 'Сияние',
                                'pink' => 'Закат',
                            ] as $value => $label)
                                <label class="edit-color-option edit-color-option--{{ $value }}">
                                    <input
                                        type="radio"
                                        name="color"
                                        value="{{ $value }}"
                                        @checked(old('color', $note->color) === $value)
                                    >
                                    <span class="edit-color-option__pill">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <label class="edit-pin-toggle">
                        <input
                            type="checkbox"
                            name="is_pinned"
                            value="1"
                            @checked(old('is_pinned', $note->is_pinned))
                        >
                        <span>❄ Закрепить наверху</span>
                    </label>
                </div>

                @if (!empty($note->tags) || $note->word_count || $note->reading_time_sec)
                    <div class="edit-meta">
                        @if ($note->word_count)
                            <span class="edit-meta__chip">Слов: {{ $note->word_count }}</span>
                        @endif
                        @if ($note->reading_time_sec)
                            <span class="edit-meta__chip">Чтение: ~{{ max(1, (int) ceil($note->reading_time_sec / 60)) }} мин</span>
                        @endif
                        @if (!empty($note->tags) && is_array($note->tags))
                            @foreach ($note->tags as $tag)
                                <span class="edit-meta__chip">#{{ $tag }}</span>
                            @endforeach
                        @endif
                    </div>
                @endif

                <div class="edit-actions">
                    <button type="submit" class="frost-btn frost-btn--primary">
                        Сохранить изменения
                    </button>
                    <a href="{{ route('notes.index') }}" class="frost-btn">
                        Отмена
                    </a>
                </div>
            </form>

            <form
                action="{{ route('notes.destroy', $note) }}"
                method="POST"
                class="edit-delete"
            >
                @csrf
                @method('DELETE')
                <button type="submit" class="frost-btn frost-btn--danger">
                    Растопить заметку
                </button>
            </form>
        </div>
    </section>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('static/css/notes-edit.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('static/js/notes-edit.js') }}" defer></script>
@endpush
