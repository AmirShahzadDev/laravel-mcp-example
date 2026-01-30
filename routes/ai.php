<?php

use App\Mcp\Servers\NotesServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp/notes', NotesServer::class);
Mcp::local('notes', NotesServer::class);
