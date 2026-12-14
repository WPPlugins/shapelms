<?php
/**
 * Order repository.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data access for orders and order items.
 */
class OrderRepository extends Repository {

	/**
	 * Table.
	 *
	 * @var string
	 */
	protected $table = 'orders';

	/**
	 * Columns.
	 *
	 * @var string[]
	 */
	protected $columns = array( 'id', 'order_key', 'user_id', 'status', 'currency', 'subtotal', 'discount', 'total', 'refunded_amount', 'gateway', 'transaction_id', 'billing_email', 'billing_name', 'billing', 'ip_address', 'notes', 'created_at', 'paid_at', 'refunded_at', 'trashed_at' );

	/**
	 * Admin list tabs => the order statuses they hold. Trash is separate (trashed_at).
	 *
	 * @var array<string, string[]>
	 */
	const VIEWS = array(
		'incomplete' => array( 'pending', 'failed' ),
		'pending'    => array( 'on-hold' ),
		'completed'  => array( 'completed' ),
		'cancelled'  => array( 'cancelled', 'refunded' ),
	);

	/**
	 * Payment status filters of the admin list. The matching SQL lives in paginate() and
	 * mirrors OrderService::payment_status().
	 *
	 * @var string[]
	 */
	const PAYMENT_FILTERS = array( 'paid', 'partially-refunded', 'unpaid', 'pending', 'failed', 'refunded' );

	/**
	 * Sortable columns of the admin list.
	 *
	 * @var string[]
	 */
	const SORTABLE = array( 'id', 'created_at', 'total' );

	/**
	 * Formats.
	 *
	 * @var array<string, string>
	 */
	protected $formats = array(
		'id'             => '%d',
		'order_key'      => '%s',
		'user_id'        => '%d',
		'status'         => '%s',
		'currency'       => '%s',
		'subtotal'       => '%f',
		'discount'       => '%f',
		'total'          => '%f',
		'refunded_amount' => '%f',
		'gateway'        => '%s',
		'transaction_id' => '%s',
		'billing_email'  => '%s',
		'billing_name'   => '%s',
		'billing'        => '%s',
		'ip_address'     => '%s',
		'notes'          => '%s',
		'created_at'     => '%s',
		'paid_at'        => '%s',
		'refunded_at'    => '%s',
		'trashed_at'     => '%s',
	);

	/**
	 * The user's on-hold order that contains a course.
	 *
	 * @param int $user_id   User id.
	 * @param int $course_id Course id.
	 * @return object|null
	 */
	public function find_on_hold( $user_id, $course_id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom tables.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT o.* FROM %i o INNER JOIN %i i ON i.order_id = o.id WHERE o.user_id = %d AND o.status = 'on-hold' AND o.trashed_at IS NULL AND i.course_id = %d ORDER BY o.id DESC LIMIT 1", $this->table(), shapelms_table( 'order_items' ), (int) $user_id, (int) $course_id ) );

		return $row ? $row : null;
	}

	/**
	 * Finds an order by its key.
	 *
	 * @param string $key Order key.
	 * @return object|null
	 */
	public function find_by_key( $key ) {
		return $this->find_by( array( 'order_key' => sanitize_text_field( $key ) ) );
	}

	/**
	 * Finds an order by gateway transaction id.
	 *
	 * @param string $transaction_id Transaction id.
	 * @return object|null
	 */
	public function find_by_transaction( $transaction_id ) {
		return $this->find_by( array( 'transaction_id' => sanitize_text_field( $transaction_id ) ) );
	}

