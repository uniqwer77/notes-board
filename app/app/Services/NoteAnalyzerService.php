<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NoteAnalyzerService
{
    /**
     * Вызывает Yandex Cloud Function для анализа текста заметки.
     *
     * @return array{word_count?: int, reading_time_sec?: int, tags?: array<int, string>}
     */
    public function analyze(string $title, string $content): array
    {
        $url = trim((string) config('services.note_analyzer.url', ''));
        if ($url === '') {
            return [];
        }

        $timeout = (int) config('services.note_analyzer.timeout', 3);
        $token = trim((string) config('services.note_analyzer.token', ''));

        try {
            $request = Http::timeout($timeout)->acceptJson();

            if ($token !== '') {
                $request = $request->withHeaders([
                    'X-Analyzer-Token' => $token,
                ]);
            }

            $response = $request->post($url, [
                'title' => $title,
                'content' => $content,
            ]);

            if (! $response->successful()) {
                Log::warning('NoteAnalyzer Cloud Function returned non-2xx status', [
                    'status' => $response->status(),
                ]);

                return [];
            }

            $data = $response->json();
            if (! is_array($data)) {
                return [];
            }

            $result = [];

            if (isset($data['word_count']) && is_numeric($data['word_count'])) {
                $result['word_count'] = max(0, (int) $data['word_count']);
            }

            if (isset($data['reading_time_sec']) && is_numeric($data['reading_time_sec'])) {
                $result['reading_time_sec'] = max(0, (int) $data['reading_time_sec']);
            }

            if (isset($data['tags']) && is_array($data['tags'])) {
                $result['tags'] = array_values(array_slice(
                    array_filter(array_map('strval', $data['tags']), fn (string $tag) => $tag !== ''),
                    0,
                    3
                ));
            }

            return $result;
        } catch (\Throwable $e) {
            Log::warning('NoteAnalyzer Cloud Function request failed', [
                'message' => $e->getMessage(),
            ]);

            return [];
        }
    }
}
