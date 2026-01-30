# Laravel MCP: Complete Learning Guide (Basic → Advanced)

A structured path to learn the **Model Context Protocol (MCP)** with Laravel, from zero to production-ready.

---

## Where to start (already done in this project)

1. **Laravel MCP** is installed and **routes/ai.php** is published.
2. **WeatherServer** is created at `app/Mcp/Servers/WeatherServer.php` and registered in `routes/ai.php` as:
   - **Web:** `Mcp::web('/mcp/weather', WeatherServer::class)` → HTTP at `/mcp/weather`
   - **Local:** `Mcp::local('weather', WeatherServer::class)` → CLI server named `weather`
3. **CurrentWeatherTool** is created at `app/Mcp/Tools/CurrentWeatherTool.php`, registered on WeatherServer, and implements:
   - Input schema: `location` (required), `units` (optional: celsius/fahrenheit)
   - Validation in `handle()` and a mock text response

**Try it:**

- **MCP Inspector (interactive):**  
  `php artisan mcp:inspector mcp/weather`  
  Then open the URL it prints and use the inspector to list tools and call `get-current-weather` with e.g. `{"location": "London", "units": "celsius"}`.

- **From Cursor:** Add this project’s MCP server in Cursor settings (MCP → add server) with URL `http://localhost:8000/mcp/weather` (or your app URL). The AI will then be able to call your weather tool.

- **Unit test:** In a Pest/PHPUnit test:  
  `WeatherServer::tool(CurrentWeatherTool::class, ['location' => 'Tokyo'])->assertOk()->assertSee('Tokyo');`

Continue with **Part 0** below for concepts, then **Part 2** to add more tools or **Part 3** for resources.

---

## Part 0: What is MCP?

**Model Context Protocol (MCP)** is a standard that lets **AI clients** (like Cursor, Claude, ChatGPT, or your own AI agent) talk to your application in a structured way. Think of it as an API designed for AI:

- **Without MCP:** You tell the AI "go check the weather" — it has no way to call your app.
- **With MCP:** Your Laravel app exposes **tools**, **resources**, and **prompts**. The AI discovers them and calls them when needed.

**Three main concepts:**

| Concept   | What it does |
|----------|----------------|
| **Tools**   | Actions the AI can perform (e.g. "get current weather", "create a post"). |
| **Resources** | Data the AI can read (e.g. docs, user profile, app config). |
| **Prompts**   | Reusable prompt templates the AI can fill in (e.g. "describe weather in tone X"). |

You already know HTTP APIs and Laravel; MCP is the same idea, but the "client" is an AI that discovers and uses your **servers** (collections of tools, resources, prompts).

---

## Part 1: Basics — Installation & First Server

### 1.1 Install Laravel MCP

```bash
composer require laravel/mcp
```

### 1.2 Publish AI routes

```bash
php artisan vendor:publish --tag=ai-routes
```

This creates `routes/ai.php` where you register MCP servers.

### 1.3 Create your first server

```bash
php artisan make:mcp-server WeatherServer
```

This creates `app/Mcp/Servers/WeatherServer.php`. A **server** is the entry point: it has a name, version, instructions for the LLM, and lists of tools, resources, and prompts.

### 1.4 Register the server

In `routes/ai.php`:

- **Web server** (HTTP, for remote clients):
  ```php
  Mcp::web('/mcp/weather', WeatherServer::class);
  ```
- **Local server** (CLI, for tools like Laravel Boost):
  ```php
  Mcp::local('weather', WeatherServer::class);
  ```

**You’ve completed:** Installation, first server, and registration. The server is empty but reachable.

---

## Part 2: Tools — The Core of MCP

Tools are **actions** the AI can call. Each tool has:

- A **name** (e.g. `get-current-weather`)
- A **description** (tells the AI when to use it)
- An **input schema** (what arguments it accepts)
- A **handle** method (your Laravel logic)

### 2.1 Create a tool

```bash
php artisan make:mcp-tool CurrentWeatherTool
```

You get a class in `app/Mcp/Tools/` with:

- `$description` — required, so the AI knows when to use it
- `handle(Request $request): Response` — your logic
- `schema(JsonSchema $schema): array` — input arguments (e.g. `location`, `units`)

### 2.2 Register the tool on the server

In `WeatherServer.php`, add to `$tools`:

```php
protected array $tools = [
    CurrentWeatherTool::class,
];
```

### 2.3 Tool concepts to learn in order

1. **Input schema** — Use `JsonSchema` to define `string`, `number`, `enum`, `required`, `default`.
2. **Validation** — Use `$request->validate([...])` in `handle()` for Laravel-style rules.
3. **Responses** — `Response::text()`, `Response::error()`, `Response::structured()`.
4. **Dependency injection** — Constructor or `handle()` method can receive services (repositories, HTTP clients, etc.).
5. **Annotations** — `#[IsReadOnly]`, `#[IsIdempotent]` to hint behavior to the AI.
6. **Conditional registration** — `shouldRegister(Request $request): bool` to show/hide tools by user or config.

**Practice:** Build 2–3 tools (e.g. get weather, list users, create a note). Use schema, validation, and both text and structured responses.

---

## Part 3: Resources — Exposing Data to the AI

