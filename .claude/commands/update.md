# Update Documentation

Update the plugin's documentation files based on recent code changes and conversation context.

## Instructions

When this command is invoked, perform the following tasks:

### 1. Analyze Recent Changes

First, understand what has changed by:

1. **Review conversation context** - Look at what was discussed and implemented in this session
2. **Check recently modified files** - Use `git status` or scan the `src/` directory for new/modified classes
3. **Identify new patterns, services, or modules** - Look for new service classes, endpoints, or architectural changes

### 2. Update CLAUDE.md

Update `/Users/shahnuralam/Sites/wpdmpro/wp-content/plugins/wpdm-premium-packages/CLAUDE.md` with:

- **New Service Classes**: Add documentation for any new services created (e.g., SettingsService, MetaboxService)
- **Directory Structure**: Update if new directories were added under `src/`
- **Service Accessors**: Update the accessor methods table if new ones were added
- **Registered Services**: Update the services table in the "New Architecture" section
- **New Patterns**: Document any new coding patterns or conventions established
- **API Endpoints**: Add new REST API endpoints if created
- **Helper Functions**: Document new utility functions
- **Database Changes**: Note any new tables, columns, or indexes

### 3. Update IMPROVEMENT-PLAN.md

Update `/Users/shahnuralam/Sites/wpdmpro/wp-content/plugins/wpdm-premium-packages/IMPROVEMENT-PLAN.md` with:

- **Mark completed items** with ✅ and date
- **Update status** of in-progress items
- **Add new items** discovered during development
- **Update phase status** if a phase is completed
- **Update "Last Updated" date** at the top

### 4. Update ROADMAP.md

Update `/Users/shahnuralam/Sites/wpdmpro/wp-content/plugins/wpdm-premium-packages/ROADMAP.md` with:

- **Mark completed features** with ✅ and version/date
- **Update version milestones** table
- **Update "Last Updated" date** at the top
- **Move completed items** from "Up Next" to "Recent Releases" if appropriate
- **Add new discovered tasks** to appropriate phases
- **Update competitor analysis** if relevant

### 5. Summary

After updating all files, provide a brief summary of:
- What was updated in each file
- Any items that couldn't be updated (missing information)
- Suggestions for additional documentation needed

## Output Format

Provide updates in this order:
1. CLAUDE.md changes
2. IMPROVEMENT-PLAN.md changes
3. ROADMAP.md changes
4. Summary

Use the Edit tool to make precise changes rather than rewriting entire sections.

## Important Notes

- **Preserve existing content** - Only add/update relevant sections, don't remove existing documentation
- **Use consistent formatting** - Match the existing markdown style in each file
- **Include dates** - Use format "January 17, 2026" or "(Jan 2026)"
- **Be specific** - Include file paths, class names, and method names where applicable
- **Don't duplicate** - Check if information already exists before adding

## Example Updates

### CLAUDE.md Example
```markdown
### SettingsService

Located at `src/Admin/Settings/SettingsService.php`

Manages Premium Package settings tabs and pages in WPDM settings.

**Key Methods:**
- `register()` - Registers all settings hooks
- `getSetting($key, $default)` - Get setting with nested key support
- `updateSetting($key, $value)` - Update a specific setting
```

### ROADMAP.md Example
```markdown
- [x] Modern Settings module with service pattern ✅ (Jan 2026 - `src/Admin/Settings/`)
  - [x] SettingsService orchestration
  - [x] Settings tab registration
  - [x] Privacy settings panel
```
