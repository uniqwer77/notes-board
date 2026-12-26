<?php

namespace Tests\Feature;

use App\Models\Note;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NoteCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_ok(): void
    {
        $response = $this->get('/health');

        $response->assertStatus(200);
        $response->assertSee('ok');
    }

    public function test_index_loads_external_static_assets(): void
    {
        $response = $this->get('/notes');

        $response->assertStatus(200);
        $response->assertSee('/static/css/app.css', false);
        $response->assertSee('/static/css/notes-index.css', false);
        $response->assertSee('/static/js/app.js', false);
        $response->assertSee('/static/js/notes-index.js', false);
        $response->assertSee('/static/img/favicon.svg', false);
    }

    public function test_full_crud_lifecycle_with_cloud_function_analysis(): void
    {
        config([
            'services.note_analyzer.url' => 'https://functions.yandexcloud.net/test-analyzer',
            'services.note_analyzer.token' => 'secret-token',
        ]);

        Http::fake([
            'https://functions.yandexcloud.net/test-analyzer' => Http::sequence()
                ->push([
                    'word_count' => 12,
                    'reading_time_sec' => 4,
                    'tags' => ['облако', 'terraform', 'laravel'],
                ], 200)
                ->push([
                    'word_count' => 18,
                    'reading_time_sec' => 6,
                    'tags' => ['обновлено', 'yandex'],
                ], 200),
        ]);

        // CREATE
        $createResponse = $this->post('/notes', [
            'title' => 'План деплоя в облако',
            'content' => 'Развернуть Laravel приложение через Terraform в Yandex Cloud',
            'color' => 'blue',
            'is_pinned' => '1',
        ]);
        $createResponse->assertRedirect('/notes');

        $note = Note::firstOrFail();
        $this->assertSame('План деплоя в облако', $note->title);
        $this->assertTrue($note->is_pinned);
        $this->assertSame(12, $note->word_count);
        $this->assertSame(4, $note->reading_time_sec);
        $this->assertSame(['облако', 'terraform', 'laravel'], $note->tags);

        // READ (list + edit form)
        $this->get('/notes')
            ->assertStatus(200)
            ->assertSee('План деплоя в облако')
            ->assertSee('#облако')
            ->assertSee('#terraform');

        $this->get("/notes/{$note->id}/edit")
            ->assertStatus(200)
            ->assertSee('/static/css/notes-edit.css', false)
            ->assertSee('/static/js/notes-edit.js', false);

        // UPDATE
        $updateResponse = $this->put("/notes/{$note->id}", [
            'title' => 'Обновлённый план деплоя',
            'content' => 'Добавили мониторинг в Yandex Monium и проверку алертов',
            'color' => 'green',
        ]);
        $updateResponse->assertRedirect('/notes');

        $note->refresh();
        $this->assertSame('Обновлённый план деплоя', $note->title);
        $this->assertSame('green', $note->color);
        $this->assertFalse($note->is_pinned);
        $this->assertSame(18, $note->word_count);
        $this->assertSame(['обновлено', 'yandex'], $note->tags);

        // DELETE
        $deleteResponse = $this->delete("/notes/{$note->id}");
        $deleteResponse->assertRedirect('/notes');
        $this->assertDatabaseMissing('notes', ['id' => $note->id]);
    }

    public function test_note_is_saved_even_when_cloud_function_fails(): void
    {
        config([
            'services.note_analyzer.url' => 'https://functions.yandexcloud.net/test-analyzer',
        ]);

        Http::fake([
            'https://functions.yandexcloud.net/test-analyzer' => Http::response('error', 500),
        ]);

        $response = $this->post('/notes', [
            'title' => 'Заметка без анализатора',
            'content' => 'Должна сохраниться даже при сбое функции',
            'color' => 'yellow',
        ]);

        $response->assertRedirect('/notes');
        $this->assertDatabaseHas('notes', [
            'title' => 'Заметка без анализатора',
            'word_count' => null,
        ]);
    }
}
