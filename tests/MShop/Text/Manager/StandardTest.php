<?php

/**
 * @license LGPLv3, https://opensource.org/licenses/LGPL-3.0
 * @copyright Metaways Infosystems GmbH, 2011
 * @copyright Aimeos (aimeos.org), 2015-2026
 */

namespace Aimeos\MShop\Text\Manager;


class StandardTest extends \PHPUnit\Framework\TestCase
{
	private $context;
	private $object;


	protected function setUp() : void
	{
		$this->context = \TestHelper::context();

		$this->object = new \Aimeos\MShop\Text\Manager\Standard( \TestHelper::context() );
		$this->object = new \Aimeos\MShop\Common\Manager\Decorator\Lists( $this->object, $this->context );
		$this->object = new \Aimeos\MShop\Common\Manager\Decorator\Type( $this->object, $this->context );
		$this->object->setObject( $this->object );
	}


	protected function tearDown() : void
	{
		unset( $this->object, $this->context );
	}


	public function testClear()
	{
		$this->assertInstanceOf( \Aimeos\MShop\Common\Manager\Iface::class, $this->object->clear( [-1] ) );
	}


	public function testDelete()
	{
		$this->assertInstanceOf( \Aimeos\MShop\Common\Manager\Iface::class, $this->object->delete( [-1] ) );
	}


	public function testCreate()
	{
		$textItem = $this->object->create();
		$this->assertInstanceOf( \Aimeos\MShop\Text\Item\Iface::class, $textItem );
	}


	public function testCreateType()
	{
		$item = $this->object->create( ['text.type' => 'name'] );
		$this->assertEquals( 'name', $item->getType() );
	}


	public function testCreateMarkdownNotSanitized()
	{
		$content = "**Bold** <https://aimeos.org> `<p>` a < b <script>alert(1)</script>";

		foreach( ['short', 'long'] as $type )
		{
			$item = $this->object->create( ['text.type' => $type, 'text.content' => $content] );
			$this->assertSame( $content, $item->getContent(), $type );
		}
	}


	public function testCreateMarkdown()
	{
		$this->assertTrue( $this->object->create( ['text.type' => 'long'] )->isMarkdown() );
		$this->assertFalse( $this->object->create( ['text.type' => 'name'] )->isMarkdown() );
	}


	public function testCreatePlainTextNotSanitized()
	{
		$content = 'a < b & c <5';
		$item = $this->object->create( ['text.type' => 'name', 'text.content' => $content] );

		$this->assertSame( $content, $item->getContent() );
	}


	public function testCreateSanitizesIncompleteTags()
	{
		$list = ['Text <img src=x onerror=alert(1)' => 'Text <img src="x">', 'Text <!-- comment' => 'Text'];

		foreach( $list as $content => $expected )
		{
			$item = $this->object->create( ['text.type' => 'name', 'text.content' => $content] );
			$this->assertSame( $expected, $item->getContent(), $content );
		}
	}


	public function testCreateMarkdownConfiguredTypes()
	{
		$config = $this->context->config();
		$types = $config->get( 'mshop/text/manager/markdown/types' );
		$config->set( 'mshop/text/manager/markdown/types', ['custom'] );

		try
		{
			$manager = new Standard( $this->context );
			$content = '<p onclick="alert(1)">Safe</p>';

			$this->assertSame( $content, $manager->create( ['text.type' => 'custom', 'text.content' => $content] )->getContent() );
			$this->assertSame( '<p>Safe</p>', $manager->create( ['text.type' => 'long', 'text.content' => $content] )->getContent() );
		}
		finally
		{
			$config->set( 'mshop/text/manager/markdown/types', $types );
		}
	}


	public function testCreateSanitizesAllTextTypes()
	{
		$content = '<p onclick="alert(1)">Safe</p><script>alert(2)</script>';

		foreach( ['', 'name', 'label', 'title', 'url', 'meta-description', 'meta-custom', 'media.url', 'img-description'] as $type )
		{
			$item = $this->object->create( ['text.type' => $type, 'text.content' => $content] );
			$this->assertSame( '<p>Safe</p>', $item->getContent(), $type );
		}
	}


	public function testCreatePreservesConfiguredExcludedText()
	{
		$config = $this->context->config();
		$excludes = $config->get( 'mshop/text/manager/sanitize/excludes' );

		try
		{
			$config->set( 'mshop/text/manager/sanitize/excludes', ['custom'] );
			$manager = new Standard( $this->context );
			$content = '<iframe src="https://example.org/embed"></iframe>';
			$item = $manager->create( ['text.type' => 'custom', 'text.content' => $content] );
			$this->assertSame( $content, $item->getContent() );

			$config->set( 'mshop/text/manager/sanitize/excludes', [] );
			$item = $manager->create( ['text.type' => 'custom', 'text.content' => $content] );
			$this->assertSame( '', $item->getContent() );
		}
		finally
		{
			$config->set( 'mshop/text/manager/sanitize/excludes', $excludes );
		}
	}


