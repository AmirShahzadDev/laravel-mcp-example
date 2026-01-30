<?php

namespace App\Mcp\Servers;

use Laravel\Mcp\Server;

class NotesServer extends Server
{
    /**
     * The MCP server's name.
     */
    protected string $name = 'Notes Server';

    /**
     * The MCP server's version.
     */
    protected string $version = '0.0.1';

    /**
     * The MCP server's instructions for the LLM.
     */
    protected string $instructions = 'This server manages notes. Use list-notes to list notes (optional: limit, search by title), get-note to read one note by id, and create-note to create a note.';

    /**
     * The tools registered with this MCP server.
     *
     * @var array<int, class-string<\Laravel\Mcp\Server\Tool>>
     */
    protected array $tools = [
        \App\Mcp\Tools\ListNotesTool::class,
        \App\Mcp\Tools\GetNoteTool::class,
        \App\Mcp\Tools\CreateNoteTool::class,
    ];

    /**
     * The resources registered with this MCP server.
     *
     * @var array<int, class-string<\Laravel\Mcp\Server\Resource>>
     */
    protected array $resources = [
        \App\Mcp\Resources\NotesGuidelinesResource::class,
        \App\Mcp\Resources\NoteByIdResource::class,
    ];

    /**
     * The prompts registered with this MCP server.
     *
     * @var array<int, class-string<\Laravel\Mcp\Server\Prompt>>
     */
    protected array $prompts = [
        \App\Mcp\Prompts\DraftNotePrompt::class,
    ];
}
