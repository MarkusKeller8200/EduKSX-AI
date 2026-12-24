<?php

namespace App\Http\Controllers\Api;

use App\Chat\MessageData;
use App\Http\Controllers\Controller;
use App\Knowledge\TextExtractor;
use App\Models\MessageAttachment;
use App\Support\EncryptedFiles;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/** Dateien zu einer Nachricht (AI-F-07): Text wird beim Hochladen gelesen, die Datei verschlüsselt abgelegt. */
class AttachmentController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('attachments.write');
        $request->validate(['file' => ['required', 'file', 'max:'.intdiv((int) config('ai.limits.attachment_bytes'), 1024)]]);
        $user = $this->user($request);
        $file = $request->file('file');
        $name = mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 200);
        $mime = TextExtractor::type($file->getPathname(), $name);
        if ($mime === null) {
            throw new ProblemException(415, 'file_type_not_supported', 'Möglich sind PDF, Word (docx), Excel (xlsx), Text, Markdown, CSV und Bilder (PNG, JPEG, WebP).');
        }
        try {
            $text = implode("\n\n", array_map(fn (array $p): string => ($p['label'] !== null ? '['.$p['label']."]\n" : '').$p['text'], TextExtractor::extract($file->getPathname(), $mime)));
        } catch (RuntimeException) {
            throw new ProblemException(422, 'file_not_readable', 'Die Datei lässt sich nicht lesen. Vielleicht ist sie beschädigt oder mit einem Passwort geschützt.');
        }
        $attachment = MessageAttachment::query()->create([
            'user_id' => $user->id, 'file_name' => $name, 'mime_type' => $mime, 'size_bytes' => $file->getSize(),
            'storage_key' => EncryptedFiles::store('attachments', (string) $file->getContent()),
            'extracted_text' => mb_substr($text, 0, (int) config('ai.limits.attachment_text_characters')), 'created_at' => now(),
        ]);

        return response()->json(['data' => MessageData::attachment($attachment)], 201);
    }

    public function destroy(Request $request, string $attachment): Response
    {
        MessageAttachment::query()->where('user_id', $this->user($request)->id)->whereNull('message_id')->findOrFail($attachment)->delete();

        return response()->noContent();
    }

    public function content(Request $request, string $attachment): Response
    {
        $attachment = MessageAttachment::query()->where('user_id', $this->user($request)->id)->findOrFail($attachment);
        $response = response(EncryptedFiles::read($attachment->storage_key), 200, [
            'Content-Type' => $attachment->isImage() ? $attachment->mime_type : 'application/octet-stream',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'no-store, private',
        ]);
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition('attachment', str_replace(['/', '%'], '-', $attachment->file_name), 'anhang'));

        return $response;
    }
}
