# How MCP Works — Example Walkthrough

This doc explains **how the MCP (Model Context Protocol) works** using the **Weather Server** and **Current Weather Tool** we built in this project.

---

## The big picture

**Without MCP:** The AI has no way to call your app. If you ask "What's the weather in London?", it can only guess or say it can't access real data.

**With MCP:** Your Laravel app **exposes tools** (actions the AI can call). The AI **discovers** those tools, **calls** them with arguments, and **uses** the result to answer you.

```
┌─────────┐      "What's the weather in London?"      ┌─────────┐
│   You   │ ────────────────────────────────────────►│   AI    │
│ (user)  │                                          │ (Cursor,│
└─────────┘                                          │ Claude) │
     ▲                                                └────┬────┘
     │                                                      │
     │  "The current weather in London is 22°C and sunny."  │ 1. AI sees your app
     │                                                      │    has a "get-current-
     │                                                      │    weather" tool
     │                                                      │ 2. AI calls tool with
     │                                                      │    {"location":"London"}
     │                                                      ▼
     │                                                ┌─────────────┐
     │   "22°C, sunny" (tool result)                  │ Your Laravel│
     │   ◄───────────────────────────────────────────│ MCP Server  │
     │                                                │ /mcp/weather│
     │                                                └─────────────┘
```

So: **you ask the AI → the AI calls your Laravel tool → your app returns data → the AI turns that into an answer for you.**

---

## Step-by-step: what actually happens

### Step 1: You expose a server and tools (we did this)

**File: `routes/ai.php`**

```php
Mcp::web('/mcp/weather', WeatherServer::class);
```

This says: “At the URL `/mcp/weather`, expose the **WeatherServer**.”  
So when an MCP client (e.g. Cursor) connects to `http://your-app/mcp/weather`, it talks to this server.

**File: `app/Mcp/Servers/WeatherServer.php`**

```php
protected array $tools = [
    \App\Mcp\Tools\CurrentWeatherTool::class,
];
```

The server says: “I have one **tool** called **Current Weather Tool**.”  
The AI will later see this tool as something it can call (e.g. `get-current-weather`).

**File: `app/Mcp/Tools/CurrentWeatherTool.php`**

- **Description:** “Fetches the current weather forecast for a specified location.”  
  → The AI uses this to decide *when* to call the tool (e.g. when you ask about weather).
- **Schema:** `location` (required), `units` (optional: celsius/fahrenheit).  
  → The AI knows *what arguments* to send.
- **Handle:** Runs your Laravel logic (validation, then return a text response).  
  → This is *what your app does* when the tool is called.

So **what we did** = we registered one HTTP endpoint (the server) and one callable action (the tool) with a clear name, description, and arguments.

---

### Step 2: The AI discovers your tools

When an MCP client (e.g. Cursor) is configured with your server URL, it:

1. Connects to `http://your-app/mcp/weather`.
2. Calls the MCP protocol method **“list tools”**.
3. Your Laravel MCP package handles that and returns something like:

```json
{
  "tools": [
    {
      "name": "get-current-weather",
      "description": "Fetches the current weather forecast for a specified location.",
      "inputSchema": {
        "properties": {
          "location": { "type": "string", "description": "The location to get the weather for...", ... },
          "units": { "type": "string", "enum": ["celsius", "fahrenheit"], "default": "celsius", ... }
        },
        "required": ["location"]
      }
    }
  ]
}
```

So the AI now knows: “There is a tool `get-current-weather` that takes `location` (required) and `units` (optional).”

---

### Step 3: You ask the AI something that needs weather

Example: you ask the AI in Cursor:

- *“What’s the weather in London?”*

The AI thinks: “The user wants weather for London. I have a tool `get-current-weather` that takes a location. I’ll call it with `location: "London"`.”

---

### Step 4: The AI calls your tool (MCP “call tool”)

The MCP client sends a request to your Laravel app, like:

- **Method:** “call tool”
- **Tool name:** `get-current-weather`
- **Arguments:** `{ "location": "London", "units": "celsius" }`

That hits your **web** MCP route: `POST /mcp/weather` (or the equivalent MCP endpoint Laravel MCP exposes).

---

### Step 5: Laravel runs your tool code

Laravel MCP:

1. Finds **WeatherServer** and the **CurrentWeatherTool**.
2. Builds a **Request** with `location = "London"`, `units = "celsius"`.
3. Calls your **CurrentWeatherTool::handle(Request $request)**.

Your code does:

```php
$validated = $request->validate([
    'location' => ['required', 'string', 'max:100'],
    'units' => ['nullable', 'string', 'in:celsius,fahrenheit'],
]);
$location = $validated['location'];   // "London"
$units = $validated['units'] ?? 'celsius';

return Response::text("The current weather in {$location} is 22°C and sunny (demo response).");
```

So the **only** place that “knows” the weather (here, mock data) is **your Laravel app**. The AI never had the answer; it got it by calling your tool.

---

### Step 6: The response goes back to the AI

Laravel MCP sends back to the MCP client something like:

- **Content:** `"The current weather in London is 22°C and sunny (demo response)."`

The AI receives this as the **tool result**.

---

### Step 7: The AI answers you

The AI uses that text and replies to you, e.g.:

- *“The current weather in London is 22°C and sunny (demo response).”*

So **you see the answer; behind the scenes, the answer came from your Laravel tool.**

---

## Summary: how MCP works in this example

| Step | Who | What |
|------|-----|------|
| 1 | You (dev) | Expose **WeatherServer** at `/mcp/weather` and register **CurrentWeatherTool**. |
| 2 | MCP client | Connects to your server and lists tools → AI learns about `get-current-weather`. |
| 3 | User | Asks: “What’s the weather in London?” |
| 4 | AI | Decides to call `get-current-weather` with `{"location":"London"}`. |
| 5 | MCP client | Sends “call tool” request to your Laravel app. |
| 6 | Laravel | Runs **CurrentWeatherTool::handle()**, returns a text response. |
| 7 | AI | Uses that response and replies to the user. |

So in one sentence: **MCP is the protocol that lets the AI discover and call your Laravel tools (and get back results) so it can use your app’s data and logic to answer the user.**

---

## Files involved in this example

| File | Role |
|------|------|
| `routes/ai.php` | Registers the **WeatherServer** at `/mcp/weather` (web) and as `weather` (local). |
| `app/Mcp/Servers/WeatherServer.php` | Defines the server name, instructions, and list of **tools** (here: CurrentWeatherTool). |
| `app/Mcp/Tools/CurrentWeatherTool.php` | Defines the **tool**: description, input schema (`location`, `units`), and **handle()** that returns the weather text. |

The **Laravel MCP** package handles: HTTP/transport, “list tools”, “call tool”, and mapping the MCP request into a call to your `handle(Request $request)`.

---

## Try it yourself

1. **Start your app:** `php artisan serve`
2. **Add MCP server in Cursor:** Settings → MCP → add server, URL: `http://127.0.0.1:8000/mcp/weather`
3. **In chat, ask:** “What’s the weather in Tokyo?” or “Get weather for Paris in Fahrenheit.”
4. The AI should call **CurrentWeatherTool** and you’ll get back the mock response from your Laravel app.

That’s how MCP works in this example: **you ask the AI → the AI calls your Laravel tool → your app returns data → the AI answers you.**
