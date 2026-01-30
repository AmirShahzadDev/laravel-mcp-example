<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class CurrentWeatherTool extends Tool
{
    /**
     * The tool's description.
     */
    protected string $description = 'Fetches the current weather forecast for a specified location.';

    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'location' => ['required', 'string', 'max:100'],
            'units' => ['nullable', 'string', 'in:celsius,fahrenheit'],
        ], [
            'location.required' => 'You must specify a location (e.g. "New York City" or "Tokyo").',
            'units.in' => 'Units must be "celsius" or "fahrenheit".',
        ]);

        $location = $validated['location'];
        $units = $validated['units'] ?? 'celsius';

        // Demo: return mock weather (replace with real API later)
        $temp = $units === 'fahrenheit' ? 72 : 22;
        $symbol = $units === 'fahrenheit' ? '°F' : '°C';

        return Response::text("The current weather in {$location} is {$temp}{$symbol} and sunny (demo response).");
    }

    /**
     * Get the tool's input schema.
     *
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'location' => $schema->string()
                ->description('The location to get the weather for (e.g. city name or "London").')
                ->required(),
            'units' => $schema->string()
                ->enum(['celsius', 'fahrenheit'])
                ->description('Temperature units.')
                ->default('celsius'),
        ];
    }
}
