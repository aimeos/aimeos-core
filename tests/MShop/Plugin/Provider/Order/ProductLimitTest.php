<?php

/**
 * @license LGPLv3, https://opensource.org/licenses/LGPL-3.0
 * @copyright Metaways Infosystems GmbH, 2011
 * @copyright Aimeos (aimeos.org), 2015-2026
 */


namespace Aimeos\MShop\Plugin\Provider\Order;


class ProductLimitTest extends \PHPUnit\Framework\TestCase
{
	private $context;
	private $object;
	private $order;
	private $plugin;
	private $products;


	protected function setUp() : void
	{
		$this->context = \TestHelper::context();
		$this->plugin = \Aimeos\MShop::create( $this->context, 'plugin' )->create()->setConfig( ['single-number-max' => 10] );
		$this->order = \Aimeos\MShop::create( $this->context, 'order' )->create()->off(); // remove event listeners

		$this->products = [];
		$orderBaseProductManager = \Aimeos\MShop::create( $this->context, 'order/product' );

		$manager = \Aimeos\MShop::create( \TestHelper::context(), 'product' );
		$search = $manager->filter();
		$search->setConditions( $search->compare( '==', 'product.code', array( 'CNE', 'CNC' ) ) );

		foreach( $manager->search( $search )->toArray() as $product ) {
			$this->products[$product->getCode()] = $orderBaseProductManager->create()->copyFrom( $product );
		}

		$this->object = new \Aimeos\MShop\Plugin\Provider\Order\ProductLimit( $this->context, $this->plugin );
	}


	protected function tearDown() : void
	{
		unset( $this->object, $this->order, $this->plugin, $this->products, $this->context );
	}


	public function testCheckConfigBE()
	{
		$attributes = array(
			'single-number-max' => '10',
			'total-number-max' => '100',
			'single-value-max' => ['EUR' => '100.00'],
			'total-value-max' => ['EUR' => '1000.00'],
		);

		$result = $this->object->checkConfigBE( $attributes );

		$this->assertEquals( 4, count( $result ) );
		$this->assertEquals( null, $result['single-number-max'] );
		$this->assertEquals( null, $result['total-number-max'] );
		$this->assertEquals( null, $result['single-value-max'] );
		$this->assertEquals( null, $result['total-value-max'] );
	}


	public function testGetConfigBE()
	{
		$list = $this->object->getConfigBE();

		$this->assertEquals( 4, count( $list ) );
		$this->assertArrayHasKey( 'single-number-max', $list );
		$this->assertArrayHasKey( 'total-number-max', $list );
		$this->assertArrayHasKey( 'single-value-max', $list );
		$this->assertArrayHasKey( 'total-value-max', $list );

		foreach( $list as $entry ) {
			$this->assertInstanceOf( \Aimeos\Base\Criteria\Attribute\Iface::class, $entry );
		}
	}


	public function testRegister()
	{
		$this->assertInstanceOf( \Aimeos\MShop\Plugin\Provider\Iface::class, $this->object->register( $this->order ) );
	}


	public function testUpdateSingleNumberMax()
	{
		$this->plugin->setConfig( ['single-number-max' => 10] );
		$product = $this->products['CNC']->setQuantity( 10 );

		$this->assertEquals( $product, $this->object->update( $this->order, 'addProduct.after', $product ) );


		$product = $this->products['CNE']->setQuantity( 11 );

		$this->expectException( \Aimeos\MShop\Plugin\Exception::class );
		$this->object->update( $this->order, 'addProduct.after', $product );
	}


	public function testUpdateSingleValueMax()
	{
		$priceManager = \Aimeos\MShop::create( $this->context, 'price' );
		$this->plugin->setConfig( ['single-value-max' => ['EUR' => '10.00']] );

		$product = $this->products['CNC']->setQuantity( 1 )
			->setPrice( $priceManager->create()->setValue( '10.00' ) );

		$this->assertEquals( $product, $this->object->update( $this->order, 'addProduct.after', $product ) );


		$product = $this->products['CNE']->setQuantity( 3 )
			->setPrice( $priceManager->create()->setValue( '3.50' ) );

		$this->updateFails( 'addProduct.after', $product );
		$this->assertEquals( 2, $product->getQuantity() );
	}


	public function testUpdateTotalNumberMax()
	{
		$this->plugin->setConfig( array( 'total-number-max' => 10 ) );
		$product = $this->products['CNC']->setQuantity( 10 );
		$this->order->addProduct( $product );

		$this->assertEquals( $product, $this->object->update( $this->order, 'addProduct.after', $product ) );


		$product = $this->products['CNE']->setQuantity( 1 );
		$this->order->addProduct( $product );

		$this->updateFails( 'addProduct.after', $product );
		$this->assertEquals( ['CNC'], $this->order->getProducts()->getProductCode()->values()->all() );
	}


