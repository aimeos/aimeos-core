<?php

/**
 * @license LGPLv3, https://opensource.org/licenses/LGPL-3.0
 * @copyright Metaways Infosystems GmbH, 2012
 * @copyright Aimeos (aimeos.org), 2015-2026
 * @package MShop
 * @subpackage Coupon
 */


namespace Aimeos\MShop\Coupon\Manager;


/**
 * Generic coupon manager interface for creating and handling coupons.
 *
 * @package MShop
 * @subpackage Coupon
 */
interface Iface
	extends \Aimeos\MShop\Common\Manager\Iface
{
	/**
	 * Returns the coupon model which belongs to the given code.
	 *
	 * @param \Aimeos\MShop\Coupon\Item\Iface $item Coupon item
	 * @param string $code Coupon code
	 * @return \Aimeos\MShop\Coupon\Provider\Iface Coupon provider model
	 * @throws \Aimeos\MShop\Coupon\Exception If coupon model couldn't be found
	 */
	public function getProvider( \Aimeos\MShop\Coupon\Item\Iface $item, string $code ) : \Aimeos\MShop\Coupon\Provider\Iface;

	/**
	 * Locks the coupon codes of the order and tests if they can still be redeemed
	 *
	 * @param \Aimeos\MShop\Order\Item\Iface $order Order which will be stored
	 * @return static Manager object for chaining method calls
	 * @throws \Aimeos\MShop\Plugin\Provider\Exception If a coupon code can't be redeemed any more
	 */
	public function reserve( \Aimeos\MShop\Order\Item\Iface $order ) : static;
}
