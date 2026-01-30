<?php

namespace App\Mcp\Tools;

use App\Models\Note;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class GetNoteTool extends Tool
{
    protected string $description = 'Gets a single note by its ID. Returns the note title and body.';

    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'id' => ['required', 'integer', 'min:1'],
        ], [
            'id.required' => 'You must specify the note ID (integer).',
        ]);

        $note = Note::find($validated['id']);

        if (! $note) {
            return Response::error('Note not found.');
        }

        $text = "# {$note->title}\n\n";
        $text .= $note->body ?? '(no body)';
        $text .= "\n\n---\nID: {$note->id}";

        return Response::text($text);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()
                ->description('The note ID.')
                ->required(),
        ];
    }
}
