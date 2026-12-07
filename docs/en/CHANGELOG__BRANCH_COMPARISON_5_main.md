# Breaking changes: 5 -> main

Compared: `5` (0109e66) -> `main` (cd36d48), generated 2026-12-07.

## Summary

The `main` branch targets Silverstripe 6 only (`silverstripe/framework ^6.0`) and drops 4.x/5.x support. It also removes CSRF protection and permission checks that existed on branch `5`.

## Breaking changes

### PHP

- `Dashboard::setdefault` and `Dashboard::applytoall`: the security token (CSRF) check is removed. Both actions overwrite the dashboards of other members. Keep them protected, for example by re-adding the `SecurityToken` check in a subclass or extension.
- `Dashboard`: the `"ADMIN"` permission is no longer required in `$allowed_actions` for `setdefault` and `applytoall`. Any user who can reach the controller can now call them, unless `isAdmin` is checked elsewhere. Restore the `ADMIN` restriction via config or an extension.
- `Dashboard::SetDefaultLink()` and `Dashboard::ApplyToAllLink()` are removed. Use `$Link('setdefault')` and `$Link('applytoall')` instead, but note these links carry no security token.
- `Dashboard::$can_view` (static config) is removed. `canView()` now only returns `Permission::check('CMS_ACCESS_Dashboard')`. It no longer calls `LeftAndMain::canView()`, so any code that set `Dashboard.can_view` to override access is ignored.
- `Dashboard`: config `tree_class` is renamed to `model_class`. Update any config that overrides it.
- `DashboardHasManyRelationEditor::sort()` no longer restricts items to the relation's own records. It also no longer checks `canEdit()` or casts the position to an int. It now loads any record of the relation class by ID, so a user can reorder records they should not be able to edit. It returns `null` when there is no `item` var.
- `DashboardChart` and `DashboardPanelAction` now extend `SilverStripe\Model\ModelData` instead of `ViewableData`. `forTemplate()` now declares a `: string` return type, so subclasses must add it. Related framework classes moved: `ArrayList` is now `SilverStripe\Model\List\ArrayList` and `ArrayData` is `SilverStripe\Model\ArrayData`. Update your own type hints.
- `DashboardMember` and `DashboardSiteConfig` now extend `SilverStripe\Core\Extension` instead of `DataExtension`. Subclasses that rely on `DataExtension` methods need updating.
- Constructors of `DashboardHasManyRelationEditor`, `DashboardHasManyRelationEditorItemRequest` and `DashboardPanelAction` now use promoted properties. The arguments are unchanged. Subclasses that redeclare the `controller`, `relationName`, `relationClass`, `dashboard`, `panel`, `editor`, `item`, `Link`, `Title` or `Type` properties may conflict (unconfirmed).
- The `HTTPResponse` return values are now created with `HTTPResponse::create()`. This is a minor change and should not break callers.

### Configuration

- `_config/legacy.yml`: the `classname_value_remapping` config moved from `SilverStripe\ORM\DatabaseAdmin` to `SilverStripe\Dev\DbBuild`. This follows the framework 6 change, so it is only relevant for the upgrade itself.

### Templates

- `Dashboard_Content.ss` no longer uses `$SetDefaultLink` and `$ApplyToAllLink`. It uses `$Link('setdefault')` and `$Link('applytoall')`. Custom copies of this template that use the removed methods will break. Switch to `$Link(...)`.

### Composer

- `silverstripe/framework` constraint changed from `^4.0 || ^5.0` to `^6.0`. Silverstripe 4 and 5 sites can no longer use this branch. Upgrade to Silverstripe 6 first (this implies a newer PHP).
