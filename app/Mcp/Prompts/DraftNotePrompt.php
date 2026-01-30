<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

class DraftNotePrompt extends Prompt
{
    protected string $description = 'Generates a prompt to draft a note about a topic in a given tone (formal or casual).';

    /**
     * @return array<int, \Laravel\Mcp\Server\Prompts\Argument>
     */
    public function arguments(): array
    {
        return [
            new Argument(
                name: 'topic',
                description: 'The topic or subject of the note to draft.',
                required: true,
            ),
            new Argument(
                name: 'tone',
                description: 'The tone for the note: "formal" or "casual".',
                required: false,
            ),
        ];
    }

    /**
     * @return array<int, \Laravel\Mcp\Response>
     */
    public function handle(Request $request): array
    {
        $validated = $request->validate([
            'topic' => ['required', 'string', 'max:255'],
            'tone' => ['nullable', 'string', 'in:formal,casual'],
        ], [
            'topic.required' => 'You must specify a topic for the note.',
            'tone.in' => 'Tone must be "formal" or "casual".',
        ]);

        $topic = $validated['topic'];
        $tone = $validated['tone'] ?? 'casual';

        $systemMessage = "You are a helpful assistant that drafts notes. Write in a {$tone} tone. Be clear and concise.";
        $userMessage = "Please draft a note about: {$topic}";

        return [
            Response::text($systemMessage)->asAssistant(),
            Response::text($userMessage),
        ];
    }
}
