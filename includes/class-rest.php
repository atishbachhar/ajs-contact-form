<?php
/**
 * REST API endpoints.
 *
 * @package AJSB_Contact_Form
 */

defined( 'ABSPATH' ) || exit;

final class Ajsb_Contact_Form_REST {

	const ROUTE_NAMESPACE = 'ajsb-contact-form/v1';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public static function register_routes() {
		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/forms/(?P<id>\d+)/submit',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'submit' ),
					'permission_callback' => '__return_true',
					'args'                => array(
						'id' => array(
							'required'          => true,
							'type'              => 'integer',
							'sanitize_callback' => 'absint',
						),
					),
				),
			)
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/forms/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_form' ),
					'permission_callback' => array( __CLASS__, 'can_read_form' ),
					'args'                => array(
						'id' => array(
							'required'          => true,
							'type'              => 'integer',
							'sanitize_callback' => 'absint',
						),
					),
				),
			)
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/forms',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'list_forms' ),
					'permission_callback' => array( 'Ajsb_Contact_Form_Security', 'can_manage' ),
				),
			)
		);
	}

	/**
	 * Permission callback for reading a single form configuration.
	 *
	 * Published forms are publicly readable; non-published forms require
	 * management permissions.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public static function can_read_form( $request ) {
		$form_id = absint( $request->get_param( 'id' ) );
		$post    = $form_id > 0 ? get_post( $form_id ) : null;
		if ( ! $post || AJSB_CF_FORM_POST_TYPE !== $post->post_type ) {
			return new WP_Error( 'ajsb_cf_not_found', __( 'Form not found.', 'ajs-contact-form' ), array( 'status' => 404 ) );
		}

		if ( 'publish' === $post->post_status || Ajsb_Contact_Form_Security::can_manage() ) {
			return true;
		}

		return new WP_Error( 'ajsb_cf_forbidden', __( 'You do not have permission to view this form.', 'ajs-contact-form' ), array( 'status' => 403 ) );
	}

	/**
	 * Read-only form details (published forms are public; others require permission).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_form( $request ) {
		$form_id = absint( $request->get_param( 'id' ) );
		$post    = $form_id > 0 ? get_post( $form_id ) : null;
		if ( ! $post || AJSB_CF_FORM_POST_TYPE !== $post->post_type ) {
			return new WP_Error( 'ajsb_cf_not_found', __( 'Form not found.', 'ajs-contact-form' ), array( 'status' => 404 ) );
		}
		if ( 'publish' !== $post->post_status && ! Ajsb_Contact_Form_Security::can_manage() ) {
			return new WP_Error( 'ajsb_cf_forbidden', __( 'You do not have permission to view this form.', 'ajs-contact-form' ), array( 'status' => 403 ) );
		}

		$form = Ajsb_Contact_Form_Forms::get( $form_id );
		if ( ! $form ) {
			return new WP_Error( 'ajsb_cf_not_found', __( 'Form not found.', 'ajs-contact-form' ), array( 'status' => 404 ) );
		}

		$fields = Ajsb_Contact_Form_Fields::fields( $form );
		$public = array();
		foreach ( $fields as $name => $field ) {
			$public[ $name ] = array(
				'name'     => $name,
				'type'     => $field['type'],
				'required' => ! empty( $field['required'] ),
				'label'    => $field['label'],
			);
		}

		return rest_ensure_response(
			array(
				'id'     => $form['id'],
				'title'  => $form['title'],
				'fields' => $public,
				'steps'  => ajsb_contact_form_get( $form, 'steps', array() ),
			)
		);
	}

	/**
	 * List forms (administrators only).
	 *
	 * @return WP_REST_Response
	 */
	public static function list_forms() {
		return rest_ensure_response( Ajsb_Contact_Form_Forms::all() );
	}

	/**
	 * Submit a form through REST without mutating $_POST.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function submit( $request ) {
		$form_id  = absint( $request->get_param( 'id' ) );
		$raw_data = $request->get_param( 'ajsb_cf' );
		$form     = Ajsb_Contact_Form_Forms::get( $form_id, true );
		$fields   = $form ? Ajsb_Contact_Form_Fields::fields( $form ) : array();

		$input = array(
			'ajsb_cf_nonce'        => is_scalar( $request->get_param( 'ajsb_cf_nonce' ) ) ? sanitize_text_field( (string) $request->get_param( 'ajsb_cf_nonce' ) ) : '',
			'ajsb_cf_hp'           => is_scalar( $request->get_param( 'ajsb_cf_hp' ) ) ? sanitize_text_field( (string) $request->get_param( 'ajsb_cf_hp' ) ) : '',
			'ajsb_cf_time'         => absint( $request->get_param( 'ajsb_cf_time' ) ),
			'g-recaptcha-response' => is_scalar( $request->get_param( 'g-recaptcha-response' ) ) ? sanitize_text_field( (string) $request->get_param( 'g-recaptcha-response' ) ) : '',
			'_wp_http_referer'     => is_scalar( $request->get_param( '_wp_http_referer' ) ) ? esc_url_raw( (string) $request->get_param( '_wp_http_referer' ) ) : '',
			'ajsb_cf'              => Ajsb_Contact_Form_Security::sanitize_submission_data( is_array( $raw_data ) ? $raw_data : array(), $fields ),
		);

		$result = Ajsb_Contact_Form_Submission::process( $form_id, $input );

		return rest_ensure_response( $result );
	}
}
