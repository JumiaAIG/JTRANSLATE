# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

---

## Agent Auto-Activation

This project uses intelligent agent coordination. Agents **automatically activate** based on task context.

### Activation Table

| Trigger Keywords | Agent | Model | Confidence |
|-----------------|-------|-------|------------|
| translation, key, i18n, locale, language variant | **translation-manager** | sonnet | 0.9 |
| filament, livewire, resource, schema, admin | **filament-specialist** | sonnet | 0.85 |
| schema, migration, database, query | **database-architect** | sonnet | 0.8 |
| review, refactor, quality, code smell | **code-quality** | sonnet | 0.8 |
| optimize, slow, performance, bottleneck | **performance-optimizer** | sonnet | 0.8 |
| security, auth, vulnerability, OWASP | **security-auditor** | opus | 0.9 |
| test, coverage, phpunit, assertion | **test-automation** | sonnet | 0.8 |
| incident, outage, critical, production down | **incident-commander** | opus | 1.0 |

**Confidence threshold**: >= 0.8 required for auto-activation

### Multi-Agent Workflows

| Task Pattern | Agent Sequence |
|-------------|----------------|
| "add translation feature" | architecture-planner → database-architect → filament-specialist → test-automation |
| "security audit" | security-auditor → code-quality → test-automation |
| "new admin page" | architecture-planner → filament-specialist → test-automation |
| "optimize translations" | performance-optimizer → database-architect → code-quality |

---

## Project Overview

JTranslate is a translation management application for managing multi-language projects. Teams can create projects, define translation keys, and manage translations across multiple languages with support for language inheritance and custom locale variants.

## Tech Stack

- **PHP 8.2+** with **Laravel 12**
- **Filament 5** (admin panel framework using Livewire 4)
- **MariaDB 11** (via Docker)
- **Vite 6** with **TailwindCSS 4**
- **Spatie Laravel Settings** for application configuration storage
- **Jumia ACL Module** for OAuth authentication and permissions

## Development Commands

```bash
# Docker environment
docker compose up                        # Start all services (nginx:8080, mariadb:3306, mailpit:8025)

# Dependencies
composer install
npm install

# Frontend
npm run dev                              # Vite dev server with HMR
npm run build                            # Production build

# Database
php artisan migrate                      # Run migrations
php artisan migrate:fresh --seed         # Reset database with seeders

# Testing
./vendor/bin/phpunit                     # All tests
./vendor/bin/phpunit tests/Unit          # Unit tests only
./vendor/bin/phpunit tests/Feature       # Feature tests only
./vendor/bin/phpunit --filter=TestName   # Single test

# Code formatting
./vendor/bin/pint                        # Laravel Pint (PSR-12)
```

## Database Schema

```
locales (pre-seeded from PHP's ResourceBundle)
├── id, name, locale

projects (soft-deletable)
├── id, icon, name, homepage, description, source_language_id
└── hasMany: project_languages, keys

project_languages (soft-deletable)
├── id, project_id, locale_id, inherit_locale_id, suffix_name, suffix_code
├── belongsTo: project, locale, inheritLocale (self-reference)
└── unique: [project_id, locale_id, suffix_code]

keys
├── id, project_id, key, instructions
├── belongsTo: project
├── hasMany: translations
└── unique: [project_id, key]

key_translations
├── id, key_id, project_language_id, translation
└── belongsTo: key, language (ProjectLanguages)
```

**Key Relationships:**
- Projects have a designated `source_language_id` pointing to a ProjectLanguage
- ProjectLanguages can inherit from another ProjectLanguage (`inherit_locale_id`)
- Custom locale variants use `suffix_name`/`suffix_code` (e.g., "Portuguese (Brazil)" → "pt_BR")

---

## JTranslate-Specific Agents

### translation-manager

**Activates on**: translation, key, i18n, locale, language variant, placeholder, inheritance

**Domain Knowledge**:
- `keys` table stores translation keys with optional `instructions` for translators
- `key_translations` links keys to project languages
- Language inheritance: `inherit_locale_id` allows fallback translations
- Placeholder syntax: `{variable}` displayed in cyan (`#06b6d4`)
- Language display format: `"English - en"` or `"Portuguese (Brazil) - pt_BR"`