	public function testSaveUnmodifiedNotWritten()
	{
		$item = $this->object->save( $this->object->create()->setType( 'name' )->setDomain( 'product' )
			->setLabel( 'Sanitizer test' )->setContent( '<p>Safe</p>' ) );

		try
		{
			// setId() resets the modified flag, so the item isn't sanitized and written
			$content = '<p>Changed</p><iframe src="https://example.com"></iframe>';
			$this->object->save( $item->setContent( $content )->setId( $item->getId() ) );

			$this->assertFalse( $item->isModified() );
			$this->assertSame( $content, $item->getContent() );
			$this->assertSame( '<p>Safe</p>', $this->object->get( $item->getId() )->getContent() );
		}
		finally
		{
			$this->object->delete( $item->getId() );
		}
	}


	public function testSaveSanitizesRichText()
	{
		$item = $this->object->create()
			->setType( 'name' )
			->setDomain( 'product' )
			->setLabel( 'Sanitizer test' )
			->setContent( '<p onmouseover="alert(1)">Safe</p><iframe src="https://example.com"></iframe>' );

		try
		{
			$this->object->save( $item );
			$this->assertSame( '<p>Safe</p>', $item->getContent() );
			$this->assertSame( '<p>Safe</p>', $this->object->get( $item->getId() )->getContent() );
		}
		finally
		{
			if( $item->getId() ) {
				$this->object->delete( $item->getId() );
			}
		}
	}


	public function testGetSearchAttributes()
	{
		foreach( $this->object->getSearchAttributes() as $attribute ) {
			$this->assertInstanceOf( \Aimeos\Base\Criteria\Attribute\Iface::class, $attribute );
		}
	}


	public function testSearch()
	{
		$search = $this->object->filter();
		$search->setConditions( $search->compare( '==', 'text.label', 'service_text3.1' ) );

		$item = $this->object->search( $search, ['customer'] )->first( new \RuntimeException( 'No item found' ) );
		$listItem = $item->getListItems( 'customer', 'test' )->first( new \RuntimeException( 'No list item found' ) );

		$total = 0;
		$search = $this->object->filter();

		$expr = [];
		$expr[] = $search->compare( '!=', 'text.id', null );
		$expr[] = $search->compare( '!=', 'text.siteid', null );
		$expr[] = $search->compare( '==', 'text.languageid', 'de' );
		$expr[] = $search->compare( '==', 'text.type', 'serviceinformation' );
		$expr[] = $search->compare( '==', 'text.label', 'service_text3.1' );
		$expr[] = $search->compare( '==', 'text.domain', 'service' );
		$expr[] = $search->compare( '=~', 'text.content', 'Unittest' );
		$expr[] = $search->compare( '==', 'text.status', 0 );
		$expr[] = $search->compare( '>=', 'text.mtime', '1970-01-01 00:00:00' );
		$expr[] = $search->compare( '>=', 'text.ctime', '1970-01-01 00:00:00' );
		$expr[] = $search->compare( '==', 'text.editor', $this->context->editor() );

		$param = ['customer', 'test', $listItem->getRefId()];
		$expr[] = $search->compare( '!=', $search->make( 'text:has', $param ), null );

		$param = ['customer', 'test'];
		$expr[] = $search->compare( '!=', $search->make( 'text:has', $param ), null );

		$param = ['customer'];
		$expr[] = $search->compare( '!=', $search->make( 'text:has', $param ), null );

		$search->setConditions( $search->and( $expr ) );
		$result = $this->object->search( $search, [], $total )->toArray();
		$this->assertEquals( 1, count( $result ) );
		$this->assertEquals( 1, $total );
	}


	public function testSearchAll()
	{
		$search = $this->object->filter();
		$search->setConditions( $search->compare( '==', 'text.editor', $this->context->editor() ) );
		$this->assertEquals( 93, count( $this->object->search( $search )->toArray() ) );
	}


	public function testSearchBase()
	{
		$total = 0;
		$search = $this->object->filter( true );
		$conditions = array(
			$search->compare( '==', 'text.editor', $this->context->editor() ),
			$search->getConditions()
		);
		$search->setConditions( $search->and( $conditions ) );
		$search->slice( 0, 5 );
		$results = $this->object->search( $search, [], $total )->toArray();
		$this->assertEquals( 5, count( $results ) );
		$this->assertEquals( 90, $total );

		foreach( $results as $itemId => $item ) {
			$this->assertEquals( $itemId, $item->getId() );
		}
	}


