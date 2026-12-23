<?php

/**
 * @license LGPLv3, https://opensource.org/licenses/LGPL-3.0
 * @copyright Metaways Infosystems GmbH, 2011
 * @copyright Aimeos (aimeos.org), 2015-2026
 */


namespace Aimeos\MShop\Product\Manager;


class StandardTest extends \PHPUnit\Framework\TestCase
{
	private $context;
	private $object;


	protected function setUp() : void
	{
		$this->context = \TestHelper::context();

		$this->object = new \Aimeos\MShop\Product\Manager\Standard( $this->context );
		$this->object = new \Aimeos\MShop\Product\Manager\Decorator\Stock( $this->object, $this->context );
		$this->object = new \Aimeos\MShop\Common\Manager\Decorator\Lists( $this->object, $this->context );
		$this->object = new \Aimeos\MShop\Common\Manager\Decorator\Property( $this->object, $this->context );
		$this->object = new \Aimeos\MShop\Common\Manager\Decorator\Type( $this->object, $this->context );
		$this->object = new \Aimeos\MShop\Common\Manager\Decorator\Site( $this->object, $this->context );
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
		$item = ( new \Aimeos\MShop\Product\Item\Standard( 'product.' ) )->setId( -1 );

		$this->assertInstanceOf( \Aimeos\MShop\Common\Manager\Iface::class, $this->object->delete( [-1] ) );
		$this->assertInstanceOf( \Aimeos\MShop\Common\Manager\Iface::class, $this->object->delete( [$item] ) );
	}


	public function testCreate()
	{
		$this->assertInstanceOf( \Aimeos\MShop\Product\Item\Iface::class, $this->object->create() );
	}


	public function testCreateType()
	{
		$item = $this->object->create( ['product.type' => 'default'] );
		$this->assertEquals( 'default', $item->getType() );
	}


	public function testCreateListItem()
	{
		$this->assertInstanceOf( \Aimeos\MShop\Common\Item\Lists\Iface::class, $this->object->createListItem() );
	}


	public function testFilter()
	{
		$search = $this->object->filter( true );
		$this->assertInstanceOf( \Aimeos\Base\Criteria\SQL::class, $search );
	}


	public function testFilterEvents()
	{
		$this->context->config()->set( 'mshop/product/manager/strict-events', 0 );

		$search = $this->object->filter( true );
		$this->assertInstanceOf( \Aimeos\Base\Criteria\SQL::class, $search );

		$cond = $search->getConditions()->__toArray();

		$this->assertEquals( 'event', $cond['&&'][0]['&&'][0]['||'][2]['==']['product.type'] );
		$this->assertEquals( 'event', $cond['&&'][0]['&&'][1]['||'][2]['==']['product.type'] );
	}


	public function testFrom()
	{
		$items = $this->object->from( [[
			'product.id' => 1,
			'product.type' => 'test',
			'product.code' => 'test',
			'product.label' => 'test',
			'lists' => [
				'text' => [[
					'text.type' => 'name',
					'text.content' => 'test',
					'text.languageid' => 'de',
				], [
					'text.type' => 'short',
					'text.content' => 'short test',
					'text.languageid' => 'de',
				]],
				'media' => [[
					'media.url' => 'test.png',
					'media.languageid' => 'de',
				]],
			],
			'property' => [[
				'product.property.type' => 'package-weight',
				'product.property.value' => '10.00',
			], [
				'product.property.type' => 'package-width',
				'product.property.value' => '20.00',
			]],
		]] );

		$item = $items->first();
		$this->assertEquals( 1, count( $items ) );
		$this->assertInstanceOf( \Aimeos\MShop\Product\Item\Iface::class, $item );
		$this->assertEquals( 2, count( $item->getListItems( 'text' ) ) );
		$this->assertEquals( 2, count( $item->getRefItems( 'text' ) ) );
		$this->assertEquals( 1, count( $item->getRefItems( 'media' ) ) );
		$this->assertEquals( 2, count( $item->getPropertyItems() ) );
	}


