<?php
/**
 * Admin list tables for forms and entries.
 *
 * @package AJSB_Contact_Form
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Forms list table.
 */
final class Ajsb_Contact_Form_Forms_List_Table extends WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'form',
				'plural'   => 'forms',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'        => '<input type="checkbox" />',
			'title'     => __( 'Title', 'ajs-contact-form' ),
			'shortcode' => __( 'Shortcode', 'ajs-contact-form' ),
			'entries'   => __( 'Entries', 'ajs-contact-form' ),
			'date'      => __( 'Date', 'ajs-contact-form' ),
		);
	}

	/**
	 * Bulk actions.
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		return array( 'delete' => __( 'Delete', 'ajs-contact-form' ) );
	}

	/**
	 * Checkbox column.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return '<input type="checkbox" name="form_ids[]" value="' . absint( $item['id'] ) . '" />';
	}

	/**
	 * Title column with row actions.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	protected function column_title( $item ) {
		$edit = add_query_arg(
			array(
				'page' => 'ajsb-contact-form-editor',
				'form' => absint( $item['id'] ),
			),
			admin_url( 'admin.php' )
		);

		$actions = array(
			'edit' => '<a href="' . esc_url( $edit ) . '">' . esc_html__( 'Edit', 'ajs-contact-form' ) . '</a>',
		);

		$actions['duplicate'] = '<a href="' . esc_url( wp_nonce_url( add_query_arg( array( 'page' => 'ajsb-contact-form', 'action' => 'duplicate', 'form' => absint( $item['id'] ) ), admin_url( 'admin.php' ) ), 'ajsb_cf_duplicate_' . absint( $item['id'] ) ) ) . '">' . esc_html__( 'Duplicate', 'ajs-contact-form' ) . '</a>';
		$actions['delete']    = '<a href="' . esc_url( wp_nonce_url( add_query_arg( array( 'page' => 'ajsb-contact-form', 'action' => 'delete', 'form' => absint( $item['id'] ) ), admin_url( 'admin.php' ) ), 'ajsb_cf_delete_' . absint( $item['id'] ) ) ) . '" class="ajsb-cf-confirm-delete" data-confirm="' . esc_attr__( 'Delete this form? Entries will be kept.', 'ajs-contact-form' ) . '">' . esc_html__( 'Delete', 'ajs-contact-form' ) . '</a>';

		return '<strong><a href="' . esc_url( $edit ) . '">' . esc_html( $item['title'] ) . '</a></strong>' . $this->row_actions( $actions );
	}

	/**
	 * Shortcode column.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	protected function column_shortcode( $item ) {
		$shortcode = '[ajsb_contact_form id="' . absint( $item['id'] ) . '"]';
		return '<code class="ajsb-cf-copy" title="' . esc_attr__( 'Click to copy', 'ajs-contact-form' ) . '">' . esc_html( $shortcode ) . '</code>';
	}

	/**
	 * Entries count column.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	protected function column_entries( $item ) {
		$count = Ajsb_Contact_Form_Entries::count( absint( $item['id'] ) );
		return '<a href="' . esc_url( add_query_arg( array( 'page' => 'ajsb-contact-form-entries', 'form_id' => absint( $item['id'] ) ), admin_url( 'admin.php' ) ) ) . '">' . absint( $count ) . '</a>';
	}

	/**
	 * Date column.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	protected function column_date( $item ) {
		return esc_html( mysql2date( get_option( 'date_format' ), $item['date'] ) );
	}

	/**
	 * Prepare items.
	 *
	 * @return void
	 */
	public function prepare_items() {
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		$this->items           = Ajsb_Contact_Form_Forms::all();
	}
}

/**
 * Entries list table.
 */