	/**
	 * Returns the items of an order.
	 *
	 * @param int $order_id Order id.
	 * @return object[]
	 */
	public function items( $order_id ) {
		global $wpdb;

		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE order_id = %d ORDER BY id ASC', shapelms_table( 'order_items' ), (int) $order_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Adds an item to an order.
	 *
	 * @param int    $order_id  Order id.
	 * @param int    $course_id Course id.
	 * @param string $title     Course title at purchase time.
	 * @param float  $price     Price paid.
	 * @return int Item id.
	 */
	public function add_item( $order_id, $course_id, $title, $price ) {
		global $wpdb;

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			shapelms_table( 'order_items' ),
			array(
				'order_id'  => (int) $order_id,
				'course_id' => (int) $course_id,
				'title'     => sanitize_text_field( $title ),
				'price'     => (float) $price,
			),
			array( '%d', '%d', '%s', '%f' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Deletes an order and its items.
	 *
	 * @param int $id Order id.
	 * @return bool
	 */
	public function delete( $id ) {
		global $wpdb;

		$wpdb->delete( shapelms_table( 'order_items' ), array( 'order_id' => (int) $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return parent::delete( $id );
	}

	/**
	 * Paginated orders for the admin screen.
	 *
	 * Trashed orders are left out unless the trash view is asked for.
	 *
	 * @param array<string, mixed> $args { search, view, status, payment, user_id, orderby, order, page, per_page }.
	 * @return array{items: object[], total: int}
	 */
	public function paginate( array $args ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'search'   => '',
				'view'     => '',
				'status'   => '',
				'payment'  => '',
				'user_id'  => 0,
				'orderby'  => 'id',
				'order'    => 'DESC',
				'page'     => 1,
				'per_page' => 20,
			)
		);

		$trash     = 'trash' === $args['view'] ? 1 : 0;
		$view      = isset( self::VIEWS[ $args['view'] ] ) ? 1 : 0;
		$view_list = $view ? self::VIEWS[ $args['view'] ] : array( '' );
		$status    = (string) $args['status'];
		$payment   = in_array( $args['payment'], self::PAYMENT_FILTERS, true ) ? (string) $args['payment'] : '';
		$user_id   = (int) $args['user_id'];
		$search    = (string) $args['search'];
		$like      = '%' . $wpdb->esc_like( $search ) . '%';
		$by_id     = is_numeric( $search ) ? (int) $search : -1;
		$orderby   = in_array( $args['orderby'], self::SORTABLE, true ) ? (string) $args['orderby'] : 'id';
		$per_page  = max( 1, min( 100, (int) $args['per_page'] ) );
		$offset    = max( 0, ( (int) $args['page'] - 1 ) * $per_page );

		// Every filter is always in the query; a 0 / '' value turns it off ( 0 = 0 and '' = '' are always true ).
		$values = array_merge(
			array( $this->table(), $trash, $trash, $view ),
			$view_list,
			array( $status, $status, $payment, $payment, $payment, $payment, $payment, $payment, $payment, $user_id, $user_id, $search, $like, $like, $like, $like, $by_id )
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live list.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i o
				WHERE ( ( %d = 1 AND o.trashed_at IS NOT NULL ) OR ( %d = 0 AND o.trashed_at IS NULL ) )
				AND ( %d = 0 OR o.status IN (' . implode( ', ', array_fill( 0, count( $view_list ), '%s' ) ) . ") )
				AND ( %s = '' OR o.status = %s )
				AND ( %s = ''
					OR ( %s = 'paid' AND ( ( o.status = 'completed' AND o.refunded_amount <= 0 ) OR ( o.status = 'cancelled' AND o.paid_at IS NOT NULL ) ) )
					OR ( %s = 'partially-refunded' AND o.status = 'completed' AND o.refunded_amount > 0 )
					OR ( %s = 'unpaid' AND ( o.status = 'pending' OR ( o.status = 'cancelled' AND o.paid_at IS NULL ) ) )
					OR ( %s = 'pending' AND o.status = 'on-hold' )
					OR ( %s = 'failed' AND o.status = 'failed' )
					OR ( %s = 'refunded' AND o.status = 'refunded' ) )
				AND ( %d = 0 OR o.user_id = %d )
				AND ( %s = '' OR o.billing_email LIKE %s OR o.billing_name LIKE %s OR o.order_key LIKE %s OR o.transaction_id LIKE %s OR o.id = %d )",
				$values
			)
		);

		// Whitelisted sort column; id breaks ties so paging stays stable.
		$values = array_merge( $values, array( $orderby, $per_page, $offset ) );

		if ( 'ASC' === strtoupper( (string) $args['order'] ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live list.
			$items = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT o.* FROM %i o
					WHERE ( ( %d = 1 AND o.trashed_at IS NOT NULL ) OR ( %d = 0 AND o.trashed_at IS NULL ) )
					AND ( %d = 0 OR o.status IN (' . implode( ', ', array_fill( 0, count( $view_list ), '%s' ) ) . ") )
					AND ( %s = '' OR o.status = %s )
					AND ( %s = ''
						OR ( %s = 'paid' AND ( ( o.status = 'completed' AND o.refunded_amount <= 0 ) OR ( o.status = 'cancelled' AND o.paid_at IS NOT NULL ) ) )
						OR ( %s = 'partially-refunded' AND o.status = 'completed' AND o.refunded_amount > 0 )
						OR ( %s = 'unpaid' AND ( o.status = 'pending' OR ( o.status = 'cancelled' AND o.paid_at IS NULL ) ) )
						OR ( %s = 'pending' AND o.status = 'on-hold' )
						OR ( %s = 'failed' AND o.status = 'failed' )
						OR ( %s = 'refunded' AND o.status = 'refunded' ) )
					AND ( %d = 0 OR o.user_id = %d )
					AND ( %s = '' OR o.billing_email LIKE %s OR o.billing_name LIKE %s OR o.order_key LIKE %s OR o.transaction_id LIKE %s OR o.id = %d )
					ORDER BY %i ASC, o.id ASC LIMIT %d OFFSET %d",
					$values
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live list.
			$items = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT o.* FROM %i o
					WHERE ( ( %d = 1 AND o.trashed_at IS NOT NULL ) OR ( %d = 0 AND o.trashed_at IS NULL ) )
					AND ( %d = 0 OR o.status IN (' . implode( ', ', array_fill( 0, count( $view_list ), '%s' ) ) . ") )
					AND ( %s = '' OR o.status = %s )
					AND ( %s = ''
						OR ( %s = 'paid' AND ( ( o.status = 'completed' AND o.refunded_amount <= 0 ) OR ( o.status = 'cancelled' AND o.paid_at IS NOT NULL ) ) )
						OR ( %s = 'partially-refunded' AND o.status = 'completed' AND o.refunded_amount > 0 )
						OR ( %s = 'unpaid' AND ( o.status = 'pending' OR ( o.status = 'cancelled' AND o.paid_at IS NULL ) ) )
						OR ( %s = 'pending' AND o.status = 'on-hold' )
						OR ( %s = 'failed' AND o.status = 'failed' )
						OR ( %s = 'refunded' AND o.status = 'refunded' ) )
					AND ( %d = 0 OR o.user_id = %d )
					AND ( %s = '' OR o.billing_email LIKE %s OR o.billing_name LIKE %s OR o.order_key LIKE %s OR o.transaction_id LIKE %s OR o.id = %d )
					ORDER BY %i DESC, o.id DESC LIMIT %d OFFSET %d",
					$values
				)
			);
		}

		return array(
			'items' => (array) $items,
			'total' => $total,
		);
	}

	/**
	 * Number of orders in each admin tab.
	 *
	 * @return array<string, int> all, incomplete, pending, completed, cancelled, trash.
	 */
	public function counts() {
		global $wpdb;

		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT status, (trashed_at IS NOT NULL) AS trashed, COUNT(*) AS n FROM %i GROUP BY status, trashed', $this->table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live counts.

		$counts = array_fill_keys( array_merge( array( 'all' ), array_keys( self::VIEWS ), array( 'trash' ) ), 0 );

		foreach ( (array) $rows as $row ) {
			if ( (int) $row->trashed ) {
				$counts['trash'] += (int) $row->n;
				continue;
			}
			$counts['all'] += (int) $row->n;
			foreach ( self::VIEWS as $view => $statuses ) {
				if ( in_array( $row->status, $statuses, true ) ) {
					$counts[ $view ] += (int) $row->n;
				}
			}
		}

		return $counts;
	}

	/**
	 * Moves orders to the trash. Their status, items and enrollments stay as they are.
	 *
	 * @param int[] $ids Order ids.
	 * @return int Orders moved.
	 */
	public function trash( array $ids ) {
		return $this->set_trashed( $ids, true );
	}

	/**
	 * Takes orders out of the trash.
	 *
	 * @param int[] $ids Order ids.
	 * @return int Orders restored.
	 */
	public function restore( array $ids ) {
		return $this->set_trashed( $ids, false );
	}

	/**
	 * Sets or clears trashed_at.
	 *
	 * @param int[] $ids     Order ids.
	 * @param bool  $trashed Trash or restore.
	 * @return int Rows changed.
	 */
	private function set_trashed( array $ids, $trashed ) {
		global $wpdb;

		$ids = array_values( array_filter( array_map( 'absint', $ids ) ) );

		if ( ! $ids ) {
			return 0;
		}

		if ( $trashed ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
			return (int) $wpdb->query(
				$wpdb->prepare(
					'UPDATE %i SET trashed_at = %s WHERE trashed_at IS NULL AND id IN (' . implode( ', ', array_fill( 0, count( $ids ), '%d' ) ) . ')',
					array_merge( array( $this->table(), shapelms_now() ), $ids )
				)
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		return (int) $wpdb->query(
			$wpdb->prepare(
				'UPDATE %i SET trashed_at = NULL WHERE trashed_at IS NOT NULL AND id IN (' . implode( ', ', array_fill( 0, count( $ids ), '%d' ) ) . ')',
				array_merge( array( $this->table() ), $ids )
			)
		);
	}

	/**
	 * Revenue per course for completed orders.
	 *
	 * @param int[] $course_ids Course ids.
	 * @return array<int, array{revenue: float, sales: int}> course_id => totals.
	 */
	public function revenue_for_courses( array $course_ids ) {
		global $wpdb;

		$course_ids = array_map( 'intval', array_filter( $course_ids ) );

		if ( empty( $course_ids ) ) {
			return array();
		}

		$course_ids = array_values( $course_ids );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom tables, live report.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT i.course_id, COALESCE(SUM(i.price),0) AS revenue, COUNT(*) AS sales FROM %i i INNER JOIN %i o ON o.id = i.order_id WHERE o.status = 'completed' AND o.trashed_at IS NULL AND i.course_id IN (" . implode( ', ', array_fill( 0, count( $course_ids ), '%d' ) ) . ') GROUP BY i.course_id',
				array_merge( array( shapelms_table( 'order_items' ), $this->table() ), $course_ids )
			)
		);

		$out = array();
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row->course_id ] = array(
				'revenue' => (float) $row->revenue,
				'sales'   => (int) $row->sales,
			);
		}

		return $out;
	}

	/**
	 * Sums paid totals, optionally within a date range.
	 *
	 * @param string $from Start date (Y-m-d H:i:s) or empty.
	 * @param string $to   End date or empty.
	 * @return float
	 */
	public function revenue( $from = '', $to = '' ) {
		global $wpdb;

		// An empty date turns that bound off ( 0 = 0 is always true ). The compared value is always a
		// valid date, because strict SQL modes reject comparing a DATETIME column with ''.
		$use_from = '' === (string) $from ? 0 : 1;
		$use_to   = '' === (string) $to ? 0 : 1;
		$from     = $use_from ? (string) $from : '1000-01-01 00:00:00';
		$to       = $use_to ? (string) $to : '9999-12-31 23:59:59';

		// Partial refunds are taken off; trashed orders are left out.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live report.
		return (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(total - refunded_amount),0) FROM %i WHERE status = 'completed' AND trashed_at IS NULL AND ( %d = 0 OR paid_at >= %s ) AND ( %d = 0 OR paid_at <= %s )",
				$this->table(),
				$use_from,
				$from,
				$use_to,
				$to
			)
		);
	}
}