	public function testGetSearchAttributes()
	{
		foreach( $this->object->getSearchAttributes() as $attribute ) {
			$this->assertInstanceOf( \Aimeos\Base\Criteria\Attribute\Iface::class, $attribute );
		}
	}


	public function testFind()
	{
		$item = $this->object->find( 'CNC' );

		$this->assertEquals( 'CNC', $item->getCode() );
	}


	public function testFindDeep()
	{
		$item = $this->object->find( 'U:BUNDLE', ['attribute', 'product'] );
		$products = $item->getRefItems( 'product' );
		$product = $products->first();

		$this->assertEquals( 2, count( $products ) );
		$this->assertEquals( 'CNC', $product->getCode() );
		$this->assertEquals( 1, count( $product->getRefItems( 'attribute' ) ) );
	}


	public function testFindDomainFilter()
	{
		$item = $this->object->find( 'U:BUNDLE', ['product' => ['default']] );
		$this->assertEquals( 2, count( $item->getListItems( 'product' ) ) );
	}


	public function testFindForeignDomains()
	{
		$item = $this->object->find( 'CNE', ['catalog', 'supplier', 'stock'] );

		$this->assertEquals( 3, count( $item->getRefItems( 'catalog' ) ) );
		$this->assertEquals( 1, count( $item->getRefItems( 'supplier' ) ) );
		$this->assertEquals( 1, count( $item->getStockItems() ) );
	}


	public function testGet()
	{
		$domains = ['text', 'product', 'product/type', 'price', 'media' => ['unittype10'], 'attribute', 'product/property' => ['package-weight'], 'product/property/type'];
		$product = $this->object->find( 'CNC', $domains );

		$this->assertEquals( $product, $this->object->get( $product->getId(), $domains ) );
		$this->assertEquals( 6, count( $product->getRefItems( 'text', null, null, false ) ) );
		$this->assertEquals( 1, count( $product->getRefItems( 'media', null, null, false ) ) );
		$this->assertEquals( 1, count( $product->getPropertyItems() ) );
		$this->assertInstanceOf( \Aimeos\MShop\Type\Item\Iface::class, $product->getTypeItem() );
		$this->assertInstanceOf( \Aimeos\MShop\Type\Item\Iface::class, $product->getPropertyItems()->first()?->getTypeItem() );
	}


	public function testIterate()
	{
		$cursor = $this->object->cursor( $this->object->filter()->slice( 0, 10 ) );

		$result1 = $this->object->iterate( $cursor );
		$result2 = $this->object->iterate( $cursor );
		$result3 = $this->object->iterate( $cursor );
		$result4 = $this->object->iterate( $cursor );

		$this->assertEquals( 10, count( $result1 ) );
		$this->assertEquals( 10, count( $result2 ) );
		$this->assertLessThan( 10, count( $result3 ) );
		$this->assertNull( $result4 );
	}


	public function testRate()
	{
		$item = $this->object->find( 'CNC' );
		$result = $this->object->rate( $item->getId(), '4.00', 5 );
		$item2 = $this->object->find( 'CNC' );

		$this->object->rate( $item->getId(), $item->getRating(), $item->getRatings() );

		$this->assertInstanceOf( \Aimeos\MShop\Common\Manager\Iface::class, $result );
		$this->assertEquals( '4.00', $item2->getRating() );
		$this->assertEquals( 5, $item2->getRatings() );
	}


	public function testStock()
	{
		$item = $this->object->find( 'CNC' );
		$result = $this->object->stock( $item->getId(), 0 );
		$item2 = $this->object->find( 'CNC' );

		$this->object->stock( $item->getId(), $item->inStock() );

		$this->assertInstanceOf( \Aimeos\MShop\Common\Manager\Iface::class, $result );
		$this->assertEquals( 0, $item2->inStock() );
	}


	public function testSave()
	{
		$search = $this->object->filter();
		$conditions = array(
			$search->compare( '==', 'product.code', 'CNC' ),
		);
		$search->setConditions( $search->and( $conditions ) );
		$items = $this->object->search( $search )->toArray();

		$this->assertTrue( is_map( $this->object->save( $items ) ) );
	}