Resources are **read-only** data the AI can fetch: docs, config, user data, etc. Each resource has a **URI** and **MIME type**.

### 3.1 Create a resource

```bash
php artisan make:mcp-resource WeatherGuidelinesResource
```

Implement:

- `$uri`, `$mimeType`, `$description`
- `handle(Request $request): Response` — return `Response::text()` or `Response::blob()`

### 3.2 Resource templates (dynamic URIs)

Implement `HasUriTemplate` and `uriTemplate()`:

```php
return new UriTemplate('file://users/{userId}/files/{fileId}');
```

The AI can request e.g. `file://users/1/files/42`; your `handle()` receives `userId` and `fileId` via the request.

### 3.3 Concepts to learn

- Static vs template URIs
- `Response::text()` vs `Response::blob()` and MIME types
- `shouldRegister()` for conditional resources
- Annotations: `#[Audience]`, `#[Priority]`, `#[LastModified]`

**Practice:** One static resource (e.g. "API guidelines") and one template (e.g. "user profile by id").

---

## Part 4: Prompts — Reusable Prompt Templates

Prompts are **templates** the AI can use to build system/user messages. They have **arguments** (e.g. tone, topic).

### 4.1 Create a prompt

```bash
php artisan make:mcp-prompt DescribeWeatherPrompt
```

Define:

- `$description`
- `arguments(): array` — return `Argument` objects (name, description, required)
- `handle(Request $request): Response|array` — return one or more `Response::text()`, optionally with `->asAssistant()`

### 4.2 Concepts to learn

- Arguments vs tool schema (simpler: name, description, required)
- Returning multiple responses (e.g. system message + user message)
- `asAssistant()` for assistant vs user role
- Validation in `handle()` and `shouldRegister()`

**Practice:** One prompt that takes "tone" and "location" and returns a system + user message pair.

---

## Part 5: Server Types & Registration

- **Web server** — `Mcp::web('/mcp/weather', WeatherServer::class)`  
  - Used over HTTP (e.g. from Cursor, Postman, or a frontend).
  - You can add middleware: `->middleware(['throttle:mcp', 'auth:sanctum'])`.
- **Local server** — `Mcp::local('weather', WeatherServer::class)`  
  - Used by CLI MCP clients (e.g. Laravel Boost).  
  - Started with `php artisan mcp:start` or by the client.

Use web for remote/API-style access, local for IDE/CLI integrations.

---

## Part 6: Authentication & Authorization

### 6.1 Web server auth

- **Sanctum:** `->middleware('auth:sanctum')`. Client sends `Authorization: Bearer <token>`.
- **OAuth 2.1 (Passport):** `Mcp::oauthRoutes()` and `->middleware('auth:api')` for full OAuth flow.

### 6.2 Using the user in tools/resources

- `$request->user()` — authenticated user (or null).
- In tools/resources: check permissions, e.g. `$request->user()->can('read-weather')`, and return `Response::error('Forbidden')` if not allowed.

**Practice:** Protect one server with Sanctum and use `$request->user()` in a tool.

---

## Part 7: Advanced Topics

1. **Output schema** — `outputSchema(JsonSchema $schema)` on tools for structured, parseable responses.
2. **Streaming** — `handle()` returns a `Generator`; yield `Response::notification()` and `Response::text()` for progress and chunks (SSE on web).
3. **Metadata** — `Response::text(...)->withMeta([...])` and `$meta` on tool/resource/prompt classes.
4. **Testing** — `WeatherServer::tool(CurrentWeatherTool::class, ['location' => 'NYC'])`, `->assertOk()`, `->assertSee()`, `->assertHasErrors()`.
5. **MCP Inspector** — `php artisan mcp:inspector mcp/weather` (web) or `php artisan mcp:inspector weather` (local) to debug.

---

## Part 8: Learning Order Summary

| Order | Topic              | Goal |
|-------|--------------------|------|
| 1     | Install + first server | Server registered and reachable |
| 2     | One simple tool     | AI can call one action with schema + validation |
| 3     | Multiple tools      | Different args, responses, DI |
| 4     | One resource        | AI can read one static document/data |
| 5     | Resource template   | AI can read by ID (e.g. user by id) |
| 6     | One prompt          | AI can use a template with arguments |
| 7     | Auth (Sanctum)      | Only authenticated users can call server |
| 8     | Authorization       | Per-tool/resource permission checks |
| 9     | Streaming & metadata | Optional polish |
| 10    | Tests + Inspector   | Debug and maintain |

---

## Quick reference

- **Docs:** [Laravel MCP (12.x)](https://laravel.com/docs/12.x/mcp)
- **Server:** `app/Mcp/Servers/` — register in `routes/ai.php` with `Mcp::web()` or `Mcp::local()`.
- **Tools:** `app/Mcp/Tools/` — schema, handle, Response.
- **Resources:** `app/Mcp/Resources/` — URI or UriTemplate, handle, Response.
- **Prompts:** `app/Mcp/Prompts/` — arguments, handle, Response(s).

Start with **Part 1** in your project (install, publish, create server, register), then **Part 2** (one tool). Once one tool works end-to-end, the rest of MCP builds on the same patterns.
