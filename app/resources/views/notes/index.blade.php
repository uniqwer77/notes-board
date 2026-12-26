@extends('layouts.app')

@section('title', 'SnowNotes — Холст заметок')

@section('header-actions')
    @if ($notes->isNotEmpty())
        <div class="canvas-filter" role="group" aria-label="Фильтр по оттенку">
            <button type="button" class="filter-chip is-active" data-filter="all">
                Все <span class="filter-chip__count">{{ $notes->count() }}</span>
            </button>
            @foreach (['blue', 'yellow', 'green', 'pink'] as $c)
                <button
                    type="button"
                    class="filter-chip filter-chip--dot filter-chip--{{ $c }}"
                    data-filter="{{ $c }}"
                    title="Показать только {{ $c }}"
                    aria-label="Фильтр: {{ $c }}"
                ></button>
            @endforeach
        </div>
    @endif
@endsection

@section('content')
    {{-- Холст, куда прилетают ледяные заметки --}}
    <section class="snow-canvas" id="snow-canvas" aria-label="Холст заметок">
        @if ($notes->isEmpty())
            <div class="canvas-empty" id="canvas-empty">
                <div class="canvas-empty__splat">
                    <p class="canvas-empty__title">Холст пока чист</p>
                    <p class="canvas-empty__sub">Напишите заметку в сфере внизу и бросьте её сюда</p>
                </div>
            </div>
        @else
            <div class="splat-field" id="splat-field">
                @foreach ($notes as $note)
                    @include('notes.partials.splat-card', [
                        'note' => $note,
                        'loopIndex' => $loop->index,
                    ])
                @endforeach
            </div>
        @endif

        {{-- Летящая ледяная сфера, превью траектории и снежные частицы при броске --}}
        <div class="aim-trajectory" id="aim-trajectory" aria-hidden="true"></div>
        <div class="flying-snowball" id="flying-snowball" aria-hidden="true"></div>
        <div class="splat-burst-layer" id="splat-burst-layer" aria-hidden="true"></div>
    </section>

    {{-- Стеклянная сфера-композер внизу по центру --}}
    @include('notes.partials.snowball-composer')
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('static/css/notes-index.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('static/js/notes-index.js') }}" defer></script>
@endpush
