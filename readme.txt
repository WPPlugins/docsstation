=== Docs Station === Contributors: sanjit507 Tags: documentation,
knowledge base, docs, learning, wiki Requires at least: 5.2 Tested up
to: 7.1 Requires PHP: 7.4 Stable tag: 1.5.0 License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Publish searchable documentation with categories, responsive reading
pages, table of contents, bookmarks, progress tracking, and personal
notes.

== Description ==

Docs Station adds a documentation library to WordPress. Create and
categorize documents in the editor, then publish responsive reading
pages with breadcrumbs, category navigation, search, an automatic table
of contents, and an optional audio reader. Readers can use the learning
dashboard shortcode to manage bookmarks, completed documents, personal
notes, and items marked for review. Category settings let administrators
hide sections from global listings or give them an isolated sidebar.

== Installation ==

1.  Upload the docsstation directory to /wp-content/plugins/.
2.  Activate Docs Station through the ‘Plugins’ menu in WordPress.
3.  Go to Docs Station > Add Document and publish your first article.
4.  Assign a Category, then publish.

If rewrite rules prevent document URLs from resolving, visit Settings >
Permalinks and click Save Changes once.

== Frequently Asked Questions ==

= Does Docs Station work with any WordPress theme? = Yes. Docs Station
includes self-contained responsive templates and full layout controls
that work with any standard block or classic theme.

= How do I display the user learning dashboard? = Add the
[docsstation_dashboard] shortcode to any page. Logged-in users will see
their bookmarks, completed documents, personal notes, and review items.

= Can I hide specific documentation categories from global archives? =
Yes. In Docs Station > Categories, edit any category and check “Hide
from global documentation” or “Isolated sidebar”.

== Screenshots ==

1.  Docs Station Analytics dashboard with total views, published
    documents, searches, feedback ratings, and most-viewed documents.
2.  WordPress admin document list for managing published documentation.
3.  Arrange Documents screen with category columns and drag-and-drop
    ordering.
4.  Public documentation library with search and category filtering.
5.  Document reading page with category navigation, audio player, and
    table of contents.
6.  Docs Station import and export screen for JSON and WordPress XML.
7.  Docs Station settings for the automatic table of contents and
    text-to-speech player.

== Changelog ==

= 1.5.0 = * Fix WordPress 5.2-5.4 compatibility in DocsStation block
rendering and editor registration. * Scope DocsStation searches to its
own search forms so the site’s regular search remains unchanged. * Keep
password-protected documents out of public search suggestions and
excerpts. * Enqueue DocsStation admin page assets only on plugin
screens, validate import data with nonce verification, and add personal
data export and erasure support.

= 1.4.9 = * Fixed translation comments placement and verified
compatibility with WordPress 7.1. * Added custom modern scrollbars and
redesigned left category navigation and right table-of-contents panels.

= 1.4.8 = * Redesigned the DocsStation Analytics and Arrange Documents
admin screens with modern metrics and sortable cards.

= 1.4.7 = * Overhauled the user learning dashboard with modern metric
cards, category badges, and responsive design.

= 1.4.6 = * Added category isolation options: hide categories from
global documentation and isolate sidebar navigation. * Added native Web
Speech API audio player for document listening. * Added document
completion tracking to frontend controls and learning dashboard.

= 1.1.7 = * Added a drag-and-drop Arrange Documents screen and automatic
ordering for newly added documents.

= 1.1.6 = * Simplified documentation navigation to Categories with all
category documents listed in the sidebar.

= 1.1.4 = * Made left navigation and table of contents independently
sticky and viewport-scrollable.

= 1.1.3 = * Added fixed documentation header positioning and corrected
TOC scroll offset.

= 1.1.2 = * Improved sticky side navigation and smooth table-of-contents
scrolling.

= 1.1.1 = * Added Category filtering to document search.

= 1.1.0 = * Added aggregate document view analytics and an administrator
analytics screen.

= 1.0.9 = * Added administrator JSON import/export for documents,
Categories, and relationships.

= 1.0.8 = * Added private text highlights with secure per-user storage
and removal.

= 1.0.7 = * Added reusable Gutenberg learning blocks for concepts,
formulas, shortcuts, examples, warnings, tips, and revision summaries.

= 1.0.6 = * Added private notes, completion tracking, and important
topic flags.

= 1.0.5 = * Added private bookmarks, learning statuses, secure REST
endpoints, and the [docsstation_dashboard] shortcode.

= 1.0.4 = * Added reading progress, saved font controls, and a saved
dark/light reading theme.

= 1.0.3 = * Improved the left navigation and right table-of-contents
panels with active-section styling.

= 1.0.2 = * Replaced focus mode with independent navigation and
table-of-contents sidebar controls.

= 1.0.1 = * Redesigned the frontend documentation interface with a
full-width responsive layout.

= 1.0.0 = * Initial release of DocsStation core.
