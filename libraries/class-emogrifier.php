<?php
//phpcs:disable

namespace Sublium_Pelago;

/**
 * This class provides functions for converting CSS styles into inline style attributes in your HTML code.
 *
 * For more information, please see the README.md file.
 */
class Emogrifier {
	public $content = null;
	public $css = null;

	public function __construct( $content, $css ) {
		$this->content = $content;
		$this->css     = $css;
	}

	/**
	 * Register Emogrifier namespace autoloader
	 *
	 * @return void
	 */
	private function load_emogrifier_classes() {
		if ( class_exists( '\Sublium_Emogrifier\Pelago\Emogrifier\CssInliner' ) ) {
			return;
		}

		// Register namespace autoloader for Emogrifier classes
		spl_autoload_register( function ( $class ) {
			// Handle Sublium_Emogrifier namespace
			if ( strpos( $class, 'Sublium_Emogrifier\\' ) !== 0 ) {
				return;
			}

			// Remove the namespace prefix
			$relative_class = substr( $class, strlen( 'Sublium_Emogrifier\\' ) );

			// Map namespaces to directories
			$namespace_map = array(
				'Pelago\\Emogrifier\\' => __DIR__ . '/Emogrifier/pelago/emogrifier/src/',
				'Symfony\\Component\\CssSelector\\' => __DIR__ . '/Emogrifier/symfony/css-selector/',
				'Sabberworm\\CSS\\' => __DIR__ . '/Emogrifier/sabberworm/php-css-parser/src/',
			);

			foreach ( $namespace_map as $namespace => $base_dir ) {
				if ( strpos( $relative_class, $namespace ) === 0 ) {
					$file = $base_dir . str_replace( '\\', '/', substr( $relative_class, strlen( $namespace ) ) ) . '.php';
					if ( file_exists( $file ) ) {
						require_once $file;
						return true;
					}
				}
			}

			return false;
		}, true, true );
	}

	/**
	 * Applies $this->css to the given HTML and returns the HTML with the CSS
	 * applied.
	 *
	 * This method places the CSS inline.
	 *
	 * @return string
	 *
	 * @throws \BadMethodCallException
	 */
	public function emogrify() {
		if ( version_compare( phpversion(), '8.0.3', '<' ) ) {
			return $this->old_library();
		}

		$this->load_emogrifier_classes();

		$css_inliner  = \Sublium_Emogrifier\Pelago\Emogrifier\CssInliner::fromHtml( $this->content )->inlineCss( $this->css );
		$dom_document = $css_inliner->getDomDocument();

		$content = \Sublium_Emogrifier\Pelago\Emogrifier\HtmlProcessor\CssToAttributeConverter::fromDomDocument( $dom_document )->convertCssToVisualAttributes()->render();

		return defined( 'SUBLIUM_WCS_MINIFY_MAIL_CONTENT' ) && SUBLIUM_WCS_MINIFY_MAIL_CONTENT ? self::minifyHtmlData( $content ) : $content;
	}

	/**
	 * Applies $this->css to the given HTML and returns the body with the CSS
	 * applied.
	 *
	 * This method places the CSS inline.
	 *
	 * @return string
	 *
	 * @throws \BadMethodCallException
	 */
	public function emogrifyBodyContent() {
		if ( version_compare( phpversion(), '8.0.3', '<' ) ) {
			return $this->old_library( 'emogrifyBodyContent' );
		}

		$this->load_emogrifier_classes();

		$css_inliner = \Sublium_Emogrifier\Pelago\Emogrifier\CssInliner::fromHtml( $this->content )->inlineCss( $this->css );

		$dom_document = $css_inliner->getDomDocument();

		$content = \Sublium_Emogrifier\Pelago\Emogrifier\HtmlProcessor\CssToAttributeConverter::fromDomDocument( $dom_document )->convertCssToVisualAttributes()->renderBodyContent();

		return $content;
	}

	/**
	 * Use legacy emogrify library
	 *
	 * @param $called_from
	 *
	 * @return string
	 */
	public function old_library( $called_from = null ) {
		if ( ! class_exists( 'Sublium_Pelago\Emogrifier_V1' ) ) {
			include_once SUBLIUM_WCS_PLUGIN_DIR . '/libraries/class-emogrifier-v1.php'; // phpcs:ignoreFile
		}

		$emogrifier = new Emogrifier_V1( $this->content, $this->css );

		if ( 'emogrifyBodyContent' === $called_from ) {
			return $emogrifier->emogrifyBodyContent();
		}

		return $emogrifier->emogrify();
	}

}
