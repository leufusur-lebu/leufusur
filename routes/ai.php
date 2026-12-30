<?php

use App\Mcp\Servers\LeufusurServer;
use Laravel\Mcp\Facades\Mcp;

/*
 * Conector MCP del portal (propuestas, cotizaciones y clientes) para Claude.
 * El acceso es por OAuth (Passport): Jonathan lo autoriza con su usuario del portal.
 */
Mcp::oauthRoutes();

Mcp::web('/mcp', LeufusurServer::class)
    ->middleware('auth:api');
