# Notes MCP — Step-by-step implementation plan

We build the Notes MCP server **step by step** so we learn each MCP concept. Do one step, test, then next.

---

## Step 1: Data layer (Laravel, not MCP yet)

- Create migration: `notes` table (`id`, `user_id` nullable, `title`, `body` nullable, `timestamps`).
- Create model: `App\Models\Note` (fillable, etc.).
- Run migration.

**Goal:** Real data to read/write from MCP tools.

---

## Step 2: Notes server + first tool (list-notes)

- Create server: `php artisan make:mcp-server NotesServer`.
- Create tool: `php artisan make:mcp-tool ListNotesTool`.
- Implement:
  - **ListNotesTool:** schema: `limit` (optional int), `search` (optional string). handle: query `Note::query()`, optional where title like, take(limit), return `Response::text(...)` with note list.
- Register tool in NotesServer `$tools`.
- Register server in `routes/ai.php`: `Mcp::web('/mcp/notes', NotesServer::class)` and `Mcp::local('notes', NotesServer::class)`.

**Goal:** Understand server + one read-only tool, schema with optional params, discovery, call tool.

---

## Step 3: Second tool (get-note)

- Create tool: `php artisan make:mcp-tool GetNoteTool`.
- Schema: `id` (required, integer).
- Handle: find note by id; if not found return `Response::error('Note not found.')`; else return `Response::text(...)` with note content.
- Register in NotesServer.

**Goal:** Required param, error response, get-one pattern.

---

## Step 4: Third tool (create-note)

- Create tool: `php artisan make:mcp-tool CreateNoteTool`.
- Schema: `title` (required string), `body` (optional string).
- Handle: validate, create `Note::create([...])`, return `Response::text('Created note: ...')`.
- Register in NotesServer.

**Goal:** Write action, validation, success response.

---

## Step 5: Static resource (docs/guidelines)

- Create resource: `php artisan make:mcp-resource NotesGuidelinesResource`.
- Set `$uri` (e.g. `notes://docs/guidelines`), `$mimeType` (text/markdown), `$description`.
- Handle: return `Response::text('# Notes MCP\n\nHow to use...')` (static markdown).
- Register in NotesServer `$resources`.

**Goal:** Static resource, single URI, AI can read context.

---

## Step 6: Resource template (note by id)

- Create resource: `php artisan make:mcp-resource NoteByIdResource`.
- Implement `HasUriTemplate`, `uriTemplate()` return `new UriTemplate('notes://note/{id}')`.
- Handle: `$id = $request->get('id')`, find note, if not found return error; else return `Response::text(...)`.
- Register in NotesServer.

**Goal:** Dynamic resource, template URI, `$request->get('id')`.

---

## Step 7: Prompt (draft-note)

- Create prompt: `php artisan make:mcp-prompt DraftNotePrompt`.
- Arguments: `topic` (required), `tone` (optional: formal/casual).
- Handle: return array of responses, e.g. system message with tone + user message with topic (use `->asAssistant()` for system).
- Register in NotesServer `$prompts`.

**Goal:** Prompts with arguments, multiple messages, optional use of OpenAI later (read key from .env).

---

## Step 8 (optional): Auth and polish

- Add middleware to `Mcp::web(...)` if needed (e.g. `auth:sanctum`).
- In tools, use `$request->user()` and scope notes by user if you add auth.
- Optional: `shouldRegister()` on a tool/resource to show only when user is logged in.

---

## API key (OpenAI)

- Put your key in **`.env`** only: `OPENAI_API_KEY=your_key_here`.
- Never commit `.env` or put the key in code.
- We use it only if we add a step that calls OpenAI (e.g. prompt that generates draft via API); base MCP tools/resources/prompts do not require it.

---

Order: **1 → 2 → 3 → 4 → 5 → 6 → 7 → 8 (optional).**
