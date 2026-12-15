<?php

/**
 * @license LGPLv3, https://opensource.org/licenses/LGPL-3.0
 * @copyright Aimeos (aimeos.org), 2026
 * @package MShop
 * @subpackage Text
 */


namespace Aimeos\MShop\Text;


/**
 * Converts Markdown text content to HTML or plain text and HTML to Markdown
 *
 * @package MShop
 * @subpackage Text
 */
class Markdown
{
	private static ?\League\CommonMark\MarkdownConverter $converter = null;


	/**
	 * Converts HTML to Markdown, e.g. for migrating or importing HTML texts
	 *
	 * Requires the "league/html-to-markdown" package.
	 *
	 * @param string $html HTML content
	 * @return string Markdown content
	 * @throws \Aimeos\MShop\Text\Exception If the "league/html-to-markdown" package isn't installed
	 */
	public static function fromHtml( string $html ) : string
	{
		if( !class_exists( \League\HTMLToMarkdown\HtmlConverter::class ) )
		{
			$msg = 'Converting HTML to Markdown requires the "league/html-to-markdown" package, run "composer require league/html-to-markdown"';
			throw new \Aimeos\MShop\Text\Exception( $msg );
		}

		$converter = new \League\HTMLToMarkdown\HtmlConverter( [
			'header_style' => 'atx',
			'remove_nodes' => 'head script style iframe object embed',
			'strip_placeholder_links' => true,
			'strip_tags' => true,
		] );
		$converter->getEnvironment()->addConverter( new \League\HTMLToMarkdown\Converter\TableConverter() );

		return trim( $converter->convert( $html ) );
	}


	/**
	 * Checks if the text contains HTML tags
	 *
	 * Markdown autolinks like <https://aimeos.org> or <me@example.com> aren't considered as HTML tags.
	 *
	 * @param string $text Text content
	 * @return bool TRUE if the text contains HTML tags, FALSE if not
	 */
	public static function hasHtml( string $text ) : bool
	{
		return (bool) preg_match( '#</?[a-z][a-z0-9]*(\s[^>]*)?/?>#i', $text );
	}


	/**
	 * Converts Markdown to HTML
	 *
	 * Raw HTML within the Markdown text is escaped and unsafe links like javascript: are removed,
	 * so the returned HTML is safe to output without further sanitizing.
	 *
	 * @param string $text Markdown content
	 * @return string HTML content
	 */
	public static function html( string $text ) : string
	{
		if( !isset( self::$converter ) )
		{
			$env = new \League\CommonMark\Environment\Environment( [
				'allow_unsafe_links' => false,
				'html_input' => 'escape',
				'max_nesting_level' => 100,
			] );
			$env->addExtension( new \League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension() );
			$env->addExtension( new \League\CommonMark\Extension\Strikethrough\StrikethroughExtension() );
			$env->addExtension( new \League\CommonMark\Extension\Table\TableExtension() );

			self::$converter = new \League\CommonMark\MarkdownConverter( $env );
		}

		return trim( (string) self::$converter->convert( $text ) );
	}


	/**
	 * Converts Markdown to plain text
	 *
	 * Removes all formatting and HTML tags and replaces line breaks by spaces, e.g. for search indexes,
	 * meta tags or feeds. The returned text isn't encoded and must be escaped depending on the output.
	 *
	 * @param string $text Markdown content
	 * @return string Plain text
	 */
	public static function text( string $text ) : string
	{
		$text = html_entity_decode( strip_tags( self::html( $text ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( (string) preg_replace( '/\s+/u', ' ', strip_tags( $text ) ) );
	}
}