final class Ajsb_Contact_Form_Entries_List_Table extends WP_List_Table {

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
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'        => '<input type="checkbox" />',
			'id'        => __( 'ID', 'ajs-contact-form' ),
			'form'      => __( 'Form', 'ajs-contact-form' ),
			'submitter' => __( 'Submitter', 'ajs-contact-form' ),
			'date'      => __( 'Date', 'ajs-contact-form' ),
			'status'    => __( 'Status', 'ajs-contact-form' ),
		);
	}

	/**
	 * Bulk actions.
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		return array(
			'mark_read'   => __( 'Mark as read', 'ajs-contact-form' ),
			'mark_unread' => __( 'Mark as unread', 'ajs-contact-form' ),
			'delete'      => __( 'Delete', 'ajs-contact-form' ),
		);
	}

	/**
	 * Checkbox column.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return '<input type="checkbox" name="entry_ids[]" value="' . absint( $item['id'] ) . '" />';
	}

	/**
	 * ID column with actions.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	protected function column_id( $item ) {
		$view = add_query_arg(
			array(
				'page'  => 'ajsb-contact-form-entry',
				'entry' => absint( $item['id'] ),
			),
			admin_url( 'admin.php' )
		);

		$actions = array(
			'view' => '<a href="' . esc_url( $view ) . '">' . esc_html__( 'View', 'ajs-contact-form' ) . '</a>',
		);

		if ( 'unread' === $item['status'] ) {
			$actions['read'] = '<a href="' . esc_url( wp_nonce_url( add_query_arg( array( 'page' => 'ajsb-contact-form-entries', 'action' => 'mark_read', 'entry' => absint( $item['id'] ) ), admin_url( 'admin.php' ) ), 'ajsb_cf_entry_' . absint( $item['id'] ) ) ) . '">' . esc_html__( 'Mark read', 'ajs-contact-form' ) . '</a>';
		} else {
			$actions['unread'] = '<a href="' . esc_url( wp_nonce_url( add_query_arg( array( 'page' => 'ajsb-contact-form-entries', 'action' => 'mark_unread', 'entry' => absint( $item['id'] ) ), admin_url( 'admin.php' ) ), 'ajsb_cf_entry_' . absint( $item['id'] ) ) ) . '">' . esc_html__( 'Mark unread', 'ajs-contact-form' ) . '</a>';
		}

		$actions['delete'] = '<a href="' . esc_url( wp_nonce_url( add_query_arg( array( 'page' => 'ajsb-contact-form-entries', 'action' => 'delete', 'entry' => absint( $item['id'] ) ), admin_url( 'admin.php' ) ), 'ajsb_cf_entry_' . absint( $item['id'] ) ) ) . '" class="ajsb-cf-confirm-delete" data-confirm="' . esc_attr__( 'Delete this entry permanently?', 'ajs-contact-form' ) . '">' . esc_html__( 'Delete', 'ajs-contact-form' ) . '</a>';

		return '<a href="' . esc_url( $view ) . '"><strong>#' . absint( $item['id'] ) . '</strong></a>' . $this->row_actions( $actions );
	}

	/**
	 * Form column.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	protected function column_form( $item ) {
		return esc_html( $item['form_title'] );
	}

	/**
	 * Submitter column.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	protected function column_submitter( $item ) {
		$fields = $item['fields'];
		foreach ( array( 'your-name', 'name', 'your-email', 'email' ) as $key ) {
			if ( ! empty( $fields[ $key ] ) ) {
				$value = is_array( $fields[ $key ] ) ? implode( ', ', $fields[ $key ] ) : $fields[ $key ];
				return esc_html( $value );
			}
		}
		return '<span class="description">' . esc_html__( 'Anonymous', 'ajs-contact-form' ) . '</span>';
	}

	/**
	 * Date column.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	protected function column_date( $item ) {
		return esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $item['date'] ) );
	}

	/**
	 * Status column.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	protected function column_status( $item ) {
		$status = 'read' === $item['status'] ? 'read' : 'unread';
		return '<span class="ajsb-cf-status ajsb-cf-status--' . esc_attr( $status ) . '">' . ( 'read' === $status ? esc_html__( 'Read', 'ajs-contact-form' ) : esc_html__( 'Unread', 'ajs-contact-form' ) ) . '</span>';
	}

	/**
	 * Default column fallback.
	 *
	 * @param array  $item        Item.
	 * @param string $column_name Column name.
	 * @return string
	 */
	protected function column_default( $item, $column_name ) {
		return isset( $item[ $column_name ] ) ? esc_html( $item[ $column_name ] ) : '';
	}

	/**
	 * Prepare items.
	 *
	 * @param array $args Query args.
	 * @return void
	 */
	public function prepare_items( $args = array() ) {
		$per_page = $this->get_items_per_page( 'ajsb_cf_entries_per_page', 20 );
		$args     = wp_parse_args(
			$args,
			array(
				'posts_per_page' => $per_page,
				'paged'          => $this->get_pagenum(),
			)
		);

		$result      = Ajsb_Contact_Form_Entries::all( $args );
		$this->items = $result['items'];

		$this->_column_headers = array( $this->get_columns(), array(), array() );
		$this->set_pagination_args(
			array(
				'total_items' => absint( $result['total'] ),
				'total_pages' => absint( $result['pages'] ),
				'per_page'    => absint( $per_page ),
			)
		);
	}
}
