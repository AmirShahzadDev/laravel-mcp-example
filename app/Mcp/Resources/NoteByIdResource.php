<?php

namespace App\Mcp\Resources;

use App\Models\Note;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Contracts\HasUriTemplate;
use Laravel\Mcp\Server\Resource;
use Laravel\Mcp\Support\UriTemplate;

class NoteByIdResource extends Resource implements HasUriTemplate
{
    protected string $mimeType = 'text/plain';

    protected string $description = 'Read a note by its ID. URI format: notes://note/{id}';

    public function uriTemplate(): UriTemplate
    {
        return new UriTemplate('notes://note/{id}');
    }

    public function handle(Request $request): Response
    {
        $id = $request->get('id');

        if ($id === null || $id === '') {
            return Response::error('Note ID is required.');
        }

        $note = Note::find((int) $id);

        if (! $note) {
            return Response::error('Note not found.');
        }

        $text = "# {$note->title}\n\n";
        $text .= $note->body ?? '(no body)';
        $text .= "\n\n---\nID: {$note->id}";

        return Response::text($text);
    }
}
