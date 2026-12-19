<?php
/**
 * Decides whether the front page shows contact sheets.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * The front page template shows a site's series as contact sheets, but only on a site whose front page is its latest posts and which has series to show, and only on the first page of them: /page/2/ and the pages after it show the blog, so the sheets are not printed again. On any other site WordPress's usual front page is used instead: the page chosen in Settings → Reading, or else the blog. The theme never changes the front page setting.
 */
final class FrontPage {

	/**
	 * The front page template's name, with and without its file extension.
	 *
	 * @var list<string>
	 */
	private const TEMPLATES = array( 'front-page.php', 'front-page' );

	/**
	 * Creates the check.
	 *
	 * @param SheetSource $source Where the contact sheets come from.
	 */
	public function __construct(
		private readonly SheetSource $source
	) {}

	/**
	 * Hooks the check into the choice of the front page's template.
	 */
	public function register(): void {
		add_filter( 'frontpage_template_hierarchy', array( $this, 'filter' ) );
	}

	/**
	 * Tells whether the front page shows contact sheets.
	 *
	 * @return bool True when Settings → Reading shows the latest posts, the first page of them is asked for and there is at least one contact sheet.
	 */
	public function shows_contact_sheets(): bool {
		return 'posts' === get_option( 'show_on_front' ) && ! is_paged() && array() !== $this->source->sheets();
	}

	/**
	 * Filters the templates WordPress looks for when it shows the front page, leaving out the front page template when there are no contact sheets to show, so WordPress falls back to the page chosen in its settings or to the blog.
	 *
	 * @param array<string> $templates The template files to look for, most specific first.
	 * @return list<string> The files to look for.
	 */
	public function filter( array $templates ): array {
		return $this->shows_contact_sheets() ? array_values( $templates ) : array_values( array_diff( $templates, self::TEMPLATES ) );
	}
}
