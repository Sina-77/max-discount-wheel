<?php
/**
 * Participants list table.
 *
 * @package MaxDiscountWheel
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Lists wheel participants with search and pagination.
 */
class MDWheel_Entries_Table extends WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'entry',
				'plural'   => 'entries',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Table columns.
	 *
	 * @return array<string,string>
	 */
	public function get_columns() {
		return array(
			'email'         => __( 'ایمیل', 'max-discount-wheel' ),
			'coupon_code'   => __( 'کوپن', 'max-discount-wheel' ),
			'section_label' => __( 'بخش', 'max-discount-wheel' ),
			'status'        => __( 'نتیجه', 'max-discount-wheel' ),
			'redeemed'      => __( 'مصرف‌شده', 'max-discount-wheel' ),
			'created_at'    => __( 'تاریخ (UTC)', 'max-discount-wheel' ),
			'actions'       => __( 'عملیات', 'max-discount-wheel' ),
		);
	}

	/**
	 * Sortable columns.
	 *
	 * @return array<string,array<int,mixed>>
	 */
	public function get_sortable_columns() {
		return array(
			'email'      => array( 'email', false ),
			'created_at' => array( 'created_at', true ),
		);
	}

	/**
	 * Message shown when the table is empty.
	 *
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'هنوز شرکت‌کننده‌ای وجود ندارد. پس از چرخاندن گردونه توسط بازدیدکنندگان، اینجا نمایش داده می‌شوند.', 'max-discount-wheel' );
	}

	/**
	 * Loads rows for the current page.
	 *
	 * @return void
	 */
	public function prepare_items() {
		global $wpdb;

		$per_page = 20;
		$table    = MDWheel_Entries::table_name();
		$search   = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$paged    = max( 1, (int) $this->get_pagenum() );

		$orderby = 'created_at';
		if ( isset( $_REQUEST['orderby'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$candidate = sanitize_key( wp_unslash( $_REQUEST['orderby'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( in_array( $candidate, array( 'email', 'created_at' ), true ) ) {
				$orderby = $candidate;
			}
		}

		$order = 'desc';
		if ( isset( $_REQUEST['order'] ) && 'asc' === strtolower( sanitize_key( wp_unslash( $_REQUEST['order'] ) ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$order = 'asc';
		}

		$where = ' WHERE 1=1';
		$args  = array();

		if ( '' !== $search ) {
			$like = '%' . $wpdb->esc_like( $search ) . '%';

			$where .= ' AND ( email LIKE %s OR coupon_code LIKE %s OR section_label LIKE %s )';
			$args[] = $like;
			$args[] = $like;
			$args[] = $like;
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$count_sql = "SELECT COUNT(*) FROM {$table}{$where}";

		if ( $args ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter -- SQL is static besides prepared placeholders.
			$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $args ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter -- SQL is static besides the table name from $wpdb->prefix.
			$total = (int) $wpdb->get_var( $count_sql );
		}

		$offset     = ( $paged - 1 ) * $per_page;
		$query_args = array_merge( $args, array( $per_page, $offset ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = "SELECT * FROM {$table}{$where} ORDER BY {$orderby} {$order}, id {$order} LIMIT %d OFFSET %d";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter -- SQL is static besides prepared placeholders.
		$this->items = $wpdb->get_results( $wpdb->prepare( $sql, $query_args ), ARRAY_A );

		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $total / $per_page ),
			)
		);

		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
	}

	/**
	 * Default column output.
	 *
	 * @param array<string,mixed> $item        Row.
	 * @param string              $column_name Column key.
	 * @return string
	 */
	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'email':
				return esc_html( $item['email'] );
			case 'coupon_code':
				return '' !== $item['coupon_code']
					? '<code>' . esc_html( $item['coupon_code'] ) . '</code>'
					: '&mdash;';
			case 'section_label':
				return esc_html( $item['section_label'] );
			case 'status':
				return 'won' === $item['status']
					? '<span class="mdwheel-badge mdwheel-badge--won">' . esc_html__( 'برنده', 'max-discount-wheel' ) . '</span>'
					: '<span class="mdwheel-badge mdwheel-badge--lost">' . esc_html__( 'بدون جایزه', 'max-discount-wheel' ) . '</span>';
			case 'redeemed':
				return ! empty( $item['redeemed'] )
					? '<span class="mdwheel-badge mdwheel-badge--won">' . esc_html__( 'بله', 'max-discount-wheel' ) . '</span>'
					: '<span class="mdwheel-badge">' . esc_html__( 'خیر', 'max-discount-wheel' ) . '</span>';
			case 'created_at':
				return esc_html( $item['created_at'] );
			case 'actions':
				if ( '' === $item['coupon_code'] ) {
					return '&mdash;';
				}

				$url = wp_nonce_url(
					add_query_arg(
						array(
							'action' => 'mdwheel_resend',
							'entry'  => (int) $item['id'],
						),
						admin_url( 'admin-post.php' )
					),
					'mdwheel_resend_' . (int) $item['id']
				);

				return '<a class="button button-small" href="' . esc_url( $url ) . '">' . esc_html__( 'ارسال مجدد ایمیل', 'max-discount-wheel' ) . '</a>';
			default:
				return isset( $item[ $column_name ] ) ? esc_html( (string) $item[ $column_name ] ) : '';
		}
	}
}