	public function testUpdateTotalValueMax()
	{
		$priceManager = \Aimeos\MShop::create( $this->context, 'price' );
		$this->plugin->setConfig( ['total-value-max' => ['EUR' => '110.00']] );

		$product = $this->products['CNC']->setQuantity( 1 )
			->setPrice( $priceManager->create()->setValue( '100.00' ) );
		$this->order->addProduct( $product );

		$this->assertEquals( $product, $this->object->update( $this->order, 'addProduct.after', $product ) );


		$product = $this->products['CNE']->setQuantity( 2 )
			->setPrice( $priceManager->create()->setValue( '10.00' ) );
		$this->order->addProduct( $product );

		$this->updateFails( 'addProduct.after', $product );
		$this->assertEquals( 1, $product->getQuantity() );
	}


	public function testUpdateTotalNumberMaxAfter()
	{
		$this->plugin->setConfig( ['total-number-max' => 10] );
		$this->order->addProduct( $this->products['CNC']->setQuantity( 6 ) );

		$product = $this->order->getProducts()->first();

		$this->assertEquals( $product, $this->object->update( $this->order, 'addProduct.after', $product ) );
	}


	public function testUpdateTotalValueMaxAfter()
	{
		$priceManager = \Aimeos\MShop::create( $this->context, 'price' );
		$this->plugin->setConfig( ['total-value-max' => ['EUR' => '110.00']] );

		$this->order->addProduct( $this->products['CNC']->setQuantity( 1 )
			->setPrice( $priceManager->create()->setValue( '100.00' ) ) );

		$product = $this->order->getProducts()->first();

		$this->assertEquals( $product, $this->object->update( $this->order, 'addProduct.after', $product ) );
	}


	public function testUpdateCheck()
	{
		$this->plugin->setConfig( ['total-number-max' => 10] );
		$this->order->addProduct( $this->products['CNC']->setQuantity( 6 ) );
		$this->order->addProduct( $this->products['CNE']->setQuantity( 4 ) );

		$this->assertEquals( ['order/product'], $this->object->update( $this->order, 'check.after', ['order/product'] ) );
	}


	public function testUpdateCheckOther()
	{
		$this->plugin->setConfig( ['total-number-max' => 10] );
		$this->order->addProduct( $this->products['CNC']->setQuantity( 11 ) );

		$this->assertEquals( ['order/address'], $this->object->update( $this->order, 'check.after', ['order/address'] ) );
	}


	public function testUpdateCheckSingleNumberMax()
	{
		$this->plugin->setConfig( ['single-number-max' => 10] );
		$this->order->addProduct( $this->products['CNC']->setQuantity( 11 ) );

		$this->expectException( \Aimeos\MShop\Plugin\Exception::class );
		$this->object->update( $this->order, 'check.after', ['order/product'] );
	}


	public function testUpdateCheckTotalNumberMax()
	{
		$this->plugin->setConfig( ['total-number-max' => 10] );
		$this->order->addProduct( $this->products['CNC']->setQuantity( 6 ) );
		$this->order->addProduct( $this->products['CNE']->setQuantity( 5 ) );

		$this->expectException( \Aimeos\MShop\Plugin\Exception::class );
		$this->object->update( $this->order, 'check.after', ['order/product'] );
	}


	public function testUpdateCheckTotalValueMax()
	{
		$priceManager = \Aimeos\MShop::create( $this->context, 'price' );
		$this->plugin->setConfig( ['total-value-max' => ['EUR' => '110.00']] );

		$this->order->addProduct( $this->products['CNC']->setQuantity( 1 )
			->setPrice( $priceManager->create()->setValue( '100.00' ) ) );
		$this->order->addProduct( $this->products['CNE']->setQuantity( 2 )
			->setPrice( $priceManager->create()->setValue( '10.00' ) ) );

		$this->expectException( \Aimeos\MShop\Plugin\Exception::class );
		$this->object->update( $this->order, 'check.after', ['order/product'] );
	}


	public function testUpdateSetProducts()
	{
		$this->plugin->setConfig( ['total-number-max' => 10] );
		$this->order->setProducts( [$this->products['CNC']->setQuantity( 11 )] );

		$this->expectException( \Aimeos\MShop\Plugin\Exception::class );
		$this->object->update( $this->order, 'setProducts.after', [] );
	}


	protected function updateFails( string $action, $value )
	{
		try
		{
			$this->object->update( $this->order, $action, $value );
			$this->fail( 'Plugin provider exception expected' );
		}
		catch( \Aimeos\MShop\Plugin\Provider\Exception $e )
		{
			$this->assertEquals( 409, $e->getCode() );
		}
	}
}
