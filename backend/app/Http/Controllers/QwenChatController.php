<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class QwenChatController extends Controller
{
    // Renders the main Blade chat view (`resources/views/qwen.blade.php`).
    public function index()
    {
        return view('qwen');
    }

    // Returns saved SQLite conversations ordered by most recently updated.
    public function conversations()
    {
        return response()->json(
            DB::table('conversations')
                ->orderByDesc('updated_at')
                ->get(['id', 'title', 'updated_at'])
        );
    }

    // Returns one conversation's messages along with attachment metadata and preview URLs.
    public function show(int $id)
    {
        $exists = DB::table('conversations')->where('id', $id)->exists();
        abort_unless($exists, 404);

        $messages = DB::table('messages')
            ->where('conversation_id', $id)
            ->orderBy('id')
            ->get(['role', 'content', 'attachments'])
            ->map(function ($row) {
                $decoded = $row->attachments ? json_decode($row->attachments, true) : [];
                $row->attachments = is_array($decoded)
                    ? array_map(function ($att) {
                        $att['url'] = '/qwen/files/' . basename($att['path']);
                        return $att;
                    }, $decoded)
                    : [];

                return $row;
            });

        return response()->json([
            'id' => $id,
            'messages' => $messages,
        ]);
    }

    // // Deletes a conversation (and cascades to its saved messages) from SQLite.
    // public function destroy(int $id)
    // {
    //     DB::table('conversations')->where('id', $id)->delete();

    //     return response()->json(['status' => 'deleted']);
    // }

    // Deletes stored attachment files from disk, then removes the conversation row.
    public function destroy(int $id)
    {
        $rows = DB::table('messages')
            ->where('conversation_id', $id)
            ->whereNotNull('attachments')
            ->pluck('attachments');

        foreach ($rows as $json) {
            $items = json_decode($json, true);
            if (! is_array($items)) {
                continue;
            }
            foreach ($items as $att) {
                if (! empty($att['path'])) {
                    Storage::disk('local')->delete($att['path']);
                }
            }
        }

        DB::table('conversations')->where('id', $id)->delete();

        return response()->json(['status' => 'deleted']);
    }

    // Saves the prompt/attachments, streams Ollama tokens live, and stores the assistant reply.
    public function stream(Request $request)
    {
        $prompt = trim((string) $request->input('message', ''));
        $conversationId = $request->input('conversation_id');
        $uploadedFiles = $request->file('files', []);
        $ollamaUrl = rtrim((string) env('OLLAMA_URL', 'http://127.0.0.1:11434'), '/');
        // $model = (string) env('OLLAMA_MODEL', 'qwen3.5:4b');
        $model = trim((string) $request->input('model', '')) ?: (string) env('OLLAMA_MODEL', 'qwen3.5:4b');
        $system = trim((string) $request->input('system', ''));

        if ($prompt === '' && empty($uploadedFiles)) {
            return response()->json(['error' => 'Message or attachment is required.'], 422);
        }


        $savedAttachments = [];
        foreach ($uploadedFiles as $file) {
            if (! $file || ! $file->isValid() || $file->getSize() > 5 * 1024 * 1024) {
                continue;
            }
            $mime = (string) $file->getMimeType();
            $isImage = str_starts_with($mime, 'image/');
            $path = $file->store('qwen_uploads', 'local');

            $savedAttachments[] = [
                'name' => $file->getClientOriginalName(),
                'type' => $isImage ? 'image' : 'text',
                'path' => $path,
            ];
        }

        $now = now();
        $titleSource = $prompt !== '' ? $prompt : ($savedAttachments[0]['name'] ?? 'Attachment');

        if (! $conversationId || ! DB::table('conversations')->where('id', $conversationId)->exists()) {
            $conversationId = DB::table('conversations')->insertGetId([
                'title' => Str::limit($titleSource, 60),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            DB::table('conversations')->where('id', $conversationId)->update([
                'updated_at' => $now,
            ]);
        }

        DB::table('messages')->insert([
            'conversation_id' => $conversationId,
            'role' => 'user',
            'content' => $prompt,
            'attachments' => ! empty($savedAttachments) ? json_encode($savedAttachments) : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $rows = DB::table('messages')
            ->where('conversation_id', $conversationId)
            ->orderBy('id')
            ->get(['role', 'content', 'attachments']);

        $lastIndex = $rows->count() - 1;

        $messages = $rows
            ->map(function ($row, $idx) use ($lastIndex) {
                $text = (string) $row->content;
                $images = [];
                $items = $row->attachments ? json_decode($row->attachments, true) : [];

                foreach ($items as $att) {
                    $fullPath = Storage::disk('local')->path($att['path']);
                    if (! is_file($fullPath)) {
                        continue;
                    }
                    if ($att['type'] === 'image' && $idx === $lastIndex) {
                        $images[] = base64_encode((string) file_get_contents($fullPath));
                    } elseif ($att['type'] !== 'image') {
                        $snippet = Str::limit((string) file_get_contents($fullPath), 12000, "\n...[truncated]");
                        $text .= "\n\n--- File: {$att['name']} ---\n{$snippet}";
                    }
                }

                $payload = ['role' => $row->role, 'content' => trim($text)];
                if (! empty($images)) {
                    $payload['images'] = $images;
                }
                return $payload;
            })
            ->all();

        if ($system !== '') {
            array_unshift($messages, ['role' => 'system', 'content' => $system]);
        }

        return response()->stream(function () use ($messages, $ollamaUrl, $model, $conversationId) {
            if (ob_get_level()) {
                ob_end_clean();
            }

            echo json_encode(['conversation_id' => $conversationId]) . "\n";
            flush();

            $assistantReply = '';
            $lineBuffer = '';

            $ch = curl_init("{$ollamaUrl}/api/chat");
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS => json_encode([
                    'model' => $model,
                    'messages' => $messages,
                    'stream' => true,
                ]),
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 300,
                CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$assistantReply, &$lineBuffer) {
                    echo $chunk;
                    flush();

                    if (connection_aborted()) {
                        return 0;
                    }

                    $lineBuffer .= $chunk;
                    $lines = explode("\n", $lineBuffer);
                    $lineBuffer = array_pop($lines);

                    foreach ($lines as $line) {
                        $decoded = json_decode(trim($line), true);
                        if (isset($decoded['message']['content'])) {
                            $assistantReply .= $decoded['message']['content'];
                        }
                    }

                    return strlen($chunk);
                },
            ]);

            if (! curl_exec($ch)) {
                echo json_encode(['error' => 'cURL Error: ' . curl_error($ch)]) . "\n";
                flush();
            }
            curl_close($ch);

            if (trim($lineBuffer) !== '') {
                $decoded = json_decode(trim($lineBuffer), true);
                if (isset($decoded['message']['content'])) {
                    $assistantReply .= $decoded['message']['content'];
                }
            }

            if ($assistantReply !== '') {
                $doneAt = now();
                DB::table('messages')->insert([
                    'conversation_id' => $conversationId,
                    'role' => 'assistant',
                    'content' => $assistantReply,
                    'created_at' => $doneAt,
                    'updated_at' => $doneAt,
                ]);
                DB::table('conversations')->where('id', $conversationId)->update([
                    'updated_at' => $doneAt,
                ]);
            }
        }, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'no-cache',
            'Connection' => 'close',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    // Sends `keep_alive: 0` to Ollama to immediately unload the model from GPU/RAM.
    public function unload(Request $request)
    {
        $ollamaUrl = rtrim((string) env('OLLAMA_URL', 'http://127.0.0.1:11434'), '/');
        $model = trim((string) $request->input('model', '')) ?: (string) env('OLLAMA_MODEL', 'qwen3.5:4b');

        Http::post("{$ollamaUrl}/api/generate", [
            'model' => $model,
            'keep_alive' => 0,
        ]);

        return response()->json(['status' => 'unloaded']);
    }

    // Streams an uploaded file or image from `storage/app/private/qwen_uploads`.
    public function file(string $filename)
    {
        $path = 'qwen_uploads/' . basename($filename);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path));
    }

    // Lists models currently downloaded in Windows Ollama via GET /api/tags.
    public function models()
    {
        $ollamaUrl = rtrim((string) env('OLLAMA_URL', 'http://127.0.0.1:11434'), '/');
        $default = (string) env('OLLAMA_MODEL', 'qwen3.5:4b');

        try {
            $res = Http::timeout(3)->get("{$ollamaUrl}/api/tags");
            $names = $res->successful()
                ? collect($res->json('models', []))->pluck('name')->filter()->values()->all()
                : [];
        } catch (\Throwable $e) {
            $names = [];
        }

        if (empty($names)) {
            $names = [$default];
        }

        return response()->json([
            'default' => $default,
            'models' => $names,
        ]);
    }
}
