<?php
/**
 * Contact form storage (custom post type + configuration meta).
 *
 * @package AJSB_Contact_Form
 */

defined( 'ABSPATH' ) || exit;

final class Ajsb_Contact_Form_Forms {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_types' ) );
	}

	/**
	 * Register the private form and entry post types.
	 *
	 * @return void
	 */
	public static function register_post_types() {
		register_post_type(
			AJSB_CF_FORM_POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'AJS Contact Forms', 'ajs-contact-form' ),
					'singular_name' => __( 'Contact Form', 'ajs-contact-form' ),
				),
				'public'              => false,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'hierarchical'        => false,
				'supports'            => array( 'title' ),
				'has_archive'         => false,
				'rewrite'             => false,
				'can_export'          => true,
			)
		);

		register_post_type(
			AJSB_CF_ENTRY_POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Form Entries', 'ajs-contact-form' ),
					'singular_name' => __( 'Form Entry', 'ajs-contact-form' ),
				),
				'public'              => false,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'supports'            => array( 'title' ),
				'has_archive'         => false,
				'rewrite'             => false,
				'can_export'          => true,
			)
		);
	}

	/**
	 * Default configuration for a new form.
	 *
	 * @return array
	 */
	public static function default_form() {
		$default = array(
			'title'      => __( 'New contact form', 'ajs-contact-form' ),
			'form'       => "[text* your-name label \"Your name\"]\n[email* your-email label \"Email\"]\n[textarea your-message label \"Message\"]\n[submit \"Send message\"]",
			'mail'       => array(
				'template'    => 'default',
				'to'          => get_option( 'admin_email' ),
				'from'        => '',
				'reply_to'    => '',
				'cc'          => '',
				'bcc'         => '',
				'subject'     => '',
				'body'        => '',
				'html'        => 1,
				'attachments' => 1,
			),
			'messages'   => array(
				'required'      => __( 'Please fill out this field.', 'ajs-contact-form' ),
				'invalid_email' => __( 'Please enter a valid email address.', 'ajs-contact-form' ),
				'invalid_url'   => __( 'Please enter a valid URL.', 'ajs-contact-form' ),
				'invalid_number'=> __( 'Please enter a valid number.', 'ajs-contact-form' ),
				'too_short'     => __( 'This value is too short.', 'ajs-contact-form' ),
				'file_type'     => __( 'This file type is not allowed.', 'ajs-contact-form' ),
				'file_size'     => __( 'This file is too large.', 'ajs-contact-form' ),
				'accepted'      => __( 'Please accept this term.', 'ajs-contact-form' ),
			),
			'settings'   => array(
				'ajax'             => 1,
				'store_entries'    => 1,
				'redirect_enabled' => 0,
				'redirect_url'     => '',
				'success_message'  => '',
				'extra_class'      => '',
				'submit_label'     => '',
			),
			'conditions' => array(),
			'steps'      => array(),
			'layout'     => array(
				'enabled' => 0,
				'rows'    => array(),
			),
			'spam'       => array(
				'honeypot'  => 1,
				'time_trap' => 1,
				'recaptcha' => 0,
			),
			'webhooks'   => array(),
		);

		return apply_filters( 'ajsb_contact_form_default_form', $default );
	}

	/**
	 * Get one form with its configuration merged over defaults.
	 *
	 * @param int  $form_id        Form id.
	 * @param bool $published_only When true, return false unless post_status is 'publish'.
	 * @return array|false Form array or false when missing.
	 */
	public static function get( $form_id, $published_only = false ) {
		$form_id = Ajsb_Contact_Form_Security::is_valid_id( $form_id );
		if ( 0 === $form_id ) {
			return false;
		}

		$post = get_post( $form_id );
		if ( ! $post || AJSB_CF_FORM_POST_TYPE !== $post->post_type ) {
			return false;
		}

		if ( $published_only && 'publish' !== $post->post_status ) {
			return false;
		}

		$stored = get_post_meta( $form_id, AJSB_CF_FORM_META, true );
		$config = wp_parse_args( is_array( $stored ) ? $stored : array(), self::default_form() );

		foreach ( array( 'mail', 'messages', 'settings', 'spam', 'layout' ) as $group ) {
			$config[ $group ] = wp_parse_args(
				is_array( $config[ $group ] ) ? $config[ $group ] : array(),
				self::default_form()[ $group ]
			);
		}

		foreach ( array( 'conditions', 'steps', 'webhooks' ) as $group ) {
			$config[ $group ] = is_array( $config[ $group ] ) ? $config[ $group ] : array();
		}

		$config['layout']['rows'] = is_array( $config['layout']['rows'] ) ? array_values( $config['layout']['rows'] ) : array();

		$config['id']    = $form_id;
		$config['title'] = $post->post_title;
		$config['slug']  = $post->post_name;

		return $config;
	}

	/**
	 * Get all forms.
	 *
	 * @param array $args Optional WP_Query overrides.
	 * @return array
	 */
	public static function all( $args = array() ) {
		$query = new WP_Query(
			wp_parse_args(
				$args,
				array(
					'post_type'      => AJSB_CF_FORM_POST_TYPE,
					'post_status'    => 'publish',
					'posts_per_page' => -1,
					'orderby'        => 'title',
					'order'          => 'ASC',
					'no_found_rows'  => true,
				)
			)
		);

		$forms = array();
		foreach ( $query->posts as $post ) {
			$forms[] = array(
				'id'    => $post->ID,
				'title' => $post->post_title,
				'date'  => $post->post_date,
			);
		}

		return $forms;
	}

	/**
	 * Count all forms.
	 *
	 * @return int
	 */
	public static function count() {
		$query = new WP_Query(
			array(
				'post_type'      => AJSB_CF_FORM_POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'no_found_rows'  => false,
				'fields'         => 'ids',
			)
		);
		return absint( $query->found_posts );
	}

	/**
	 * Create or update a form.
	 *
	 * @param int   $form_id Form id (0 creates a new form).
	 * @param array $data    Raw form data.
	 * @return int|WP_Error Form id or error.
	 */
	public static function save( $form_id, $data ) {
		$config = self::sanitize( $data );
		$title  = '' !== $config['title'] ? $config['title'] : __( 'Untitled form', 'ajs-contact-form' );

		if ( $form_id > 0 ) {
			$result = wp_update_post(
				array(
					'ID'         => $form_id,
					'post_title' => $title,
					'post_type'  => AJSB_CF_FORM_POST_TYPE,
					'post_status'=> 'publish',
				),
				true
			);
		} else {
			$result = wp_insert_post(
				array(
					'post_title'  => $title,
					'post_type'   => AJSB_CF_FORM_POST_TYPE,
					'post_status' => 'publish',
				),
				true
			);
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$form_id = absint( $result );
		update_post_meta( $form_id, AJSB_CF_FORM_META, $config );

		/**
		 * Fires after a form is saved.
		 *
		 * @param int   $form_id Form id.
		 * @param array $config  Saved configuration.
		 */
		do_action( 'ajsb_contact_form_saved', $form_id, $config );

		return $form_id;
	}

	/**
	 * Duplicate a form.
	 *
	 * @param int $form_id Form id.
	 * @return int|WP_Error New form id or error.
	 */
	public static function duplicate( $form_id ) {
		$form = self::get( $form_id );
		if ( ! $form ) {
			return new WP_Error( 'ajsb_cf_missing', __( 'Form not found.', 'ajs-contact-form' ) );
		}

		$form['title'] = sprintf( /* translators: %s: original form title. */ __( '%s (copy)', 'ajs-contact-form' ), $form['title'] );
		unset( $form['id'], $form['slug'] );

		return self::save( 0, $form );
	}

	/**
	 * Delete a form.
	 *
	 * @param int $form_id Form id.
	 * @return bool
	 */
	public static function delete( $form_id ) {
		$form_id = Ajsb_Contact_Form_Security::is_valid_id( $form_id );
		if ( 0 === $form_id ) {
			return false;
		}
		$post = get_post( $form_id );
		return $post && AJSB_CF_FORM_POST_TYPE === $post->post_type ? (bool) wp_delete_post( $form_id, true ) : false;
	}

	/**
	 * Sanitize an unslashed admin form payload immediately after reading $_POST.
	 *
	 * Whitelists allowed top-level keys and sanitizes every nested value before
	 * it is merged with existing form settings.
	 *
	 * @param mixed $raw Unslashed payload array.
	 * @return array
	 */
	public static function sanitize_payload( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$allowed = array( 'title', 'form', 'mail', 'messages', 'settings', 'conditions', 'steps', 'layout', 'spam', 'webhooks' );
		$clean   = array();

		foreach ( $raw as $key => $value ) {
			$key = sanitize_key( (string) $key );
			if ( ! in_array( $key, $allowed, true ) ) {
				continue;
			}

			if ( 'form' === $key ) {
				$clean[ $key ] = self::sanitize_form_tags( $value );
			} elseif ( 'mail' === $key && is_array( $value ) ) {
				$mail = array();
				foreach ( $value as $mail_key => $mail_value ) {
					$mail_key = sanitize_key( (string) $mail_key );
					if ( 'body' === $mail_key ) {
						$mail[ $mail_key ] = is_string( $mail_value ) ? wp_kses_post( $mail_value ) : '';
					} else {
						$mail[ $mail_key ] = is_scalar( $mail_value ) ? sanitize_text_field( (string) $mail_value ) : '';
					}
				}
				$clean[ $key ] = $mail;
			} elseif ( 'settings' === $key && is_array( $value ) ) {
				$settings = array();
				foreach ( $value as $setting_key => $setting_value ) {
					$setting_key = sanitize_key( (string) $setting_key );
					if ( 'redirect_url' === $setting_key ) {
						$settings[ $setting_key ] = is_scalar( $setting_value ) ? esc_url_raw( (string) $setting_value ) : '';
					} else {
						$settings[ $setting_key ] = is_scalar( $setting_value ) ? sanitize_text_field( (string) $setting_value ) : '';
					}
				}
				$clean[ $key ] = $settings;
			} elseif ( 'webhooks' === $key && is_array( $value ) ) {
				$hooks = array();
				foreach ( $value as $hook ) {
					if ( ! is_array( $hook ) ) {
						continue;
					}
					$hooks[] = array(
						'url'    => isset( $hook['url'] ) && is_scalar( $hook['url'] ) ? esc_url_raw( (string) $hook['url'] ) : '',
						'secret' => isset( $hook['secret'] ) && is_scalar( $hook['secret'] ) ? sanitize_text_field( (string) $hook['secret'] ) : '',
						'event'  => isset( $hook['event'] ) && is_scalar( $hook['event'] ) ? sanitize_key( (string) $hook['event'] ) : 'success',
					);
				}
				$clean[ $key ] = $hooks;
			} elseif ( is_array( $value ) ) {
				$clean[ $key ] = map_deep( $value, 'sanitize_text_field' );
			} else {
				$clean[ $key ] = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
			}
		}

		return $clean;
	}

	/**
	 * Sanitize a form configuration.
	 *
	 * Expects already-unslashed input.
	 *
	 * @param array $data Unslashed form data.
	 * @return array
	 */
	public static function sanitize( $data ) {
		$data    = is_array( $data ) ? $data : array();
		$default = self::default_form();
		$config  = array(
			'title'      => isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : '',
			'form'       => isset( $data['form'] ) ? self::sanitize_form_tags( $data['form'] ) : $default['form'],
			'mail'       => wp_parse_args( isset( $data['mail'] ) && is_array( $data['mail'] ) ? $data['mail'] : array(), $default['mail'] ),
			'messages'   => wp_parse_args( isset( $data['messages'] ) && is_array( $data['messages'] ) ? $data['messages'] : array(), $default['messages'] ),
			'settings'   => wp_parse_args( isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : array(), $default['settings'] ),
			'conditions' => isset( $data['conditions'] ) && is_array( $data['conditions'] ) ? array_values( $data['conditions'] ) : array(),
			'steps'      => isset( $data['steps'] ) && is_array( $data['steps'] ) ? array_values( $data['steps'] ) : array(),
			'layout'     => isset( $data['layout'] ) && is_array( $data['layout'] ) ? $data['layout'] : array(),
			'spam'       => wp_parse_args( isset( $data['spam'] ) && is_array( $data['spam'] ) ? $data['spam'] : array(), $default['spam'] ),
			'webhooks'   => isset( $data['webhooks'] ) && is_array( $data['webhooks'] ) ? array_values( $data['webhooks'] ) : array(),
		);

		foreach ( $config['mail'] as $key => $value ) {
			if ( 'html' === $key || 'attachments' === $key ) {
				$config['mail'][ $key ] = ajsb_contact_form_bool( $value ) ? 1 : 0;
			} elseif ( 'body' === $key ) {
				$config['mail'][ $key ] = wp_kses_post( $value );
			} else {
				$config['mail'][ $key ] = sanitize_text_field( $value );
			}
		}

		foreach ( $config['messages'] as $key => $value ) {
			$config['messages'][ $key ] = sanitize_text_field( $value );
		}

		foreach ( $config['settings'] as $key => $value ) {
			if ( in_array( $key, array( 'ajax', 'store_entries', 'redirect_enabled' ), true ) ) {
				$config['settings'][ $key ] = ajsb_contact_form_bool( $value ) ? 1 : 0;
			} elseif ( 'redirect_url' === $key ) {
				$config['settings'][ $key ] = esc_url_raw( $value );
			} else {
				$config['settings'][ $key ] = sanitize_text_field( $value );
			}
		}

		foreach ( $config['spam'] as $key => $value ) {
			$config['spam'][ $key ] = ajsb_contact_form_bool( $value ) ? 1 : 0;
		}

		$clean_conditions = array();
		foreach ( $config['conditions'] as $rule ) {
			if ( ! is_array( $rule ) || empty( $rule['field'] ) ) {
				continue;
			}
			$targets = array();
			if ( isset( $rule['targets'] ) ) {
				$raw_targets = is_array( $rule['targets'] ) ? $rule['targets'] : explode( ',', (string) $rule['targets'] );
				$targets     = array_values( array_filter( array_map( array( 'Ajsb_Contact_Form_Security', 'sanitize_key_name' ), $raw_targets ) ) );
			}
			$operator           = isset( $rule['operator'] ) ? (string) $rule['operator'] : 'equals';
			$action             = isset( $rule['action'] ) ? (string) $rule['action'] : 'show';
			$clean_conditions[] = array(
				'field'    => Ajsb_Contact_Form_Security::sanitize_key_name( $rule['field'] ),
				'operator' => in_array( $operator, array( 'equals', 'not_equals', 'contains', 'empty', 'not_empty', 'greater', 'less' ), true ) ? $operator : 'equals',
				'value'    => isset( $rule['value'] ) ? sanitize_text_field( $rule['value'] ) : '',
				'action'   => in_array( $action, array( 'show', 'hide', 'require' ), true ) ? $action : 'show',
				'targets'  => $targets,
			);
		}
		$config['conditions'] = $clean_conditions;

		$clean_steps = array();
		foreach ( $config['steps'] as $step ) {
			if ( ! is_array( $step ) || empty( $step['title'] ) ) {
				continue;
			}
			$step_fields = array();
			if ( isset( $step['fields'] ) ) {
				$raw_fields  = is_array( $step['fields'] ) ? $step['fields'] : explode( ',', (string) $step['fields'] );
				$step_fields = array_values( array_filter( array_map( array( 'Ajsb_Contact_Form_Security', 'sanitize_key_name' ), $raw_fields ) ) );
			}
			$clean_steps[] = array(
				'title'       => sanitize_text_field( $step['title'] ),
				'description' => isset( $step['description'] ) ? sanitize_textarea_field( $step['description'] ) : '',
				'fields'      => $step_fields,
			);
		}
		$config['steps'] = $clean_steps;

		$raw_layout      = is_array( $config['layout'] ) ? $config['layout'] : array();
		$clean_rows      = array();
		$raw_layout_rows = isset( $raw_layout['rows'] ) && is_array( $raw_layout['rows'] ) ? $raw_layout['rows'] : array();

		foreach ( array_slice( $raw_layout_rows, 0, 50 ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$columns       = isset( $row['columns'] ) ? max( 1, min( 4, absint( $row['columns'] ) ) ) : 1;
			$fields        = isset( $row['fields'] ) && is_array( $row['fields'] ) ? array_values( $row['fields'] ) : array();
			$clean_columns = array();

			for ( $index = 0; $index < $columns; $index++ ) {
				$names           = isset( $fields[ $index ] ) ? (array) $fields[ $index ] : array();
				$clean_columns[] = array_values(
					array_unique(
						array_filter(
							array_map( array( 'Ajsb_Contact_Form_Security', 'sanitize_key_name' ), $names )
						)
					)
				);
			}

			$clean_rows[] = array(
				'columns' => $columns,
				'fields'  => $clean_columns,
			);
		}

		$config['layout'] = array(
			'enabled' => ajsb_contact_form_bool( ajsb_contact_form_get( $raw_layout, 'enabled', 0 ) ) ? 1 : 0,
			'rows'    => $clean_rows,
		);

		$clean_hooks = array();
		foreach ( $config['webhooks'] as $hook ) {
			if ( ! is_array( $hook ) || empty( $hook['url'] ) ) {
				continue;
			}
			$clean_hooks[] = array(
				'url'    => esc_url_raw( $hook['url'] ),
				'secret' => isset( $hook['secret'] ) ? sanitize_text_field( $hook['secret'] ) : '',
				'event'  => isset( $hook['event'] ) && 'validation_failed' === $hook['event'] ? 'validation_failed' : 'success',
			);
		}
		$config['webhooks'] = $clean_hooks;

		return apply_filters( 'ajsb_contact_form_sanitize_form', $config, $config );
	}

	/**
	 * Keep form tags readable while filtering any embedded HTML through wp_kses_post().
	 *
	 * @param string $tags Unslashed tag markup.
	 * @return string
	 */
	private static function sanitize_form_tags( $tags ) {
		$tags = is_string( $tags ) ? $tags : '';
		return trim( wp_kses_post( $tags ) );
	}
}
