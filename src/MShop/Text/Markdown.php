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
	/**
	 * HTML elements which are used for detecting HTML content
	 *
	 * Tag-like text which isn't an HTML element, e.g. "<XL>" in "Use size <XL>", is no HTML.
	 */
	private const ELEMENTS = 'a|abbr|address|article|aside|audio|b|bdi|bdo|big|blockquote|body|br|button|caption|center|cite|code|col|colgroup|dd|del|details|dfn|div|dl|dt|em|embed|fieldset|figcaption|figure|font|footer|form|h[1-6]|head|header|hr|html|i|iframe|img|input|ins|kbd|label|li|link|main|mark|meta|nav|object|ol|p|picture|pre|q|s|samp|script|section|select|small|source|span|strike|strong|style|sub|summary|sup|svg|table|tbody|td|textarea|tfoot|th|thead|title|tr|tt|u|ul|var|video';

	private static ?\League\CommonMark\ConverterInterface $converter = null;
	private static ?\League\HTMLToMarkdown\HtmlConverter $htmlConverter = null;


	/**
	 * Returns the converter for transforming Markdown to HTML or replaces it
	 *
	 * Use your own converter to support additional Markdown extensions but make sure
	 * that raw HTML is escaped and unsafe links are removed like in the default one.
	 *
	 * @param \League\CommonMark\ConverterInterface|null $converter New converter or NULL to return the current one
	 * @return \League\CommonMark\ConverterInterface Converter object
	 */
	public static function converter( ?\League\CommonMark\ConverterInterface $converter = null ) : \League\CommonMark\ConverterInterface
	{
		if( $converter ) {
			return self::$converter = $converter;
		}

		if( !isset( self::$converter ) )
		{
			$env = new \League\CommonMark\Environment\Environment( [
				'allow_unsafe_links' => false,
				'html_input' => 'escape',
				'max_delimiters_per_line' => 1000,
				'max_nesting_level' => 100,
			] );
			$env->addExtension( new \League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension() );
			$env->addExtension( new \League\CommonMark\Extension\Strikethrough\StrikethroughExtension() );
			$env->addExtension( new \League\CommonMark\Extension\Table\TableExtension() );

			self::$converter = new \League\CommonMark\MarkdownConverter( $env );
		}

		return self::$converter;
	}


	/**
	 * Converts HTML to Markdown, e.g. for migrating or importing HTML texts
	 *
	 * HTML without block elements like texts from the WordPress classic editor is split into
	 * paragraphs at empty lines and line breaks are kept. Requires the "league/html-to-markdown" package.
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

		if( !isset( self::$htmlConverter ) )
		{
			self::$htmlConverter = new \League\HTMLToMarkdown\HtmlConverter( [
				'header_style' => 'atx',
				'remove_nodes' => 'head script style iframe object embed',
				'strip_placeholder_links' => true,
				'strip_tags' => true,
			] );
			self::$htmlConverter->getEnvironment()->addConverter( new \League\HTMLToMarkdown\Converter\TableConverter() );
		}

		if( !preg_match( '#<(p|div|h[1-6]|ul|ol|table|blockquote|pre)[\s>]#i', $html ) )
		{
			$list = preg_split( '/\n\s*\n/', trim( $html ) ) ?: [];
			$html = '<p>' . implode( '</p><p>', array_map( fn( $str ) => nl2br( $str, false ), $list ) ) . '</p>';
		}

		return trim( self::$htmlConverter->convert( $html ) );
	}


	/**
	 * Checks if the text contains HTML tags
	 *
	 * Only complete tags of known HTML elements are considered, so Markdown autolinks like
	 * <https://aimeos.org> and tag-like text such as "<XL>" aren't treated as HTML. Thus,
	 * Markdown content isn't converted again if a migration is executed more than once.
	 *
	 * @param string $text Text content
	 * @return bool TRUE if the text contains HTML tags, FALSE if not
	 */
	public static function hasHtml( string $text ) : bool
	{
		return (bool) preg_match( '#</?(' . self::ELEMENTS . ')(\s[^>]*)?/?>#i', $text );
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
		return trim( (string) self::converter()->convert( $text ) );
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
		return self::strip( self::html( $text ) );
	}


	/**
	 * Converts HTML to plain text
	 *
	 * Removes all HTML tags, decodes HTML entities and replaces line breaks by spaces. Text which
	 * is encoded like "&lt;b&gt;" is returned as "<b>", so the returned text must be escaped
	 * depending on the output.
	 *
	 * @param string $html HTML content
	 * @return string Plain text
	 */
	public static function strip( string $html ) : string
	{
		// separate the content of block elements like "<p>A</p><p>B</p>" by spaces
		$html = (string) preg_replace( '#<(/?(?:p|div|br|li|dd|dt|h[1-6]|tr|td|th|blockquote|pre|hr)\b)#i', ' <$1', $html );
		$text = html_entity_decode( strip_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}
}
