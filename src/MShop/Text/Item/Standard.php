<?php

/**
 * @license LGPLv3, https://opensource.org/licenses/LGPL-3.0
 * @copyright Aimeos (aimeos.org), 2015-2026
 * @package MShop
 * @subpackage Text
 */


namespace Aimeos\MShop\Text\Item;


/**
 * Default text manager implementation.
 *
 * @package MShop
 * @subpackage Text
 */
class Standard
	extends \Aimeos\MShop\Common\Item\Base
	implements \Aimeos\MShop\Text\Item\Iface
{
	use \Aimeos\MShop\Common\Item\ListsRef\Traits;
	use \Aimeos\MShop\Common\Item\TypeRef\Traits;


	/**
	 * Initializes the text item object with the given values.
	 *
	 * @param string $prefix Domain specific prefix string
	 * @param array $values Associative list of key/value pairs
	 */
	public function __construct( string $prefix, array $values = [] )
	{
		parent::__construct( $prefix, $values );

		$this->initListItems( (array) ( $values['.listitems'] ?? [] ) );
	}


	/**
	 * Returns the ISO language code.
	 *
	 * @return string|null ISO language code (e.g. de or de_DE)
	 */
	public function getLanguageId() : ?string
	{
		// @phpstan-ignore return.type
		return $this->get( 'text.languageid' );
	}


	/**
	 * Sets the ISO language code.
	 *
	 * @param string|null $id ISO language code (e.g. de or de_DE)
	 * @return static Text item for chaining method calls
	 * @throws \Aimeos\MShop\Exception If the language ID is invalid
	 */
	public function setLanguageId( ?string $id ) : static
	{
		return $this->set( 'text.languageid', \Aimeos\Utils::language( $id ) );
	}


	/**
	 * Returns the domain of the text item.
	 *
	 * @return string Domain of the text item
	 */
	public function getDomain() : string
	{
		return (string) $this->get( 'text.domain', '' );
	}


	/**
	 * Sets the domain of the text item.
	 *
	 * @param string $domain Domain of the text item
	 * @return static Text item for chaining method calls
	 */
	public function setDomain( string $domain ) : static
	{
		return $this->set( 'text.domain', $this->checkDomain( $domain ) );
	}


	/**
	 * Returns the content of the text item.
	 *
	 * @return string Content of the text item
	 */
	public function getContent() : string
	{
		return (string) $this->get( 'text.content', '' );
	}


	/**
	 * Sets the content of the text item.
	 *
	 * @param string $text Content of the text item
	 * @return static Text item for chaining method calls
	 */
	public function setContent( string $text ) : static
	{
		ini_set( 'mbstring.substitute_character', 'none' );
		return $this->set( 'text.content', @mb_convert_encoding( $text, 'UTF-8', 'UTF-8' ) );
	}


	/**
	 * Returns the name of the attribute item.
	 *
	 * @return string Label of the attribute item
	 */
	public function getLabel() : string
	{
		return (string) $this->get( 'text.label', '' );
	}


	/**
	 * Sets the new label of the attribute item.
	 *
	 * @param string $label Type label of the attribute item
	 * @return static Text item for chaining method calls
	 */
	public function setLabel( ?string $label ) : static
	{
		return $this->set( 'text.label', (string) $label );
	}


	/**
	 * Returns the status of the text item.
	 *
	 * @return int Status of the text item
	 */
	public function getStatus() : int
	{
		return (int) $this->get( 'text.status', 1 );
	}


	/**
	 * Sets the status of the text item.
	 *
	 * @param int $status true/false for enabled/disabled
	 * @return static Text item for chaining method calls
	 */
	public function setStatus( int $status ) : static
	{
		return $this->set( 'text.status', $status );
	}


	/**
	 * Tests if the item is available based on status, time, language and currency
	 *
	 * @return bool True if available, false if not
	 */
	public function isAvailable() : bool
	{
		$langid = $this->get( '.languageid' );

		return parent::isAvailable() && $this->getStatus() > 0 &&
			( $langid === null || $this->getLanguageId() === null || $langid === $this->getLanguageId() );
	}


	/**
	 * Tests if the content of the text item is formatted using Markdown
	 *
	 * @return bool TRUE if the content is Markdown, FALSE if it's plain text
	 */
	public function isMarkdown() : bool
	{
		return in_array( $this->getType(), (array) $this->get( '.markdown', [] ), true );
	}


	/**
	 * Returns the content as HTML which is safe for output
	 *
	 * Markdown is converted to HTML with raw HTML escaped while plain text is escaped completely.
	 *
	 * @return string HTML content
	 */
	public function toHtml() : string
	{
		return $this->isMarkdown()
			? \Aimeos\MShop\Text\Markdown::html( $this->getContent() )
			: nl2br( htmlspecialchars( $this->getContent(), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8' ), false );
	}


	/**
	 * Returns the content as plain text without formatting, e.g. for search indexes or meta tags
	 *
	 * The returned text isn't encoded and must be escaped depending on the output.
	 *
	 * @return string Plain text content
	 */
	public function toText() : string
	{
		return $this->isMarkdown()
			? \Aimeos\MShop\Text\Markdown::text( $this->getContent() )
			: \Aimeos\MShop\Text\Markdown::strip( $this->getContent() );
	}


	/**
	 * Sets the item values from the given array and removes that entries from the list
	 *
	 * @param array &$list Associative list of item keys and their values
	 * @param bool $private True to set private properties too, false for public only
	 * @return static Text item for chaining method calls
	 */
	public function fromArray( array &$list, bool $private = false ) : static
	{
		$item = parent::fromArray( $list, $private );

		foreach( $list as $key => $value )
		{
			switch( $key )
			{
				case 'text.languageid': $item->setLanguageId( $value ? (string) $value : null ); break;
				case 'text.type': $item->setType( (string) $value ); break;
				case 'text.label': $item->setLabel( $value ? (string) $value : null ); break;
				case 'text.domain': $item->setDomain( (string) $value ); break;
				case 'text.content': $item->setContent( (string) $value ); break;
				case 'text.status': $item->setStatus( (int) $value ); break;
				default: continue 2;
			}

			unset( $list[$key] );
		}

		return $item;
	}


	/**
	 * Returns the item values as array.
	 *
	 * @param bool $private True to return private properties, false for public only
	 * @return array Associative list of item properties and their values
	 */
	public function toArray( bool $private = false ) : array
	{
		$list = parent::toArray( $private );

		$list['text.languageid'] = $this->getLanguageId();
		$list['text.type'] = $this->getType();
		$list['text.label'] = $this->getLabel();
		$list['text.domain'] = $this->getDomain();
		$list['text.content'] = $this->getContent();
		$list['text.status'] = $this->getStatus();

		return $list;
	}
}
