<section class="snowball-dock" aria-label="Создать новую заметку">
    <form
        id="snowball-form"
        action="{{ route('notes.store') }}"
        method="POST"
        class="snowball-composer"
        novalidate
    >
        @csrf

        {{-- Вспомогательная панель опций (появляется при фокусе / вводе) --}}
        <div class="composer-tray" id="composer-tray">
            <textarea
                name="content"
                id="note-content"
                class="composer-tray__textarea"
                rows="2"
                maxlength="5000"
                placeholder="Подробности заметки (необязательно)..."
            >{{ old('content') }}</textarea>

            <div class="composer-tray__footer">
                {{-- Выбор оттенка стекла --}}
                <div class="color-picker" role="radiogroup" aria-label="Оттенок заметки">
                    @foreach ([
                        'blue' => 'Ледяной синий',
                        'yellow' => 'Солнечный лёд',
                        'green' => 'Северное сияние',
                        'pink' => 'Зимний закат',
                    ] as $value => $label)
                        <label class="color-dot color-dot--{{ $value }}" title="{{ $label }}">
                            <input
                                type="radio"
                                name="color"
                                value="{{ $value }}"
                                @checked(old('color', 'blue') === $value)
                            >
                            <span class="color-dot__swatch"></span>
                        </label>
                    @endforeach
                </div>

                {{-- Закрепить --}}
                <label class="pin-toggle" title="Закрепить заметку">
                    <input
                        type="checkbox"
                        name="is_pinned"
                        value="1"
                        @checked(old('is_pinned'))
                    >
                    <span>❄ Закрепить</span>
                </label>

                <button type="submit" class="frost-btn frost-btn--primary composer-throw-btn" id="throw-btn">
                    Бросить ↑
                </button>
            </div>
        </div>

        {{-- Три лучика над снежком (\ | /) --}}
        <div class="snowball-rays" aria-hidden="true">
            <span data-ray="left"></span>
            <span data-ray="center"></span>
            <span data-ray="right"></span>
        </div>

        {{-- Пушистый круглый снежок --}}
        <div class="snowball" id="snowball-ball" data-color="{{ old('color', 'blue') }}">
            <div class="snowball__surface">
                <input
                    type="text"
                    name="title"
                    id="note-title"
                    class="snowball__input"
                    value="{{ old('title') }}"
                    maxlength="150"
                    placeholder="Напишите заметку..."
                    autocomplete="off"
                    required
                >
                <span class="snowball__hint" id="snowball-hint">Потяните ↖ ↑ ↗ или Enter</span>
            </div>
        </div>

        <div class="snowball-shadow" aria-hidden="true"></div>
    </form>
</section>
