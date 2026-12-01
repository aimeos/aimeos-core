<?php

/**
 * @license LGPLv3, https://opensource.org/licenses/LGPL-3.0
 * @copyright Aimeos (aimeos.org), 2015-2026
 * @package MShop
 * @subpackage Coupon
 */


namespace Aimeos\MShop\Coupon\Manager\Code;


/**
 * Default coupon manager interface for creating and handling coupons.
 *
 * @package MShop
 * @subpackage Coupon
 */
class Standard
	extends \Aimeos\MShop\Common\Manager\Base
	implements \Aimeos\MShop\Coupon\Manager\Code\Iface, \Aimeos\MShop\Common\Manager\Factory\Iface
{
	private array $searchConfig = [
		'coupon.code.parentid' => [
			'label' => 'Coupon ID',
			'internalcode' => 'parentid',
			'type' => 'int',
			'public' => false,
		],
		'coupon.code.code' => [
			'label' => 'Code value',
			'internalcode' => 'code',
		],
		'coupon.code.count' => [
			'label' => 'Code quantity',
			'internalcode' => 'count',
		],
		'coupon.code.datestart' => [
			'label' => 'Code start date/time',
			'internalcode' => 'start',
			'type' => 'datetime',
		],
		'coupon.code.dateend' => [
			'label' => 'Code end date/time',
			'internalcode' => 'end',
			'type' => 'datetime',
		],
		'coupon.code.ref' => [
			'label' => 'Code reference',
			'internalcode' => 'ref',
		],
	];


	/**
	 * Creates a new empty item instance
	 *
	 * @param array $values Values the item should be initialized with
	 * @return \Aimeos\MShop\Coupon\Item\Code\Iface New coupon code item object
	 */
	public function create( array $values = [] ) : \Aimeos\MShop\Common\Item\Iface
	{
		$values['.date'] = $this->context()->datetime();
		$values['coupon.code.siteid'] = $values['coupon.code.siteid'] ?? $this->context()->locale()->getSiteId();

		return new \Aimeos\MShop\Coupon\Item\Code\Standard( 'coupon.code.', $values );
	}


	/**
	 * Tests if the coupon code count isn't exhausted by unfinished orders
	 *
	 * The coupon code counts are only decreased after the payment has been
	 * confirmed. Thus, recently stored but unfinished orders are subtracted from
	 * the count to prevent redeeming the same code in several orders before the
	 * first one is confirmed.
	 *
	 * @param string $code Unique code of a coupon
	 * @param string|null $orderId ID of the current order which is excluded
	 * @return bool TRUE if the code can still be redeemed, FALSE if not
	 */
	public function available( string $code, ?string $orderId = null ) : bool
	{
		$filter = $this->object()->filter()->add( 'coupon.code.code', '==', $code )->slice( 0, 1 );

		if( ( $count = $this->object()->search( $filter )->first()?->getCount() ) === null ) {
			return true;
		}

		$manager = \Aimeos\MShop::create( $this->context(), 'order' );
		$total = 0;

		$search = $manager->filter()->slice( 0, 1 );
		$expr = [
			$search->compare( '==', 'order.coupon.code', $code ),
			$search->compare( '==', 'order.statuspayment', \Aimeos\MShop\Order\Item\Base::PAY_UNFINISHED ),
			$search->compare( '>=', 'order.ctime', $manager->unfinished() ),
		];

		if( $orderId !== null ) {
			$expr[] = $search->compare( '!=', 'order.id', $orderId );
		}

		// @phpstan-ignore argument.type
		$manager->search( $search->add( $search->and( $expr ) ), [], $total );

		return $count > $total;
	}


	/**
	 * Decreases the counter of the coupon code.
	 *
	 * @param string $code Unique code of a coupon
	 * @param int $amount Amount the coupon count should be decreased
	 * @return \Aimeos\MShop\Coupon\Manager\Code\Iface Manager object for chaining method calls
	 */
	public function decrease( string $code, int $amount ) : \Aimeos\MShop\Coupon\Manager\Code\Iface
	{
		return $this->increase( $code, -$amount );
	}


	/**
	 * Creates a filter object.
	 *
	 * @param bool|null $default Add default criteria or NULL for relaxed default criteria
	 * @param bool $site TRUE for adding site criteria to limit items by the site of related items
	 * @return \Aimeos\Base\Criteria\Iface Returns the filter object
	 */
	public function filter( ?bool $default = false, bool $site = false ) : \Aimeos\Base\Criteria\Iface
	{
		$object = parent::filter();

		if( $default )
		{
			$date = $this->context()->datetime();
			$expr = [
				$object->or( [
					$object->compare( '==', 'coupon.code.count', null ),
					$object->compare( '>', 'coupon.code.count', 0 ),
				] ),
				$object->or( [
					$object->compare( '==', 'coupon.code.datestart', null ),
					$object->compare( '<=', 'coupon.code.datestart', $date ),
				] ),
				$object->or( [
					$object->compare( '==', 'coupon.code.dateend', null ),
					$object->compare( '>=', 'coupon.code.dateend', $date ),
				] ),
			];

			// @phpstan-ignore argument.type
			$object->add( $object->and( $expr ) );
		}

		return $object;
	}


	/**
	 * Returns the item specified by its code and domain/type if necessary
	 *
	 * @param string $code Code of the item
	 * @param string[] $ref List of domains to fetch list items and referenced items for
	 * @param string|null $domain Domain of the item if necessary to identify the item uniquely
	 * @param string|null $type Type code of the item if necessary to identify the item uniquely
	 * @param bool|null $default Add default criteria or NULL for relaxed default criteria
	 * @return \Aimeos\MShop\Common\Item\Iface Item object
	 */
	public function find( string $code, array $ref = [], ?string $domain = null, ?string $type = null,
		?bool $default = false ) : \Aimeos\MShop\Common\Item\Iface
	{
		return $this->findBase( ['coupon.code.code' => $code], $ref, $default );
	}


	/**
	 * Returns the additional column/search definitions
	 *
	 * @return array Associative list of column names as keys and items implementing \Aimeos\Base\Criteria\Attribute\Iface
	 */
	public function getSaveAttributes() : array
	{
		return $this->createAttributes( $this->searchConfig );
	}


	/**
	 * Returns the attributes that can be used for searching.
	 *
	 * @param bool $withsub Return also attributes of sub-managers if true
	 * @return \Aimeos\Base\Criteria\Attribute\Iface[] List of search attribute items
	 */
	public function getSearchAttributes( bool $withsub = true ) : array
	{
		return array_replace( parent::getSearchAttributes( $withsub ), $this->createAttributes( [
			'coupon.code.id' => [
				'label' => 'Code ID',
				'internaldeps' => ['LEFT JOIN "mshop_coupon_code" AS mcouco ON ( mcou."id" = mcouco."parentid" )'],
				'internalcode' => 'id',
				'type' => 'int',
				'public' => false,
			]
		] ) );
	}


	/**
	 * Increases the counter of the coupon code.
	 *
	 * @param string $code Unique code of a coupon
	 * @param int $amount Amount the coupon count should be increased
	 * @return \Aimeos\MShop\Coupon\Manager\Code\Iface Manager object for chaining method calls
	 */
	public function increase( string $code, int $amount ) : \Aimeos\MShop\Coupon\Manager\Code\Iface
	{
		$context = $this->context();
		$level = \Aimeos\MShop\Locale\Manager\Base::SITE_PATH;

		$search = $this->object()->filter();
		$search->setConditions( $search->compare( '==', 'coupon.code.siteid', $context->locale()->getSites( $level ) ) );

		$translations = ['coupon.code.siteid' => 'siteid'];
		$types = ['coupon.code.siteid' => \Aimeos\Base\Criteria\SQL::type( 'string' )];
		$conditions = $search->getConditionSource( $types, $translations );

		$conn = $context->db( $this->getResourceName() );

		/** mshop/coupon/manager/code/counter/mysql
		 * Increases or decreases the counter of the coupon code record matched by the given code
		 *
		 * @see mshop/coupon/manager/code/counter/ansi
		 */

		/** mshop/coupon/manager/code/counter/ansi
		 * Increases or decreases the counter of the coupon code record matched by the given code
		 *
		 * A counter is associated to each coupon code and it's decreased
		 * each time by one if a code used in an paid order was redeemed
		 * successfully. Shop owners can also use the coupon code counter to
		 * use the same code more often by setting it to an arbitrary value.
		 * In this case, the code can be redeemed until the counter reaches
		 * zero.
		 *
		 * The coupon codes must be from one of the sites that are configured
		 * via the context item. If the current site is part of a tree of
		 * sites, the statement can increase or decrease codes from the
		 * current site and all parent sites if the code is inherited by one
		 * of the parent sites.
		 *
		 * Each time the code is updated, the modify date/time is set to
		 * the current timestamp and the editor field is updated.
		 *
		 * @param string SQL statement for increasing/decreasing the coupon code count
		 * @since 2015.10
		 * @see mshop/coupon/manager/code/insert/ansi
		 * @see mshop/coupon/manager/code/update/ansi
		 * @see mshop/coupon/manager/code/newid/ansi
		 * @see mshop/coupon/manager/code/delete/ansi
		 * @see mshop/coupon/manager/code/search/ansi
		 * @see mshop/coupon/manager/code/count/ansi
		 */
		$path = 'mshop/coupon/manager/code/counter';
		$stmt = $conn->create( str_replace( ':cond', (string) $conditions, (string) $this->getSqlConfig( $path ) ) );

		$stmt->bind( 1, $amount, \Aimeos\Base\DB\Statement\Base::PARAM_INT );
		$stmt->bind( 2, $context->datetime() ); // mtime
		$stmt->bind( 3, $context->editor() );
		$stmt->bind( 4, $code );
		$stmt->bind( 5, $amount, \Aimeos\Base\DB\Statement\Base::PARAM_INT ); // prevent count underflow

		$result = $stmt->execute();

		if( $amount < 0 && $result->affectedRows() === 0 )
		{
			$msg = sprintf( 'Count of coupon code "%1$s" could not be decreased by %2$d', $code, -$amount );
			$context->logger()->warning( $msg, 'core/coupon' );
		}

		$result->finish();

		return $this;
	}


	/**
	 * Locks the coupon codes until the running transaction is committed or rolled back
	 *
	 * Concurrent transactions locking the same codes have to wait until the lock is
	 * released. This serializes e.g. checking the code redemptions and storing the
	 * order. Lock the codes before reading anything else in the transaction, so the
	 * following queries see the data committed by the transaction holding the lock.
	 *
	 * @param string[] $codes List of unique coupon codes
	 * @return static Manager object for chaining method calls
	 */
	public function lock( array $codes ) : static
	{
		if( empty( $codes ) ) {
			return $this;
		}

		$context = $this->context();
		$level = \Aimeos\MShop\Locale\Manager\Base::SITE_PATH;

		$search = $this->object()->filter();
		$search->setConditions( $search->and( [
			$search->compare( '==', 'coupon.code.siteid', $context->locale()->getSites( $level ) ),
			$search->compare( '==', 'coupon.code.code', array_values( $codes ) ),
		] ) );

		$translations = ['coupon.code.siteid' => '"siteid"', 'coupon.code.code' => '"code"'];
		$types = [
			'coupon.code.siteid' => \Aimeos\Base\Criteria\SQL::type( 'string' ),
			'coupon.code.code' => \Aimeos\Base\Criteria\SQL::type( 'string' ),
		];
		$conditions = $search->getConditionSource( $types, $translations );

		/** mshop/coupon/manager/code/lock/mysql
		 * Locks the coupon code records matched by the given codes
		 *
		 * @see mshop/coupon/manager/code/lock/ansi
		 */

		/** mshop/coupon/manager/code/lock/ansi
		 * Locks the coupon code records matched by the given codes
		 *
		 * The records are locked until the running transaction is committed or
		 * rolled back, so concurrent transactions locking the same records have
		 * to wait. The statement must not change any value of the records.
		 *
		 * The coupon codes must be from one of the sites that are configured
		 * via the context item. If the current site is part of a tree of
		 * sites, the codes inherited from the parent sites are locked too.
		 *
		 * @param string SQL statement for locking coupon code records
		 * @since 2026.10
		 * @see mshop/coupon/manager/code/counter/ansi
		 */
		$path = 'mshop/coupon/manager/code/lock';
		$sql = str_replace( ':cond', (string) $conditions, (string) $this->getSqlConfig( $path ) );

		$context->db( $this->getResourceName() )->create( $sql )->execute()->finish();

		return $this;
	}


	/**
	 * Returns the prefix for the item properties and search keys.
	 *
	 * @return string Prefix for the item properties and search keys
	 */
	protected function prefix() : string
	{
		return 'coupon.code.';
	}


	/** mshop/coupon/manager/code/name
	 * Class name of the used coupon code manager implementation
	 *
	 * Each default coupon code manager can be replaced by an alternative imlementation.
	 * To use this implementation, you have to set the last part of the class
	 * name as configuration value so the manager factory knows which class it
	 * has to instantiate.
	 *
	 * For example, if the name of the default class is
	 *
	 *  \Aimeos\MShop\Coupon\Manager\Address\Standard
	 *
	 * and you want to replace it with your own version named
	 *
	 *  \Aimeos\MShop\Coupon\Manager\Address\Mycode
	 *
	 * then you have to set the this configuration option:
	 *
	 *  mshop/coupon/manager/code/name = Mycode
	 *
	 * The value is the last part of your own class name and it's case sensitive,
	 * so take care that the configuration value is exactly named like the last
	 * part of the class name.
	 *
	 * The allowed characters of the class name are A-Z, a-z and 0-9. No other
	 * characters are possible! You should always start the last part of the class
	 * name with an upper case character and continue only with lower case characters
	 * or numbers. Avoid chamel case names like "MyAddress"!
	 *
	 * @param string Last part of the class name
	 * @since 2015.10
	 */

	/** mshop/coupon/manager/code/decorators/excludes
	 * Excludes decorators added by the "common" option from the coupon code manager
	 *
	 * Decorators extend the functionality of a class by adding new aspects
	 * (e.g. log what is currently done), executing the methods of the underlying
	 * class only in certain conditions (e.g. only for logged in users) or
	 * modify what is returned to the caller.
	 *
	 * This option allows you to remove a decorator added via
	 * "mshop/common/manager/decorators/default" before they are wrapped
	 * around the coupon code manager.
	 *
	 *  mshop/coupon/manager/code/decorators/excludes = array( 'decorator1' )
	 *
	 * This would remove the decorator named "decorator1" from the list of
	 * common decorators ("\Aimeos\MShop\Common\Manager\Decorator\*") added via
	 * "mshop/common/manager/decorators/default" for the coupon code manager.
	 *
	 * @param array Address of decorator names
	 * @since 2015.10
	 * @see mshop/common/manager/decorators/default
	 * @see mshop/coupon/manager/code/decorators/global
	 * @see mshop/coupon/manager/code/decorators/local
	 */

	/** mshop/coupon/manager/code/decorators/global
	 * Adds a list of globally available decorators only to the coupon code manager
	 *
	 * Decorators extend the functionality of a class by adding new aspects
	 * (e.g. log what is currently done), executing the methods of the underlying
	 * class only in certain conditions (e.g. only for logged in users) or
	 * modify what is returned to the caller.
	 *
	 * This option allows you to wrap global decorators
	 * ("\Aimeos\MShop\Common\Manager\Decorator\*") around the coupon code manager.
	 *
	 *  mshop/coupon/manager/code/decorators/global = array( 'decorator1' )
	 *
	 * This would add the decorator named "decorator1" defined by
	 * "\Aimeos\MShop\Common\Manager\Decorator\Decorator1" only to the coupon
	 * code manager.
	 *
	 * @param array Address of decorator names
	 * @since 2015.10
	 * @see mshop/common/manager/decorators/default
	 * @see mshop/coupon/manager/code/decorators/excludes
	 * @see mshop/coupon/manager/code/decorators/local
	 */

	/** mshop/coupon/manager/code/decorators/local
	 * Adds a list of local decorators only to the coupon code manager
	 *
	 * Decorators extend the functionality of a class by adding new aspects
	 * (e.g. log what is currently done), executing the methods of the underlying
	 * class only in certain conditions (e.g. only for logged in users) or
	 * modify what is returned to the caller.
	 *
	 * This option allows you to wrap local decorators
	 * ("\Aimeos\MShop\Coupon\Manager\Code\Decorator\*") around the coupon code
	 * manager.
	 *
	 *  mshop/coupon/manager/code/decorators/local = array( 'decorator2' )
	 *
	 * This would add the decorator named "decorator2" defined by
	 * "\Aimeos\MShop\Coupon\Manager\Code\Decorator\Decorator2" only to the
	 * coupon code manager.
	 *
	 * @param array Address of decorator names
	 * @since 2015.10
	 * @see mshop/common/manager/decorators/default
	 * @see mshop/coupon/manager/code/decorators/excludes
	 * @see mshop/coupon/manager/code/decorators/global
	 */

	/** mshop/coupon/manager/code/submanagers
	 * List of manager names that can be instantiated by the coupon code manager
	 *
	 * Managers provide a generic interface to the underlying storage.
	 * Each manager has or can have sub-managers caring about particular
	 * aspects. Each of these sub-managers can be instantiated by its
	 * parent manager using the getSubManager() method.
	 *
	 * The search keys from sub-managers can be normally used in the
	 * manager as well. It allows you to search for items of the manager
	 * using the search keys of the sub-managers to further limit the
	 * retrieved list of items.
	 *
	 * @param array List of sub-manager names
	 * @since 2015.10
	 */

	/** mshop/coupon/manager/code/insert/mysql
	 * Inserts a new coupon code record into the database table
	 *
	 * @see mshop/coupon/manager/code/insert/ansi
	 */

	/** mshop/coupon/manager/code/insert/ansi
	 * Inserts a new coupon code record into the database table
	 *
	 * Items with no ID yet (i.e. the ID is NULL) will be created in
	 * the database and the newly created ID retrieved afterwards
	 * using the "newid" SQL statement.
	 *
	 * The SQL statement must be a string suitable for being used as
	 * prepared statement. It must include question marks for binding
	 * the values from the coupon item to the statement before they are
	 * sent to the database server. The number of question marks must
	 * be the same as the number of columns listed in the INSERT
	 * statement. The order of the columns must correspond to the
	 * order in the save() method, so the correct values are
	 * bound to the columns.
	 *
	 * The SQL statement should conform to the ANSI standard to be
	 * compatible with most relational database systems. This also
	 * includes using double quotes for table and column names.
	 *
	 * @param string SQL statement for inserting records
	 * @since 2015.10
	 * @see mshop/coupon/manager/code/update/ansi
	 * @see mshop/coupon/manager/code/newid/ansi
	 * @see mshop/coupon/manager/code/delete/ansi
	 * @see mshop/coupon/manager/code/search/ansi
	 * @see mshop/coupon/manager/code/count/ansi
	 * @see mshop/coupon/manager/code/counter/ansi
	 */

	/** mshop/coupon/manager/code/update/mysql
	 * Updates an existing coupon code record in the database
	 *
	 * @see mshop/coupon/manager/code/update/ansi
	 */

	/** mshop/coupon/manager/code/update/ansi
	 * Updates an existing coupon code record in the database
	 *
	 * Items which already have an ID (i.e. the ID is not NULL) will
	 * be updated in the database.
	 *
	 * The SQL statement must be a string suitable for being used as
	 * prepared statement. It must include question marks for binding
	 * the values from the coupon item to the statement before they are
	 * sent to the database server. The order of the columns must
	 * correspond to the order in the save() method, so the
	 * correct values are bound to the columns.
	 *
	 * The SQL statement should conform to the ANSI standard to be
	 * compatible with most relational database systems. This also
	 * includes using double quotes for table and column names.
	 *
	 * @param string SQL statement for updating records
	 * @since 2015.10
	 * @see mshop/coupon/manager/code/insert/ansi
	 * @see mshop/coupon/manager/code/newid/ansi
	 * @see mshop/coupon/manager/code/delete/ansi
	 * @see mshop/coupon/manager/code/search/ansi
	 * @see mshop/coupon/manager/code/count/ansi
	 * @see mshop/coupon/manager/code/counter/ansi
	 */

	/** mshop/coupon/manager/code/newid/mysql
	 * Retrieves the ID generated by the database when inserting a new record
	 *
	 * @see mshop/coupon/manager/code/newid/ansi
	 */

	/** mshop/coupon/manager/code/newid/ansi
	 * Retrieves the ID generated by the database when inserting a new record
	 *
	 * As soon as a new record is inserted into the database table,
	 * the database server generates a new and unique identifier for
	 * that record. This ID can be used for retrieving, updating and
	 * deleting that specific record from the table again.
	 *
	 * For MySQL:
	 *  SELECT LAST_INSERT_ID()
	 * For PostgreSQL:
	 *  SELECT currval('seq_mcouco_id')
	 * For SQL Server:
	 *  SELECT SCOPE_IDENTITY()
	 * For Oracle:
	 *  SELECT "seq_mcouco_id".CURRVAL FROM DUAL
	 *
	 * There's no way to retrive the new ID by a SQL statements that
	 * fits for most database servers as they implement their own
	 * specific way.
	 *
	 * @param string SQL statement for retrieving the last inserted record ID
	 * @since 2015.10
	 * @see mshop/coupon/manager/code/insert/ansi
	 * @see mshop/coupon/manager/code/update/ansi
	 * @see mshop/coupon/manager/code/delete/ansi
	 * @see mshop/coupon/manager/code/search/ansi
	 * @see mshop/coupon/manager/code/count/ansi
	 * @see mshop/coupon/manager/code/counter/ansi
	 */

	/** mshop/coupon/manager/code/delete/mysql
	 * Deletes the items matched by the given IDs from the database
	 *
	 * @see mshop/coupon/manager/code/delete/ansi
	 */

	/** mshop/coupon/manager/code/delete/ansi
	 * Deletes the items matched by the given IDs from the database
	 *
	 * Removes the records specified by the given IDs from the coupon database.
	 * The records must be from the site that is configured via the
	 * context item.
	 *
	 * The ":cond" placeholder is replaced by the name of the ID column and
	 * the given ID or list of IDs while the site ID is bound to the question
	 * mark.
	 *
	 * The SQL statement should conform to the ANSI standard to be
	 * compatible with most relational database systems. This also
	 * includes using double quotes for table and column names.
	 *
	 * @param string SQL statement for deleting items
	 * @since 2015.10
	 * @see mshop/coupon/manager/code/insert/ansi
	 * @see mshop/coupon/manager/code/update/ansi
	 * @see mshop/coupon/manager/code/newid/ansi
	 * @see mshop/coupon/manager/code/search/ansi
	 * @see mshop/coupon/manager/code/count/ansi
	 * @see mshop/coupon/manager/code/counter/ansi
	 */

	/** mshop/coupon/manager/code/search/mysql
	 * Retrieves the records matched by the given criteria in the database
	 *
	 * @see mshop/coupon/manager/code/search/ansi
	 */

	/** mshop/coupon/manager/code/search/ansi
	 * Retrieves the records matched by the given criteria in the database
	 *
	 * Fetches the records matched by the given criteria from the coupon
	 * database. The records must be from one of the sites that are
	 * configured via the context item. If the current site is part of
	 * a tree of sites, the SELECT statement can retrieve all records
	 * from the current site and the complete sub-tree of sites.
	 *
	 * As the records can normally be limited by criteria from sub-managers,
	 * their tables must be joined in the SQL context. This is done by
	 * using the "internaldeps" property from the definition of the ID
	 * column of the sub-managers. These internal dependencies specify
	 * the JOIN between the tables and the used columns for joining. The
	 * ":joins" placeholder is then replaced by the JOIN strings from
	 * the sub-managers.
	 *
	 * To limit the records matched, conditions can be added to the given
	 * criteria object. It can contain comparisons like column names that
	 * must match specific values which can be combined by AND, OR or NOT
	 * operators. The resulting string of SQL conditions replaces the
	 * ":cond" placeholder before the statement is sent to the database
	 * server.
	 *
	 * If the records that are retrieved should be ordered by one or more
	 * columns, the generated string of column / sort direction pairs
	 * replaces the ":order" placeholder. Columns of
	 * sub-managers can also be used for ordering the result set but then
	 * no index can be used.
	 *
	 * The number of returned records can be limited and can start at any
	 * number between the begining and the end of the result set. For that
	 * the ":size" and ":start" placeholders are replaced by the
	 * corresponding values from the criteria object. The default values
	 * are 0 for the start and 100 for the size value.
	 *
	 * The SQL statement should conform to the ANSI standard to be
	 * compatible with most relational database systems. This also
	 * includes using double quotes for table and column names.
	 *
	 * @param string SQL statement for searching items
	 * @since 2015.10
	 * @see mshop/coupon/manager/code/insert/ansi
	 * @see mshop/coupon/manager/code/update/ansi
	 * @see mshop/coupon/manager/code/newid/ansi
	 * @see mshop/coupon/manager/code/delete/ansi
	 * @see mshop/coupon/manager/code/count/ansi
	 * @see mshop/coupon/manager/code/counter/ansi
	 */

	/** mshop/coupon/manager/code/count/mysql
	 * Counts the number of records matched by the given criteria in the database
	 *
	 * @see mshop/coupon/manager/code/count/ansi
	 */

	/** mshop/coupon/manager/code/count/ansi
	 * Counts the number of records matched by the given criteria in the database
	 *
	 * Counts all records matched by the given criteria from the coupon
	 * database. The records must be from one of the sites that are
	 * configured via the context item. If the current site is part of
	 * a tree of sites, the statement can count all records from the
	 * current site and the complete sub-tree of sites.
	 *
	 * As the records can normally be limited by criteria from sub-managers,
	 * their tables must be joined in the SQL context. This is done by
	 * using the "internaldeps" property from the definition of the ID
	 * column of the sub-managers. These internal dependencies specify
	 * the JOIN between the tables and the used columns for joining. The
	 * ":joins" placeholder is then replaced by the JOIN strings from
	 * the sub-managers.
	 *
	 * To limit the records matched, conditions can be added to the given
	 * criteria object. It can contain comparisons like column names that
	 * must match specific values which can be combined by AND, OR or NOT
	 * operators. The resulting string of SQL conditions replaces the
	 * ":cond" placeholder before the statement is sent to the database
	 * server.
	 *
	 * Both, the strings for ":joins" and for ":cond" are the same as for
	 * the "search" SQL statement.
	 *
	 * Contrary to the "search" statement, it doesn't return any records
	 * but instead the number of records that have been found. As counting
	 * thousands of records can be a long running task, the maximum number
	 * of counted records is limited for performance reasons.
	 *
	 * The SQL statement should conform to the ANSI standard to be
	 * compatible with most relational database systems. This also
	 * includes using double quotes for table and column names.
	 *
	 * @param string SQL statement for counting items
	 * @since 2015.10
	 * @see mshop/coupon/manager/code/insert/ansi
	 * @see mshop/coupon/manager/code/update/ansi
	 * @see mshop/coupon/manager/code/newid/ansi
	 * @see mshop/coupon/manager/code/delete/ansi
	 * @see mshop/coupon/manager/code/search/ansi
	 * @see mshop/coupon/manager/code/counter/ansi
	 */
}