**Key Files**:
- `app/Models/Keys.php` - Translation key model
- `app/Models/KeyTranslations.php` - Translation values model
- `app/Models/ProjectLanguages.php` - Language configuration with inheritance
- `app/Filament/Resources/Projects/Pages/ManageProjectTranslations.php` - Translation UI (WIP)

**Patterns**:
```php
// Placeholder highlighting
preg_replace('/(\{[^}]+\})/', '<span style="color: #06b6d4;">$1</span>', e($state));

// Language display format
$suffix_code != ''
    ? "{$locale->name} ({$suffix_name}) - {$locale->locale}_{$suffix_code}"
    : "{$locale->name} - {$locale->locale}";
```

### filament-specialist

**Activates on**: filament, resource, livewire, admin, table, form, schema, action, page

**Domain Knowledge**:
- Filament 5 uses `Schema` class (NOT `Form` class) for forms
- SPA mode enabled at root path `/`
- Database transactions on all operations
- Custom pages use `InteractsWithTable` + `InteractsWithRecord` traits
- Global search shortcut: `Cmd+F` / `Ctrl+F`

**Key Files**:
- `app/Providers/Filament/AppPanelProvider.php` - Panel configuration
- `app/Filament/Resources/Projects/ProjectResource.php` - Main resource
- `app/Filament/Resources/Projects/Pages/ManageProjectLanguages.php` - Custom page pattern
- `resources/views/filament/resources/project-resource/pages/` - Custom Blade views

**Patterns**:
```php
// Filament 5 Schema API (NOT Form)
public function form(Schema $schema): Schema
{
    return $schema->components([...]);
}

// Action groups with icons
->recordActions([
    ActionGroup::make([
        EditAction::make(),
        Action::make('languages')->icon('heroicon-o-globe-alt'),
    ])->icon('heroicon-m-ellipsis-horizontal')
])

// Custom page traits
use InteractsWithTable, InteractsWithRecord;
```

---

## Global Agent References

These agents are available from `~/.claude/agents/` for cross-project tasks:

| Agent | Model | Use Case |
|-------|-------|----------|
| **security-auditor** | opus | OWASP vulnerabilities, auth security, injection prevention |
| **code-quality** | sonnet | Code review, refactoring, best practices |
| **database-architect** | sonnet | Schema design, migrations, query optimization |
| **performance-optimizer** | sonnet | Profiling, bottleneck analysis, caching |
| **test-automation** | sonnet | PHPUnit tests, coverage analysis, TDD |
| **devops-automation** | sonnet | Docker, CI/CD, deployment |
| **documentation-maintainer** | haiku | README, API docs, inline comments |
| **incident-commander** | opus | Production emergencies, rapid triage |
| **frontend-specialist** | sonnet | Tailwind, Vite, responsive design |
| **api-backend** | sonnet | REST endpoints, validation, middleware |
| **architecture-planner** | sonnet | System design, API contracts |
| **meta-agent** | opus | Agent creation and coordination |

---

## Filament Architecture

### Panel Configuration (`AppPanelProvider`)
- Path: `/` (root)
- SPA mode enabled
- Database transactions on all operations
- Global search: `Cmd+F` / `Ctrl+F`
- Custom login page using Jumia ACL OAuth

### Resource Structure
```
app/Filament/
├── Resources/Projects/
│   ├── ProjectResource.php              # Table + form definitions
│   └── Pages/
│       ├── ListProjects.php             # Index with actions dropdown
│       ├── CreateProject.php            # Create form (no "create another")
│       ├── EditProject.php              # Edit with delete/restore actions
│       ├── ManageProjectLanguages.php   # Custom page with embedded table
│       └── ManageProjectTranslations.php # Custom page with embedded table (WIP)
├── Clusters/Settings/
│   ├── SettingsCluster.php              # Navigation grouping
│   └── Pages/Integrations.php           # OpenAI settings (Spatie Settings)
└── Pages/Auth/Login.php                 # Custom OAuth login UI
```

