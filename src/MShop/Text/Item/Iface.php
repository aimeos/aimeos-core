<?php

/**
 * @license LGPLv3, https://opensource.org/licenses/LGPL-3.0
 * @copyright Aimeos (aimeos.org), 2015-2026
 * @package MShop
 * @subpackage Text
 */


namespace Aimeos\MShop\Text\Item;


/**
 * Generic interface for text items created and saved by text managers.
 *
 * @package MShop
 * @subpackage Text
 */
interface Iface
	extends \Aimeos\MShop\Common\Item\Iface, \Aimeos\MShop\Common\Item\Domain\Iface,
		\Aimeos\MShop\Common\Item\ListsRef\Iface, \Aimeos\MShop\Common\Item\Status\Iface,
		\Aimeos\MShop\Common\Item\TypeRef\Iface
{
	/**
	 * Returns the ISO language code.
	 *
	 * @return string|null ISO language code (e.g. de or de_DE)
	 */
	public function getLanguageId() : ?string;

	/**
	 * Sets the ISO language code.
	 *
	 * @param string|null $langid ISO language code (e.g. de or de_DE)
	 * @return static Text item for chaining method calls
	 */
	public function setLanguageId( ?string $langid ) : static;

	/**
	 * Returns the content of the text item.
	 *
	 * @return string Content of the text item
	 */
	public function getContent() : string;

	/**
	 * Sets the content of the text item.
	 *
	 * @param string $text Content of the text item
	 * @return static Text item for chaining method calls
	 */
	public function setContent( string $text ) : static;

	/**
	 * Returns the name of the attribute item.
	 *
	 * @return string Label of the attribute item
	 */
	public function getLabel() : string;

	/**
	 * Sets the new label of the attribute item.
	 *
	 * @param string $label Type label of the attribute item
	 * @return static Text item for chaining method calls
	 */
	public function setLabel( ?string $label ) : static;

	/**
	 * Tests if the content of the text item is formatted using Markdown
	 *
	 * @return bool TRUE if the content is Markdown, FALSE if it's plain text
	 */
	public function isMarkdown() : bool;

	/**
	 * Returns the content as HTML which is safe for output
	 *
	 * Markdown is converted to HTML with raw HTML escaped while plain text is escaped completely.
	 *
	 * @return string HTML content
	 */
	public function toHtml() : string;

	/**
	 * Returns the content as plain text without formatting, e.g. for search indexes or meta tags
	 *
	 * The returned text isn't encoded and must be escaped depending on the output.
	 *
	 * @return string Plain text content
	 */
	public function toText() : string;
}
