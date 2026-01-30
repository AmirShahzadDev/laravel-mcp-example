<?php

namespace App\Mcp\Resources;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Resource;

class NotesGuidelinesResource extends Resource
{
    protected string $uri = 'notes://docs/guidelines';

    protected string $mimeType = 'text/markdown';

    protected string $description = 'Guidelines for using the Notes MCP: available tools and how to use them.';

    public function handle(Request $request): Response
    {
        $content = <<<'MARKDOWN'
# Notes MCP — Guidelines

## Tools

- **list-notes**: List notes with optional `limit` (1–100) and `search` (filter by title).
- **get-note**: Get a single note by `id` (integer).
- **create-note**: Create a note with `title` (required) and optional `body`.

## Resources

- **notes://docs/guidelines**: This document.
- **notes://note/{id}**: Read a note by ID (template; replace `{id}` with the note ID).

## Usage

Use list-notes to see existing notes, get-note to read one, and create-note to add new notes.
MARKDOWN;

        return Response::text($content);
    }
}
