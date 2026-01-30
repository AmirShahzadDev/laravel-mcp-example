<?php

use App\Mcp\Servers\WeatherServer;
use Laravel\Mcp\Facades\Mcp;

// Web server: accessible via HTTP (e.g. from Cursor, Postman, or a frontend)
Mcp::web('/mcp/weather', WeatherServer::class);

// Local server: runs as Artisan command (e.g. for Laravel Boost / CLI MCP clients)
Mcp::local('weather', WeatherServer::class);
