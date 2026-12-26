<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Services\NoteAnalyzerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoteController extends Controller
{
    public function __construct(
        private readonly NoteAnalyzerService $analyzer
    ) {}

    // READ (список заметок)
    public function index(): View
    {
        $notes = Note::query()
            ->orderByDesc('is_pinned')
            ->orderByDesc('updated_at')
            ->get();

        return view('notes.index', compact('notes'));
    }

    // CREATE (сохранение новой заметки)
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'content' => ['required', 'string', 'max:5000'],
            'color' => ['required', 'in:yellow,blue,green,pink'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $validated['is_pinned'] = $request->boolean('is_pinned');

        $analysis = $this->analyzer->analyze($validated['title'], $validated['content']);

        Note::create(array_merge($validated, $analysis));

        return redirect()
            ->route('notes.index')
            ->with('status', 'Заметка создана');
    }

    // READ (просмотр одной заметки / форма редактирования)
    public function edit(Note $note): View
    {
        return view('notes.edit', compact('note'));
    }

    // UPDATE (обновление заметки)
    public function update(Request $request, Note $note): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'content' => ['required', 'string', 'max:5000'],
            'color' => ['required', 'in:yellow,blue,green,pink'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $validated['is_pinned'] = $request->boolean('is_pinned');

        $analysis = $this->analyzer->analyze($validated['title'], $validated['content']);

        $note->update(array_merge($validated, $analysis));

        return redirect()
            ->route('notes.index')
            ->with('status', 'Заметка обновлена');
    }

    // DELETE (удаление заметки)
    public function destroy(Note $note): RedirectResponse
    {
        $note->delete();

        return redirect()
            ->route('notes.index')
            ->with('status', 'Заметка удалена');
    }
}
