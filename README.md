# ddd-mcp-bundle

Let Claude (or any [MCP](https://modelcontextprotocol.io) client) work on a
DDD application through its use cases. One MCP server, built on
[symfony/mcp-bundle](https://github.com/symfony/mcp-bundle):

- **agents, not shared secrets**: an IAM agent (ddd-iam-bundle) reaches the
  server with its API token; every call goes through the command and query
  buses, so the agent can do exactly what its role may;
- **refusals the client can act on**: a missing permission, a domain rule, a
  record not found or an invalid value comes back as a tool error naming its
  cause, not as an opaque internal error;
- **tools shipped by each bundle**: install ddd-page-bundle, ddd-blog-bundle,
  ddd-menu-bundle, ddd-seo-bundle… and their tools are there, each with its
  paragraph in the server's instructions. The application adds its own.

## Installation

```bash
composer require alexandrebulete/ddd-mcp-bundle
```

The firewall stays in the application's `config/packages/security.yaml`
(Symfony wants every firewall in one file), before any catch-all one:

```yaml
security:
    firewalls:
        mcp:
            pattern: ^/mcp
            stateless: true
            provider: app_admin_user_provider   # the IamUserProvider
            access_token:
                token_handler: AlexandreBulete\DddIamBundle\Infrastructure\Security\ApiTokenHandler
    access_control:
        - { path: ^/mcp, roles: IS_AUTHENTICATED }
```

and the routes of symfony/mcp-bundle in `config/routes/mcp.yaml`:

```yaml
mcp:
    resource: .
    type: mcp
```

The bundle declares the server's registry: the tools of the installed
packages and `ddd_mcp.tools`. An application that sets one itself under
`mcp.servers.default.registry` (symfony/mcp-bundle's recipe writes `'*'`)
keeps its own.

Sessions are kept in the database (a `cache.adapter.doctrine_dbal` pool) and
serialized by the lock factory: the server works across several pods as long
as `framework.lock` is shared (e.g. `postgresql+advisory://…`), not `flock`.

## Configuration

```yaml
ddd_mcp:
    path: /mcp
    description: "The site's content: posts, pages, menus, and their translations."
    # The application's paragraph, read first by the client: what the site
    # is, its voice, its own tools. The bundles' paragraphs follow.
    instructions: |
        A blog about woodworking, in French and English.
    # The application's own tools, next to the bundles'.
    tools:
        - 'App\Assistant\Infrastructure\Mcp\'
```

The server always offers `get_languages` and the rules every content follows
(drafts, publication on request, checks, translations).

An agent is created in the back office (Administration → Agents) with a role,
and gets a token; the client connects to `https://<site>/mcp` with it.

## Shipping tools from a bundle

A bundle of the family keeps its tools in `Infrastructure\Mcp\` and loads them
only when this bundle is installed (it is a suggestion, not a requirement):

```php
// DddPageBundle::loadExtension()
if (in_array('AlexandreBulete\DddMcpBundle\DddMcpBundle', $builder->getParameter('kernel.bundles'), true)) {
    $container->import($this->getPath() . '/config/services_mcp.php');
}
```

A class of tools implements `ToolsInstructions` to add its paragraph to the
server's instructions, and uses the toolbox of `AlexandreBulete\DddMcpBundle\Tool`:

| Class | Does |
|---|---|
| `UseCases` | `ask()` / `dispatch()` on the buses, `attempt()` for any other call: refusals become readable tool errors |
| `LiveText` | refuses to change a text online without the permission to publish it |
| `Checks` | a content's checks (`FindContentChecksQuery`), worded as the back office words them |
| `Locales` | a language code given by the client, or a refusal listing the enabled ones |
| `Addresses` | a slug given by the client, or a refusal with the rule |
| `PublicationDate` | now when left out, an ISO 8601 date otherwise |

Every tool under `AlexandreBulete\` is exposed; the application lists its own
namespaces in `ddd_mcp.tools`.

## Development

```bash
composer install
composer qa   # phpstan (max), deptrac, phpunit
```

## License

MIT