### Custom Pages Pattern
`ManageProjectLanguages` and `ManageProjectTranslations` use:
- `InteractsWithTable` trait for embedded tables
- `InteractsWithRecord` trait for parent record context
- Custom Blade views at `resources/views/filament/resources/project-resource/pages/`

## Authentication Flow

1. User clicks "Sign in with Jumia" on custom Login page
2. Redirects to `/login/acl` → Socialite OAuth flow
3. Callback at `/login/acl/callback`:
   - Creates/updates User from ACL response
   - Fetches permissions via `AclModuleApi::getPermissionsForUser()`
   - Logs in user with remember token
4. User model uses `HasPermissions` trait from ACL Module

**No local passwords** - the `password` column was dropped from users table.

## Application Settings

Uses Spatie Laravel Settings for encrypted storage:
- `IntegrationSettings`: OpenAI integration toggle and API key (encrypted)
- Settings migrations in `database/settings/`
- Managed via Filament SettingsPage at `/settings/integrations`

## Current Development Status

### Completed
- Project CRUD with soft deletes and restore
- Language management per project (add/edit/delete with inheritance)
- Locale seeding from PHP's ResourceBundle (700+ locales)
- ACL authentication integration
- OpenAI integration settings UI

### Work in Progress (WIP)
- **ManageProjectTranslations page** - has debug code (`//dd()`) and commented sections
- Translation editing form incomplete (tabbed interface started)
- Filter by language in translations table (partially working)

### Known TODOs (in code)
- `ManageProjectLanguages.php:174-175`: Validation for unique project_id + locale_id pair
- `ManageProjectTranslations.php:203-204`: Validation for unique project_id + key pair
- `Keys` model has commented `status` enum field
- `KeyTranslations` model has commented `status` enum field

## Code Patterns

### Filament 5 Schema API
Forms use `Schema` class (not `Form`):
```php
public function form(Schema $schema): Schema
{
    return $schema->components([...]);
}
```

### Table Actions Pattern
ProjectResource uses action groups with icons:
```php
->recordActions([
    ActionGroup::make([
        EditAction::make(),
        Action::make('languages')->icon('heroicon-o-globe-alt'),
        // ...
    ])->icon('heroicon-m-ellipsis-horizontal')
])
```

### Language Display Format
Consistent format across all language dropdowns:
```php
// Without suffix: "English - en"
// With suffix: "Portuguese (Brazil) - pt_BR"
if ($projectLanguages->suffix_code != '') {
    return "{$locale->name} ({$suffix_name}) - {$locale->locale}_{$suffix_code}";
}
return "{$locale->name} - {$locale->locale}";
```

### Placeholder Highlighting in Translations
Translations display `{placeholders}` in cyan:
```php
->formatStateUsing(function ($state) {
    return preg_replace('/(\{[^}]+\})/', '<span style="color: #06b6d4;">$1</span>', e($state));
})->html()
```

## Conventions

- **Commits**: Gitmoji prefixes (`:sparkles:`, `:bug:`, `:recycle:`, `:arrow_up:`)
- **Code style**: StyleCI with Laravel preset (`.styleci.yml`)
- **Navigation icons**: Heroicons (outline style)
- **Primary color**: Cyan (`Color::Cyan`)

## Testing

Only example tests exist. When adding tests:
- Feature tests extend `Tests\TestCase` (Laravel's testing)
- Unit tests extend `PHPUnit\Framework\TestCase` directly
- Database tests should use `RefreshDatabase` trait (commented out in example)

---

## Change Log

### v1.1.0 - Agent Auto-Activation Integration

**Added:**
- Agent Auto-Activation section with trigger keywords and confidence levels
- Multi-agent workflow patterns for common tasks
- JTranslate-specific agents: `translation-manager`, `filament-specialist`
- Global Agent References table (12 agents from `~/.claude/agents/`)

**Configuration:**
- Confidence threshold: >= 0.8 for auto-activation
- Critical operations (security, incidents) use Opus model
- Standard operations use Sonnet model

**Rationale:**
Integrates ULTRATHINK coordination system from global configuration, enabling intelligent agent selection based on task context while preserving all existing project documentation.
