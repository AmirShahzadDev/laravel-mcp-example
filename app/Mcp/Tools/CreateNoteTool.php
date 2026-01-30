<?php

namespace App\Mcp\Tools;

use App\Models\Note;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class CreateNoteTool extends Tool
{
    protected string $description = 'Creates a new note with a title and optional body.';

    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:10000'],
        ], [
            'title.required' => 'You must provide a title for the note.',
        ]);

        $note = Note::create([
            'user_id' => $request->user()?->id,
            'title' => $validated['title'],
            'body' => $validated['body'] ?? null,
        ]);

        return Response::text("Created note #{$note->id}: {$note->title}");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()
                ->description('The note title.')
                ->required(),
            'body' => $schema->string()
                ->description('Optional note body/content.'),
        ];
    }
}