	public function testSaveUpdateDelete()
	{
		$item = $this->object->find( 'CNC' );
		$listItem = $this->object->createListItem();
		$refItem = \Aimeos\MShop::create( $this->context, 'text' )->create()->setType( 'name' );

		$item->setId( null );
		$item->setCode( 'CNC-test' );
		$resultSaved = $this->object->save( $item );
		$itemSaved = $this->object->get( $item->getId() );

		$itemExp = clone $itemSaved;
		$itemExp->setCode( 'unit-test' )->addListItem( 'text', $listItem, $refItem );
		$resultUpd = $this->object->save( $itemExp );
		$itemUpd = $this->object->get( $itemExp->getId(), ['text'] );

		$listItem = $itemUpd->getListItem( 'text', 'default', $listItem->getRefId(), false );
		$this->object->delete( $itemUpd->deleteListItem( 'text', $listItem, $listItem->getRefItem() ) );

		$this->assertTrue( $item->getId() !== null );
		$this->assertTrue( $itemSaved->getType() !== null );
		$this->assertEquals( $item->getId(), $itemSaved->getId() );
		$this->assertEquals( $item->getUrl(), $itemSaved->getUrl() );
		$this->assertEquals( $item->getSiteid(), $itemSaved->getSiteId() );
		$this->assertEquals( $item->getType(), $itemSaved->getType() );
		$this->assertEquals( $item->getCode(), $itemSaved->getCode() );
		$this->assertEquals( $item->getDataset(), $itemSaved->getDataset() );
		$this->assertEquals( $item->getLabel(), $itemSaved->getLabel() );
		$this->assertEquals( $item->getStatus(), $itemSaved->getStatus() );
		$this->assertEquals( $item->getDateStart(), $itemSaved->getDateStart() );
		$this->assertEquals( $item->getDateEnd(), $itemSaved->getDateEnd() );
		$this->assertEquals( $item->getConfig(), $itemSaved->getConfig() );
		$this->assertEquals( $item->getTarget(), $itemSaved->getTarget() );
		$this->assertEquals( $item->getScale(), $itemSaved->getScale() );
		$this->assertEquals( $item->inStock(), $itemSaved->inStock() );
		$this->assertEquals( $item->boost(), $itemSaved->boost() );

		$this->assertEquals( $this->context->editor(), $itemSaved->editor() );
		$this->assertMatchesRegularExpression( '/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $itemSaved->getTimeCreated() );
		$this->assertMatchesRegularExpression( '/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $itemSaved->getTimeModified() );

		$this->assertTrue( $itemUpd->getType() !== null );
		$this->assertEquals( $itemExp->getId(), $itemUpd->getId() );
		$this->assertEquals( $itemExp->getUrl(), $itemUpd->getUrl() );
		$this->assertEquals( $itemExp->getSiteid(), $itemUpd->getSiteId() );
		$this->assertEquals( $itemExp->getType(), $itemUpd->getType() );
		$this->assertEquals( $itemExp->getCode(), $itemUpd->getCode() );
		$this->assertEquals( $itemExp->getDataset(), $itemUpd->getDataset() );
		$this->assertEquals( $itemExp->getLabel(), $itemUpd->getLabel() );
		$this->assertEquals( $itemExp->getStatus(), $itemUpd->getStatus() );
		$this->assertEquals( $itemExp->getDateStart(), $itemUpd->getDateStart() );
		$this->assertEquals( $itemExp->getDateEnd(), $itemUpd->getDateEnd() );
		$this->assertEquals( $itemExp->getConfig(), $itemUpd->getConfig() );
		$this->assertEquals( $itemExp->getTarget(), $itemUpd->getTarget() );
		$this->assertEquals( $itemExp->getScale(), $itemUpd->getScale() );
		$this->assertEquals( $itemExp->inStock(), $itemUpd->inStock() );
		$this->assertEquals( $itemExp->boost(), $itemUpd->boost() );

		$this->assertEquals( $this->context->editor(), $itemUpd->editor() );
		$this->assertEquals( $itemExp->getTimeCreated(), $itemUpd->getTimeCreated() );
		$this->assertMatchesRegularExpression( '/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $itemUpd->getTimeModified() );

		$this->assertInstanceOf( \Aimeos\MShop\Common\Item\Iface::class, $resultSaved );
		$this->assertInstanceOf( \Aimeos\MShop\Common\Item\Iface::class, $resultUpd );

		$this->expectException( \Aimeos\MShop\Exception::class );
		$this->object->get( $itemSaved->getId() );
	}


	public function testGetSavePropertyItems()
	{
		$item = $this->object->find( 'CNE', ['product/property'] );

		$item->setId( null )->setCode( 'xyz' );
		$this->object->save( $item );

		$item2 = $this->object->find( 'CNE', ['product/property'] );

		$this->object->delete( $item->getId() );

		$this->assertEquals( 4, count( $item->getPropertyItems() ) );
		$this->assertEquals( 4, count( $item2->getPropertyItems() ) );
	}


	public function testSaveRefItems()
	{
		$context = \TestHelper::context();

		$manager = \Aimeos\MShop::create( $context, 'product' );

		$item = $manager->create();
		$item->setType( 'default' );
		$item->setCode( 'unitreftest' );

		$listManager = $manager->getSubManager( 'lists' );

		$listItem = $listManager->create();
		$listItem->setType( 'default' );

		$textManager = \Aimeos\MShop::create( $context, 'text' );

		$textItem = $textManager->create();
		$textItem->setType( 'name' );


		$item->addListItem( 'text', $listItem, $textItem );

		$item = $manager->save( $item );
		$item2 = $manager->get( $item->getId(), ['text'] );

		$item->deleteListItem( 'text', $listItem, $textItem );

		$item = $manager->save( $item );
		$item3 = $manager->get( $item->getId(), ['text'] );

		$manager->delete( $item->getId() );


		$this->assertEquals( 0, count( $item->getRefItems( 'text', 'name', 'default', false ) ) );
		$this->assertEquals( 1, count( $item2->getRefItems( 'text', 'name', 'default', false ) ) );
		$this->assertEquals( 0, count( $item3->getRefItems( 'text', 'name', 'default', false ) ) );
	}


	public function testSaveSitecheck()
	{
		$manager = \Aimeos\MShop::create( \TestHelper::context(), 'product' );

		$search = $manager->filter()->slice( 0, 1 );
		$products = $manager->search( $search )->toArray();

		if( ( $item = reset( $products ) ) === false ) {
			throw new \RuntimeException( 'No product found' );
		}

		$item->setId( null );
		$item->setCode( 'unittest' );

		$manager->save( $item );
		$manager->get( $item->getId() );
		$manager->delete( $item->getId() );

		$this->expectException( \Aimeos\MShop\Exception::class );
		$manager->get( $item->getId() );
	}


	public function testSearch()
	{
		$total = 0;
		$suggestItem = $this->object->find( 'CNC' );
		$search = $this->object->filter();

		$expr = [];
		$expr[] = $search->compare( '!=', 'product.id', null );
		$expr[] = $search->compare( '!=', 'product.siteid', null );
		$expr[] = $search->compare( '==', 'product.type', 'default' );
		$expr[] = $search->compare( '==', 'product.code', 'CNE' );
		$expr[] = $search->compare( '==', 'product.dataset', 'Coffee' );
		$expr[] = $search->compare( '==', 'product.label', 'Cafe Noire Expresso' );
		$expr[] = $search->compare( '==', 'product.url', 'cafe_noire_expresso' );
		$expr[] = $search->compare( '==', 'product.datestart', null );
		$expr[] = $search->compare( '==', 'product.dateend', null );
		$expr[] = $search->compare( '==', 'product.status', 1 );
		$expr[] = $search->compare( '==', 'product.scale', 0.1 );
		$expr[] = $search->compare( '==', 'product.rating', '0.00' );
		$expr[] = $search->compare( '==', 'product.ratings', 0 );
		$expr[] = $search->compare( '>=', 'product.ctime', '1970-01-01 00:00:00' );
		$expr[] = $search->compare( '-', 'product.mtime', '1970-01-01 00:00 - 2100-01-01 00:00' );
		$expr[] = $search->compare( '>=', 'product.editor', '' );
		$expr[] = $search->compare( '>=', 'product.target', '' );
		$expr[] = $search->compare( '==', 'product.instock', 1 );
		$expr[] = $search->compare( '>=', 'product.boost', 3 );

		$param = ['product', ['suggestion', 'invalid'], [$suggestItem->getId()]];
		$expr[] = $search->compare( '!=', $search->make( 'product:has', $param ), null );

		$param = ['product', 'suggestion'];
		$expr[] = $search->compare( '!=', $search->make( 'product:has', $param ), null );

		$param = ['product'];
		$expr[] = $search->compare( '!=', $search->make( 'product:has', $param ), null );

		$param = ['package-weight', null, ['1']];
		$expr[] = $search->compare( '!=', $search->make( 'product:prop', $param ), null );

		$param = ['package-weight', null];
		$expr[] = $search->compare( '!=', $search->make( 'product:prop', $param ), null );

		$param = ['package-weight'];
		$expr[] = $search->compare( '!=', $search->make( 'product:prop', $param ), null );


		$search->setConditions( $search->and( $expr ) );
		$search->slice( 0, 1 );

		$domains = ['attribute', 'media', 'price', 'product', 'product/property', 'tag', 'text', 'stock', 'locale/site'];
		$results = $this->object->search( $search, $domains, $total );

		$this->assertEquals( 1, count( $results ) );
		$this->assertEquals( 1, $total );

		if( ( $item = $results->first() ) === null ) {
			throw new \RuntimeException( 'No item "Cafe Noire Expresso" found' );
		}

		$this->assertEquals( $results->firstKey(), $item->getId() );
		$this->assertEquals( 4, count( $item->getPropertyItems() ) );
		$this->assertEquals( 6, count( $item->getRefItems( 'attribute' ) ) );
		$this->assertEquals( 3, count( $item->getRefItems( 'media' ) ) );
		$this->assertEquals( 2, count( $item->getRefItems( 'price' ) ) );
		$this->assertEquals( 2, count( $item->getListItems( 'product' ) ) );
		$this->assertEquals( 1, count( $item->getRefItems( 'product' ) ) );
		$this->assertEquals( 3, count( $item->getRefItems( 'tag' ) ) );
		$this->assertEquals( 7, count( $item->getRefItems( 'text' ) ) );
		$this->assertEquals( 1, count( $item->getStockItems() ) );
		$this->assertInstanceOf( \Aimeos\MShop\Locale\Item\Site\Iface::class, $item->getSiteItem() );
	}


	public function testSearchAll()
	{
		$total = 0;
		$search = $this->object->filter()->slice( 0, 10 );
		$results = $this->object->search( $search, [], $total )->toArray();
		$this->assertEquals( 10, count( $results ) );
		$this->assertEquals( 28, $total );
	}


	public function testSearchBase()
	{
		$search = $this->object->filter( true );
		$expr = array(
			$search->compare( '==', 'product.code', array( 'CNC', 'CNE' ) ),
			$search->getConditions(),
		);
		$search->setConditions( $search->and( $expr ) );
		$result = $this->object->search( $search, array( 'media' ) );

		$this->assertEquals( 2, count( $result ) );
	}


	public function testSearchRef()
	{
		$object = new \Aimeos\MShop\Product\Manager\Standard( $this->context );
		$object = new \Aimeos\MShop\Product\Manager\Decorator\Stock( $object, $this->context );
		$object = new \Aimeos\MShop\Common\Manager\Decorator\Site( $object, $this->context );
		$object = new \Aimeos\MShop\Common\Manager\Decorator\Lists( $object, $this->context );
		$object->setObject( $object );

		$item = $object->find( 'CNC', ['locale/site', 'catalog', 'parent', 'supplier', 'stock'] );

		$this->assertInstanceOf( \Aimeos\MShop\Locale\Item\Site\Iface::class, $item->getSiteItem() );
		$this->assertEquals( 3, count( $item->getRefItems( 'catalog' ) ) );
		$this->assertEquals( 1, count( $item->getRefItems( 'supplier' ) ) );
		$this->assertEquals( 1, count( $item->getParentItems() ) );
		$this->assertEquals( 1, count( $item->getStockItems() ) );
	}


	public function testSearchDomains()
	{
		$object = new \Aimeos\MShop\Product\Manager\Standard( $this->context );
		$object = new \Aimeos\MShop\Product\Manager\Decorator\Stock( $object, $this->context );
		$object = new \Aimeos\MShop\Common\Manager\Decorator\Site( $object, $this->context );
		$object = new \Aimeos\MShop\Common\Manager\Decorator\Lists( $object, $this->context );
		$object->setObject( $object );

		$item = $object->find( 'CNC', ['locale/site', 'product/catalog', 'product/parent', 'product/supplier', 'supplier/stock'] );

		$this->assertInstanceOf( \Aimeos\MShop\Locale\Item\Site\Iface::class, $item->getSiteItem() );
		$this->assertEquals( 3, count( $item->getRefItems( 'catalog' ) ) );
		$this->assertEquals( 1, count( $item->getRefItems( 'supplier' ) ) );
		$this->assertEquals( 1, count( $item->getParentItems() ) );
		$this->assertEquals( 0, count( $item->getStockItems() ) );
	}


	public function testSearchRefKeyValue()
	{
		$object = new \Aimeos\MShop\Product\Manager\Standard( $this->context );
		$object = new \Aimeos\MShop\Product\Manager\Decorator\Stock( $object, $this->context );
		$object = new \Aimeos\MShop\Common\Manager\Decorator\Site( $object, $this->context );
		$object = new \Aimeos\MShop\Common\Manager\Decorator\Lists( $object, $this->context );
		$object->setObject( $object );

		$item = $object->find( 'CNC', ['stock' => 'catalog', 'locale/site' => 'supplier', 'parent' => 'text'] );

		$this->assertNull( $item->getSiteItem() );
		$this->assertEquals( 0, count( $item->getStockItems() ) );
		$this->assertEquals( 0, count( $item->getParentItems() ) );
		$this->assertEquals( 3, count( $item->getRefItems( 'catalog' ) ) );
		$this->assertEquals( 1, count( $item->getRefItems( 'supplier' ) ) );
		$this->assertGreaterThan( 0, count( $item->getRefItems( 'text' ) ) );
	}


	public function testSearchParents()
	{
		$object = new \Aimeos\MShop\Product\Manager\Standard( $this->context );

		$this->assertEquals( 1, count( $object->find( 'U:TESTSUB05', ['parent'] )->getParentItems() ) );
		$this->assertEquals( 1, count( $object->find( 'U:TESTSUB05', ['product/parent'] )->getParentItems() ) );
	}


	public function testSearchWildcards()
	{
		$search = $this->object->filter();
		$search->setConditions( $search->compare( '=~', 'product.code', 'CN_' ) );
		$result = $this->object->search( $search )->toArray();

		$this->assertEquals( 0, count( $result ) );


		$search = $this->object->filter();
		$search->setConditions( $search->compare( '=~', 'product.code', 'CN%' ) );
		$result = $this->object->search( $search )->toArray();

		$this->assertEquals( 0, count( $result ) );


		$search = $this->object->filter();
		$search->setConditions( $search->compare( '=~', 'product.code', 'CN[C]' ) );
		$result = $this->object->search( $search )->toArray();

		$this->assertEquals( 0, count( $result ) );
	}


	public function testSearchListDates()
	{
		$expr = [];
		$search = $this->object->filter();

		$param = ['catalog', 'default', '2010-01-01 00:00:00', '2010-01-01 12:00:00'];
		$expr[] = $search->compare( '!=', $search->make( 'product:starts', $param ), null );

		$param = ['catalog', 'default', '2010-01-01'];
		$expr[] = $search->compare( '!=', $search->make( 'product:starts', $param ), null );

		$param = ['catalog', 'default', '2099-01-01 00:00:00', '2099-01-01 12:00:00'];
		$expr[] = $search->compare( '!=', $search->make( 'product:ends', $param ), null );

		$param = ['catalog', 'default', '2099-01-01'];
		$expr[] = $search->compare( '!=', $search->make( 'product:ends', $param ), null );

		$search->setConditions( $search->and( $expr ) );

		$this->assertEquals( 6, count( $this->object->search( $search ) ) );
	}


	public function testSearchLimit()
	{
		$start = 0;
		$numproducts = 0;

		$search = $this->object->filter()->slice( $start, 5 );

		do
		{
			$result = $this->object->search( $search )->toArray();

			foreach( $result as $item ) {
				$numproducts++;
			}

			$count = count( $result );
			$start += $count;
			$search->slice( $start, 5 );
		}
		while( $count > 0 );

		$this->assertEquals( 28, $numproducts );
	}


	public function testResetForeignFetched()
	{
		$item = $this->object->find( 'CNE', ['text'] );
		$listItem = $item->getListItems( 'text' )->first()->setPosition( 99 );
		$listId = $listItem->getId();

		$listManager = $this->getMockBuilder( \Aimeos\MShop\Product\Manager\Lists\Standard::class )
			->setConstructorArgs( [$this->context] )
			->onlyMethods( ['search'] )
			->getMock();

		$listManager->expects( $this->never() )->method( 'search' );

		$method = new \ReflectionMethod( \Aimeos\MShop\Product\Manager\Standard::class, 'resetForeign' );
		$method->invoke( new \Aimeos\MShop\Product\Manager\Standard( $this->context ), $listManager, [$listItem], 'product.lists', $item->getId() );

		$this->assertEquals( $listId, $listItem->getId() );
	}


	public function testResetForeignChanged()
	{
		$item = $this->object->find( 'CNE', ['text'] );
		$other = $this->object->find( 'CNC', ['text'] );

		// setting the ID resets the modified flag, so the position is changed afterwards
		$listItem = $item->getListItems( 'text' )->first()->setId( $other->getListItems( 'text' )->firstKey() )->setPosition( 99 );

		$listManager = $this->getMockBuilder( \Aimeos\MShop\Product\Manager\Lists\Standard::class )
			->setConstructorArgs( [$this->context] )
			->onlyMethods( ['search'] )
			->getMock();

		$listManager->expects( $this->once() )->method( 'search' )->willReturn( map() );

		$method = new \ReflectionMethod( \Aimeos\MShop\Product\Manager\Standard::class, 'resetForeign' );
		$method->invoke( new \Aimeos\MShop\Product\Manager\Standard( $this->context ), $listManager, [$listItem], 'product.lists', $item->getId() );

		$this->assertNull( $listItem->getId() );
	}


	public function testGetSubManager()
	{
		$this->assertInstanceOf( \Aimeos\MShop\Common\Manager\Iface::class, $this->object->getSubManager( 'lists' ) );
		$this->assertInstanceOf( \Aimeos\MShop\Common\Manager\Iface::class, $this->object->getSubManager( 'lists', 'Standard' ) );

		$this->assertInstanceOf( \Aimeos\MShop\Common\Manager\Iface::class, $this->object->getSubManager( 'property' ) );
		$this->assertInstanceOf( \Aimeos\MShop\Common\Manager\Iface::class, $this->object->getSubManager( 'property', 'Standard' ) );

		$this->assertInstanceOf( \Aimeos\MShop\Common\Manager\Iface::class, $this->object->getSubManager( 'type' ) );
		$this->assertInstanceOf( \Aimeos\MShop\Common\Manager\Iface::class, $this->object->getSubManager( 'type', 'Standard' ) );

		$this->expectException( \LogicException::class );
		$this->object->getSubManager( 'unknown' );
	}


	public function testGetSubManagerInvalidName()
	{
		$this->expectException( \LogicException::class );
		$this->object->getSubManager( 'lists', 'unknown' );
	}


	public function testType()
	{
		$this->assertEquals( ['product'], array_values( $this->object->type() ) );
	}
}
