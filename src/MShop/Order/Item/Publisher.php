<?php

/**
 * @license LGPLv3, https://opensource.org/licenses/LGPL-3.0
 * @copyright Aimeos (aimeos.org), 2019-2026
 * @package MShop
 * @subpackage Order
 */


namespace Aimeos\MShop\Order\Item;


/**
 * Default implementation of a publisher in the observer pattern
 *
 * @package MShop
 * @subpackage Observer
 */
trait Publisher
{
	protected array $listeners = [];


	/**
	 * Adds a listener object to the publisher.
	 *
	 * @param \Aimeos\MShop\Plugin\Provider\Iface $l Object implementing listener interface
	 * @param string $action Name of the action to listen for
	 * @return \Aimeos\MShop\Order\Item\Iface Publisher object for method chaining
	 */
	public function attach( \Aimeos\MShop\Plugin\Provider\Iface $l, string $action ) : Iface
	{
		$this->listeners[$action][] = $l;
		return $this;
	}


	/**
	 * Removes all attached listeners from the publisher
	 *
	 * @return \Aimeos\MShop\Order\Item\Iface Publisher object for method chaining
	 */
	public function off() : Iface
	{
		$this->listeners = [];
		return $this;
	}


	/**
	 * Sends updates to all listeners of the given action.
	 *
	 * All listeners are notified even if some of them report errors, so the
	 * order is updated completely and the errors are thrown afterwards.
	 *
	 * @param string $action Name of the action
	 * @param mixed $value Value or object given to the listeners
	 * @return mixed Modified value parameter
	 * @throws \Aimeos\MShop\Plugin\Provider\Exception If one or more listeners reported errors
	 */
	protected function notify( string $action, $value = null )
	{
		$errors = [];

		foreach( $this->listeners[$action] ?? [] as $listener )
		{
			try {
				$value = $listener->update( $this, $action, $value );
			} catch( \Aimeos\MShop\Plugin\Provider\Exception $e ) {
				$errors[] = $e;
			}
		}

		if( count( $errors ) === 1 ) {
			throw reset( $errors );
		}

		if( !empty( $errors ) )
		{
			$msgs = map( $errors )->getMessage()->unique()->join( "\n" );
			$codes = array_replace_recursive( ...map( $errors )->getErrorCodes()->all() );

			throw new \Aimeos\MShop\Plugin\Provider\Exception( $msgs, 409, null, $codes );
		}

		return $value;
	}
}
