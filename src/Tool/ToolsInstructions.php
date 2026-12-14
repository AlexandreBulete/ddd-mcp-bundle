<?php

declare(strict_types=1);

namespace AlexandreBulete\DddMcpBundle\Tool;

/**
 * A class of MCP tools that tells the client how to use them. Its paragraph
 * joins the server's instructions, after the application's own, once its
 * tools are exposed: a bundle documents its tools where they live.
 */
interface ToolsInstructions
{
    /**
     * Plain text, in English, addressed to the client: when to use these
     * tools, what they guarantee, what to ask the author first.
     */
    public static function instructions(): string;
}
