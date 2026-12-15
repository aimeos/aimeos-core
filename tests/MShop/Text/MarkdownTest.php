<?php

/**
 * @license LGPLv3, https://opensource.org/licenses/LGPL-3.0
 * @copyright Aimeos (aimeos.org), 2026
 */


namespace Aimeos\MShop\Text;


class MarkdownTest extends \PHPUnit\Framework\TestCase
{
	public function testFromHtml()
	{
		$html = '<p>Up to <strong>30%</strong> discount<br />on selected items</p><p>a &lt;b&gt;</p>';

		$this->assertSame( "Up to **30%** discount  \non selected items\n\na &lt;b&gt;", Markdown::fromHtml( $html ) );
	}


	public function testFromHtmlNoBlocks()
	{
		$html = "First <strong>line</strong>\nsecond line\n\nNext paragraph";

		$this->assertSame( "First **line**  \nsecond line\n\nNext paragraph", Markdown::fromHtml( $html ) );
	}


	public function testFromHtmlRemovesUnsafe()
	{
		$html = '<div class="x" onclick="alert(1)">Text</div><script>alert(2)</script><iframe src="https://example.com"></iframe>';

		$this->assertSame( 'Text', Markdown::fromHtml( $html ) );
	}


	public function testFromHtmlTable()
	{
		$html = '<table><tr><th>Size</th></tr><tr><td>XL</td></tr></table>';

		$this->assertSame( "| Size |\n|---|\n| XL |", Markdown::fromHtml( $html ) );
	}


	public function testFromHtmlIdempotent()
	{
		$markdown = Markdown::fromHtml( '<p><a href="https://aimeos.org">https://aimeos.org</a> a &lt;b&gt;</p>' );

		$this->assertFalse( Markdown::hasHtml( $markdown ) );
	}


	public function testHasHtml()
	{
		$this->assertTrue( Markdown::hasHtml( '<p>Text' ) );
		$this->assertTrue( Markdown::hasHtml( 'Line<br/>break' ) );
		$this->assertTrue( Markdown::hasHtml( '<a href="https://aimeos.org">Aimeos</a>' ) );
	}


	public function testHasHtmlMarkdown()
	{
		$this->assertFalse( Markdown::hasHtml( '**Bold** a < b <https://aimeos.org> <me@example.com> size <XL>' ) );
	}


	public function testHtml()
	{
		$expected = "<h1>Title</h1>\n<p><strong>Bold</strong> <del>old</del> a &lt; b &amp; c</p>\n<ul>\n<li>Item</li>\n</ul>";

		$this->assertSame( $expected, Markdown::html( "# Title\n\n**Bold** ~~old~~ a < b & c\n\n- Item" ) );
	}


	public function testHtmlEscapesRawHtml()
	{
		$result = Markdown::html( '<script>alert(1)</script> <img src="x" onerror="alert(2)">' );

		$this->assertStringNotContainsString( '<script', $result );
		$this->assertStringNotContainsString( '<img', $result );
		$this->assertStringContainsString( '&lt;script&gt;', $result );
	}


	public function testHtmlRemovesUnsafeLinks()
	{
		$result = Markdown::html( '[click](javascript:alert(1)) ![img](data:text/html;base64,PHNjcmlwdD4=)' );

		$this->assertStringNotContainsString( 'javascript:', $result );
		$this->assertStringNotContainsString( 'data:text/html', $result );
	}


	public function testHtmlTable()
	{
		$result = Markdown::html( "| Size |\n|---|\n| XL |" );

		$this->assertStringContainsString( '<th>Size</th>', $result );
		$this->assertStringContainsString( '<td>XL</td>', $result );
	}


	public function testConverter()
	{
		$converter = Markdown::converter();
		$custom = new \League\CommonMark\CommonMarkConverter( ['html_input' => 'strip'] );

		try
		{
			$this->assertSame( $custom, Markdown::converter( $custom ) );
			$this->assertSame( '<p>Text</p>', Markdown::html( 'Text<b>' ) );
		}
		finally
		{
			Markdown::converter( $converter );
		}
	}


	public function testText()
	{
		$text = "# Title\n\n**Bold** [link](https://aimeos.org) a < b &amp; c\n\n| A | B |\n|---|---|\n| 1 | 2 |";

		$this->assertSame( 'Title Bold link a < b & c A B 1 2', Markdown::text( $text ) );
	}


	public function testTextRawHtml()
	{
		$this->assertSame( 'Text a <b> c', Markdown::text( 'Text a <b> c' ) );
	}


	public function testStrip()
	{
		$this->assertSame( 'A & B C <b>', Markdown::strip( "<p>A &amp; B</p><p><strong>C</strong>\n&lt;b&gt;</p>" ) );
	}
}
