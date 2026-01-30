<?php

namespace App\Mcp\Tools;

use App\Models\Note;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class ListNotesTool extends Tool
{
    /**
     * The tool's description.
     */
    protected string $description = 'Lists notes. Optionally filter by search term and limit the number of results.';

    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ], [
            'limit.max' => 'Limit must be between 1 and 100.',
        ]);

        $query = Note::query()->orderByDesc('created_at');

        if (! empty($validated['search'])) {
            $query->where('title', 'ilike', '%'.$validated['search'].'%');
        }

        $limit = $validated['limit'] ?? 10;
        $notes = $query->take($limit)->get();

        if ($notes->isEmpty()) {
            return Response::text('No notes found.');
        }

        $lines = $notes->map(fn (Note $note) => sprintf(
            "#%d %s\n%s",
            $note->id,
            $note->title,
            $note->body ? substr($note->body, 0, 200).(strlen($note->body) > 200 ? '...' : '') : '(no body)'
        ));

        return Response::text("Notes:\n\n".$lines->implode("\n\n"));
    }

    /**
     * Get the tool's input schema.
     *
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'limit' => $schema->integer()
                ->description('Maximum number of notes to return (1–100). Default 10.')
                ->default(10),
            'search' => $schema->string()
                ->description('Optional search term to filter notes by title.'),
        ];
    }
}