	public function testGet()
	{
		$search = $this->object->filter()->slice( 0, 1 );
		$conditions = array(
			$search->compare( '~=', 'text.content', 'Monetary' ),
			$search->compare( '==', 'text.editor', $this->context->editor() ),
		);
		$search->setConditions( $search->and( $conditions ) );

		$expected = $this->object->search( $search, ['text/type'] )->first( new \RuntimeException( sprintf( 'No text item including "%1$s" found', 'Monetary' ) ) );

		$actual = $this->object->get( $expected->getId(), ['text/type'] );
		$this->assertEquals( $expected, $actual );
	}


	public function testSaveUpdateDelete()
	{
		$search = $this->object->filter();
		$conditions = array(
			$search->compare( '==', 'text.content', 'Cafe Noire Expresso' ),
			$search->compare( '==', 'text.editor', $this->context->editor() ),
		);
		$search->setConditions( $search->and( $conditions ) );

		$a = $this->object->search( $search )->toArray();

		if( ( $item = reset( $a ) ) === false ) {
			throw new \RuntimeException( 'Text item not found.' );
		}

		$item->setId( null );
		$item->setLabel( 'Cafe Noire Unittest' );
		$resultSaved = $this->object->save( $item );
		$itemSaved = $this->object->get( $item->getId() );

		$itemExp = clone $itemSaved;
		$itemExp->setLabel( 'Cafe Noire Expresso x' );
		$resultUpd = $this->object->save( $itemExp );
		$itemUpd = $this->object->get( $itemExp->getId() );

		$this->object->delete( $itemSaved->getId() );


		$this->assertTrue( $item->getId() !== null );
		$this->assertTrue( $itemSaved->getType() !== null );
		$this->assertEquals( $item->getId(), $itemSaved->getId() );
		$this->assertEquals( $item->getSiteId(), $itemSaved->getSiteId() );
		$this->assertEquals( $item->getLanguageId(), $itemSaved->getLanguageId() );
		$this->assertEquals( $item->getType(), $itemSaved->getType() );
		$this->assertEquals( $item->getDomain(), $itemSaved->getDomain() );
		$this->assertEquals( $item->getLabel(), $itemSaved->getLabel() );
		$this->assertEquals( $item->getContent(), $itemSaved->getContent() );
		$this->assertEquals( $item->getStatus(), $itemSaved->getStatus() );

		$this->assertEquals( $this->context->editor(), $itemSaved->editor() );
		$this->assertMatchesRegularExpression( '/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $itemSaved->getTimeCreated() );
		$this->assertMatchesRegularExpression( '/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $itemSaved->getTimeModified() );

		$this->assertTrue( $itemUpd->getType() !== null );
		$this->assertEquals( $itemExp->getId(), $itemUpd->getId() );
		$this->assertEquals( $itemExp->getSiteId(), $itemUpd->getSiteId() );
		$this->assertEquals( $itemExp->getLanguageId(), $itemUpd->getLanguageId() );
		$this->assertEquals( $itemExp->getType(), $itemUpd->getType() );
		$this->assertEquals( $itemExp->getDomain(), $itemUpd->getDomain() );
		$this->assertEquals( $itemExp->getLabel(), $itemUpd->getLabel() );
		$this->assertEquals( $itemExp->getContent(), $itemUpd->getContent() );
		$this->assertEquals( $itemExp->getStatus(), $itemUpd->getStatus() );

		$this->assertEquals( $this->context->editor(), $itemUpd->editor() );
		$this->assertEquals( $itemExp->getTimeCreated(), $itemUpd->getTimeCreated() );
		$this->assertMatchesRegularExpression( '/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $itemUpd->getTimeModified() );

		$this->assertInstanceOf( \Aimeos\MShop\Common\Item\Iface::class, $resultSaved );
		$this->assertInstanceOf( \Aimeos\MShop\Common\Item\Iface::class, $resultUpd );

		$this->expectException( \Aimeos\MShop\Exception::class );
		$this->object->get( $itemSaved->getId() );
	}


	public function testGetSubManager()
	{
		$this->assertInstanceOf( \Aimeos\MShop\Common\Manager\Iface::class, $this->object->getSubManager( 'type' ) );
		$this->assertInstanceOf( \Aimeos\MShop\Common\Manager\Iface::class, $this->object->getSubManager( 'type', 'Standard' ) );

		$this->assertInstanceOf( \Aimeos\MShop\Common\Manager\Iface::class, $this->object->getSubManager( 'lists' ) );
		$this->assertInstanceOf( \Aimeos\MShop\Common\Manager\Iface::class, $this->object->getSubManager( 'lists', 'Standard' ) );

		$this->expectException( \LogicException::class );
		$this->object->getSubManager( 'unknown' );
	}


	public function testGetSubManagerInvalidName()
	{
		$this->expectException( \LogicException::class );
		$this->object->getSubManager( 'lists', 'unknown' );
	}
}
