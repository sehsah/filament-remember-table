# Screenshot capture guide

Screenshots are pending. This repository contains a package and Testbench tests, not a runnable demo panel. The filenames below are placeholders for genuine captures; no images have been fabricated.

1. Use a real Filament 5 application with this package installed. Run the installer and migration, add `HasRememberTable` to a resource list page, and spread `getTableViewActions()` into its header actions as shown in the root README.
2. Sign in with a user who can access that resource. Use sample records and avoid personal data, credentials or private URLs in the frame.
3. Configure some filters, search, sorting or toggleable columns and save at least two named views. Make one the default; optionally make one public to show the sharing controls.
4. Capture these states as PNG files in this directory:
   - `views-dropdown.png`: open the Views dropdown with the saved view names and available actions visible.
   - `save-view-modal.png`: open the save-view modal with its name, default and sharing fields visible (keep `allow_public_views` enabled).
   - `manage-views-modal.png`: open the manage-views modal with the saved views and management controls visible.
5. Use a consistent viewport, theme and zoom, and crop to include enough table context to explain the feature. Check that all text is readable.
6. Replace the inline-code placeholder image references in the root README with rendered Markdown images after all three files exist.
