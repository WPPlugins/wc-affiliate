<?php

namespace WC_Affiliate\Controllers\Admin;

defined( 'ABSPATH' ) || exit;

use WC_Affiliate\Models\User;
use WC_Product;
use WP_Post;
use WP_User;

/**
 * Admin Controller for WC Affiliate Plugin.
 *
 * Handles all admin-specific functionality including menu setup, dashboard widgets,
 * admin notices, and user profile management for affiliates.
 *
 * @since 1.0.0
 */
class Init {

	/**
	 * Plugin metadata and configuration.
	 *
	 * Contains plugin information including version, file paths, server URLs,
	 * and minimum requirements for PHP and WordPress versions.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	public array $plugin;

	/**
	 * Controller constructor
	 *
	 * Automatically calls the init method if it exists
	 */
	public function __construct() {
		$this->register_hooks();
	}

	/**
	 * Register hooks for admin controller.
	 */
	protected function register_hooks() {
		add_filter( 'plugin_action_links_' . WC_AFFILIATE_BASENAME, array( $this, 'plugin_action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 2 );
		add_action( 'admin_init', array( $this, 'maybe_redirect_to_wizard' ) );

		add_action( 'admin_init', array( $this, 'admin_init' ) );
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );
		add_action( 'wc_affiliate_daily', array( $this, 'daily_tasks' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'dashboard_widgets' ) );

		add_filter( 'wp_kses_allowed_html', array( $this, 'allow_extra_html_tags' ) );
		add_filter( 'display_post_states', array( $this, 'add_dashboard_post_state' ), 10, 2 );

		// User profile fields.
		add_action( 'show_user_profile', array( $this, 'show_commission_fields' ) );
		add_action( 'edit_user_profile', array( $this, 'show_commission_fields' ) );
		add_action( 'personal_options_update', array( $this, 'save_commission_fields' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_commission_fields' ) );

		// Product commission fields.
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'show_product_commission_fields' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_commission_fields' ) );
		add_action( 'woocommerce_product_after_variable_attributes', array( $this, 'show_variation_commission_fields' ), 10, 3 );
		add_action( 'woocommerce_save_product_variation', array( $this, 'save_variation_commission_fields' ), 10, 2 );

		// Chatbot.
		add_action( 'admin_footer', array( $this, 'render_chatbot' ) );

		// BFCM upgrade offer admin bar.
		add_action( 'admin_bar_menu', array( $this, 'add_offer_admin_bar_node' ), 100 );
		add_action( 'admin_head', array( $this, 'render_offer_admin_bar_assets' ) );
		add_action( 'wp_ajax_wc_affiliate_dismiss_offer', array( $this, 'dismiss_offer_admin_bar' ) );
	}

	/**
	 * Add custom action links to the plugin listing page.
	 *
	 * @param array $links Existing plugin action links.
	 *
	 * @return array Modified plugin action links.
	 */
	public function plugin_action_links( array $links ): array {
		$new_links = array();

		$new_links['settings'] = sprintf(
			'<a href="%s">%s</a>',
			admin_url( 'admin.php?page=wc-affiliate' ),
			__( 'Settings', 'wc-affiliate' )
		);

		$new_links['setup-wizard'] = sprintf(
			'<a href="%s">%s</a>',
			admin_url( 'admin.php?page=wc-affiliate#/setup-wizard' ),
			__( 'Setup Wizard', 'wc-affiliate' )
		);

		if ( ! wca_has_pro() ) {
			$new_links['documentation'] = sprintf(
				'<a href="%s" target="_blank">%s</a>',
				'https://wcaffiliate.com/docs/',
				__( 'Documentation', 'wc-affiliate' )
			);
		}

		return apply_filters( 'wc_affiliate_plugin_action_links', array_merge( $new_links, $links ) );
	}

	/**
	 * Add custom meta links to the plugin listing page.
	 *
	 * @param array  $plugin_meta Existing plugin meta links.
	 * @param string $plugin_file Plugin file path.
	 *
	 * @return array Modified plugin meta links.
	 */
	public function plugin_row_meta( array $plugin_meta, string $plugin_file ): array {
		if ( WC_AFFILIATE_BASENAME === $plugin_file ) {
			$plugin_meta['help'] = sprintf(
				'<a href="%s" target="_blank">%s</a>',
				'https://help.codexpert.io/',
				__( 'Help', 'wc-affiliate' )
			);
		}

		return apply_filters( 'wc_affiliate_plugin_row_meta', $plugin_meta, $plugin_file );
	}

	/**
	 * Maybe redirect to setup wizard on first activation.
	 *
	 * Handles automatic redirection to the setup wizard when the plugin
	 * is first activated. Guards against bulk activation, non-admin users,
	 * completed/skipped wizard states, and redirect loops.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function maybe_redirect_to_wizard(): void {
		/**
		 * Action hook fired before wizard redirect check.
		 */
		do_action( 'wc_affiliate_maybe_redirect_to_wizard_before' );

		// Bail early if the activation transient is not set.
		if ( ! get_transient( 'wc_affiliate_activation_redirect' ) ) {
			return;
		}

		// Do not redirect during bulk plugin activation — keep the transient alive.
		if ( isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		// Only redirect administrators. Non-admin users leave the transient for the next admin page load.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Consume the transient now that all pre-conditions pass.
		delete_transient( 'wc_affiliate_activation_redirect' );

		// Do not redirect if the wizard has already been completed or skipped.
		if ( ! wca_should_show_setup_wizard() ) {
			do_action( 'wc_affiliate_maybe_redirect_to_wizard_after' );
			return;
		}

		// Avoid redirect loops when already on the WC Affiliate admin page.
		if ( isset( $_GET['page'] ) && 'wc-affiliate' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			do_action( 'wc_affiliate_maybe_redirect_to_wizard_after' );
			return;
		}

		/**
		 * Action hook fired immediately before the wizard redirect.
		 */
		do_action( 'wc_affiliate_wizard_redirect_before' );

		wp_safe_redirect( admin_url( 'admin.php?page=wc-affiliate#/setup-wizard' ) );
		exit;
	}

	/**
	 * Initialize admin functionality.
	 */
	public function admin_init() {
		// Textdomain is loaded on `init` from Common\Init::load_textdomain() so
		// it also covers the front-end, emails and cron/webhook contexts (#513).

		/**
		 * Action hook fired after admin initialization.
		 */
		do_action( 'wc_affiliate_admin_init_after' );
	}

	/**
	 * Setup dashboard widgets.
	 */
	public function dashboard_widgets() {
		/**
		 * Action hook fired before dashboard widgets setup.
		 */
		do_action( 'wc_affiliate_dashboard_widgets_before' );

		// Move widget to top.
		global $wp_meta_boxes;
		if ( isset( $wp_meta_boxes['dashboard']['normal']['core']['wc-affiliate-overview'] ) ) {
			$widget = $wp_meta_boxes['dashboard']['normal']['core']['wc-affiliate-overview'];
			unset( $wp_meta_boxes['dashboard']['normal']['core']['wc-affiliate-overview'] );
			$wp_meta_boxes['dashboard']['normal']['core'] = array_merge( // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				array( 'wc-affiliate-overview' => $widget ),
				$wp_meta_boxes['dashboard']['normal']['core']
			);
		}

		/**
		 * Action hook fired after dashboard widgets setup.
		 */
		do_action( 'wc_affiliate_dashboard_widgets_after' );
	}

	/**
	 * Render dashboard widget content for affiliate statistics.
	 */
	public function dashboard_widget_callback() {
		$posts = get_option( 'wc-affiliate-docs-json', array() );
		$utm   = array(
			'utm_source'   => 'dashboard',
			'utm_medium'   => 'metabox',
			'utm_campaign' => 'blog-post',
		);

		if ( count( $posts ) > 0 ) {
			$posts = array_slice( $posts, 0, 5 );
			echo '<ul id="wc-affiliate-posts-wrapper">';

			foreach ( $posts as $post ) {
				$post_link = add_query_arg( $utm, $post['link'] );
				$title     = sanitize_text_field( $post['title']['rendered'] );
				$content   = wpautop( wp_trim_words( sanitize_text_field( $post['content']['rendered'] ), 10 ) );

				printf(
					'<li><a href="%s" target="_blank"><span class="dashicons dashicons-external"></span> %s</a>%s</li>',
					esc_url( $post_link ),
					esc_html( $title ),
					wp_kses_post( $content )
				);
			}

			echo '</ul>';
		}

		// Footer links.
		$links = apply_filters(
			'wc-affiliate-overview_links',
			array(
				'products' => array(
					'url'    => add_query_arg( $utm, 'https://codexpert.io/products/' ),
					'label'  => __( 'Products', 'wc-affiliate' ),
					'target' => '_blank',
				),
				'hire'     => array(
					'url'    => add_query_arg( $utm, 'https://codexpert.io/hire/' ),
					'label'  => __( 'Hire Us', 'wc-affiliate' ),
					'target' => '_blank',
				),
			)
		);

		$footer_links = array();
		foreach ( $links as $link ) {
			$icon           = ( '_blank' === $link['target'] ) ? '<span class="dashicons dashicons-external"></span>' : '';
			$footer_links[] = sprintf(
				'<a href="%s" target="%s">%s%s</a>',
				esc_url( $link['url'] ),
				esc_attr( $link['target'] ),
				esc_html( $link['label'] ),
				$icon
			);
		}

		if ( ! empty( $footer_links ) ) {
			echo '<p class="community-events-footer">' . implode( ' | ', $footer_links ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Display admin notices for affiliate-related messages.
	 */
	public function admin_notices() {
		/**
		 * Action hook fired before admin notices display.
		 */
		do_action( 'wc_affiliate_admin_notices_before' );

		if ( get_transient( 'wc_affiliate_activation_redirect' ) ) {
			return;
		}

		// Check if required platform is installed and activated.
		$platform = wca_get_platform();

		if ( 'easycommerce' === $platform ) {
			$required_plugin = 'easycommerce/easycommerce.php';
			$platform_name   = 'Easycommerce';
		} else {
			$required_plugin = 'woocommerce/woocommerce.php';
			$platform_name   = 'WooCommerce';
		}

		// With no store plugin active there is nothing to activate yet, so the wizard offers the choice.
		if ( empty( wca_get_active_platforms() ) ) {
			printf(
				'<div class="notice notice-error wc-affiliate-platform-notice" style="display: flex; justify-content: space-around; align-items: center; width: auto; padding: 4px 5px;"><p style="width: 100%%;margin:0;">%1$s</p> <a href="%2$s" style="min-width: 230px; text-align: center;" class="button button-primary">%3$s</a></div>',
				esc_html__( 'Please install and activate at least one ecommerce plugin (WooCommerce or EasyCommerce) to use WC Affiliate.', 'wc-affiliate' ),
				esc_url( admin_url( 'admin.php?page=wc-affiliate#/setup-wizard' ) ),
				esc_html__( 'Install Ecommerce Plugin', 'wc-affiliate' )
			);
		} elseif ( ! is_plugin_active( $required_plugin ) ) {
			$class   = 'notice notice-error wc-affiliate-platform-notice';
			$message = sprintf(
			/* translators: 1: Platform name 2: Platform name */
				__( 'The selected platform %1$s is not installed or activated. Please install and activate %2$s to use WC Affiliate.', 'wc-affiliate' ),
				$platform_name,
				$platform_name
			);

			$all_plugins = get_plugins();
			$installed   = isset( $all_plugins[ $required_plugin ] );

			if ( $installed ) {
				// Plugin is installed but not activated.
				$action_text = sprintf(
				/* translators: %s: Plugin name */
					__( 'Activate %s', 'wc-affiliate' ),
					$platform_name
				);
			} else {
				$action_text = sprintf(
				/* translators: %s: Plugin name */
					__( 'Install and Activate %s', 'wc-affiliate' ),
					$platform_name
				);
			}

			printf(
				'<div class="%1$s" style="display: flex; justify-content: space-around; align-items: center; width: auto; padding: 4px 5px;"><p style="width: 100%%;margin:0;">%2$s</p> <a href="#" style="min-width: 230px; text-align: center;" class="resolve-dependency button button-primary">%3$s</a></div>',
				esc_attr( $class ),
				esc_html( $message ),
				esc_html( $action_text )
			);
		}

		$screen = get_current_screen();
		if ( $screen && 'product' === $screen->post_type && isset( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$product_id      = (int) $_GET['post']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$commission_warn = get_transient( 'wca_fixed_commission_warning_' . $product_id );
			if ( $commission_warn ) {
				printf(
					'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
					wp_kses_post( $commission_warn )
				);
				delete_transient( 'wca_fixed_commission_warning_' . $product_id );
			}
		}

		/**
		 * Action hook fired after admin notices display.
		 */
		do_action( 'wc_affiliate_admin_notices_after' );
	}

	/**
	 * Synchronizes documentation from the help site daily.
	 *
	 * Fetches documentation data from a specified remote API endpoint
	 * and updates the associated WordPress option if the data retrieval
	 * is successful and free of errors.
	 *
	 * @return void
	 */
	public function daily_tasks() {
		// Sync docs from help site daily.
		if ( defined( 'WC_AFFILIATE_DOC_ID' ) ) {
			$docs_data = wp_remote_get( 'https://help.codexpert.io/wp-json/wp/v2/docs/?parent=' . WC_AFFILIATE_DOC_ID . '&per_page=20' );
			if ( ! is_wp_error( $docs_data ) ) {
				update_option( 'wc-affiliate-docs-json', json_decode( $docs_data['body'], true ) );
			}
		}
	}

	/**
	 * Allow additional HTML tags in post content for affiliate shortcodes.
	 *
	 * @param array $tags Existing allowed HTML tags.
	 *
	 * @return array Modified allowed HTML tags.
	 */
	public function allow_extra_html_tags( array $tags ): array {
		$additional_tags = array(
			'option' => array(
				'value'    => true,
				'selected' => true,
			),
			'script' => array(
				'src'  => true,
				'type' => true,
			),
			'form'   => array(
				'action' => true,
				'method' => true,
				'class'  => true,
				'id'     => true,
			),
			'input'  => array(
				'id'          => true,
				'class'       => true,
				'type'        => true,
				'name'        => true,
				'value'       => true,
				'required'    => true,
				'placeholder' => true,
			),
			'button' => array(
				'type'          => true,
				'class'         => true,
				'id'            => true,
				'data-params'   => true,
				'data-headings' => true,
				'data-name'     => true,
				'disabled'      => true,
				'data-action'   => true,
				'data-id'       => true,
			),
			'select' => array(
				'name'     => true,
				'id'       => true,
				'class'    => true,
				'multiple' => true,
			),
			'table'  => array(
				'class' => true,
				'id'    => true,
			),
			'style'  => array(
				'type' => true,
			),
		);

		return apply_filters( 'wc_affiliate_allowed_html_tags', array_merge_recursive( $tags, $additional_tags ) );
	}

	/**
	 * Show commission fields on user profile page.
	 *
	 * @param WP_User $user User object.
	 */
	public function show_commission_fields( WP_User $user ) {
		// Status and commission are admin-only; affiliates must not see or set them.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		echo wp_kses_post( wca_get_template( 'commission-fields', 'views/admin/user', array( 'user' => $user ) ) );
	}

	/**
	 * Save commission fields from user profile page.
	 *
	 * @param int $user_id User ID.
	 */
	public function save_commission_fields( int $user_id ) {
		/**
		 * Action hook fired before saving commission fields.
		 *
		 * @param int $user_id User ID.
		 */
		do_action( 'wc_affiliate_save_commission_fields_before', $user_id );

		// Only admins may change affiliate status or commission; personal_options_update
		// also fires when affiliates save their own profile.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Verify nonce for security.
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'update-user_' . $user_id ) ) {
			return;
		}

		$user_model = new User( $user_id );

		if ( isset( $_POST['_wc_affiliate_status'] ) ) {
			$status = sanitize_text_field( wp_unslash( $_POST['_wc_affiliate_status'] ) );
			if ( 'active' === $status ) {
				$user_model->update_meta( '_wc_affiliate_status', $status );
				$user_model->update_meta( '_wc_affiliate_time_applied', time() );
			} else {
				$user_model->update_meta( '_wc_affiliate_status', $status );
			}
		}

		if ( isset( $_POST['commission_type'] ) ) {
			$user_model->update_meta( 'commission_type', sanitize_text_field( wp_unslash( $_POST['commission_type'] ) ) );
		}

		if ( isset( $_POST['commission_amount'] ) ) {
			$user_model->update_meta( 'commission_amount', sanitize_text_field( wp_unslash( $_POST['commission_amount'] ) ) );
		}

		/**
		 * Action hook fired after saving commission fields.
		 *
		 * @param int $user_id User ID.
		 */
		do_action( 'wc_affiliate_save_commission_fields_after', $user_id );
	}

	/**
	 * Display commission fields in WooCommerce product edit page.
	 */
	public function show_product_commission_fields() {
		$product = wc_get_product( get_the_ID() );

		if ( wca_get_commission_base() !== 'product_price' ) {
			return;
		}

		// Simple products and simple subscriptions (WooCommerce Subscriptions) share
		// the general product-data tab, so both can carry a per-product commission.
		if ( ! $product->is_type( wca_product_commission_supported_types( $product ) ) ) {
			return;
		}

		echo wca_get_template( 'commission-fields', 'views/admin/product', array( 'product' => $product ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Save commission fields for WooCommerce products.
	 *
	 * @param int $post_id Product post ID.
	 */
	public function save_product_commission_fields( int $post_id ) {
		/**
		 * Action hook fired before saving product commission fields.
		 *
		 * @param int $post_id Product post ID.
		 */
		do_action( 'wc_affiliate_save_product_commission_fields_before', $post_id );

		$product = wc_get_product( $post_id );

		if ( ! $product->is_type( wca_product_commission_supported_types( $product ) ) ) {
			return;
		}

		$fields = array(
			'affiliate_commission',
			'commission_type',
			'commission_amount',
			'customer_discount',
			'discount_type',
			'discount_amount',
		);

		foreach ( $fields as $field ) {
			if ( isset( $_POST[ $field ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				$product->update_meta_data( $field, sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			}
		}

		$product->save();

		$saved_type    = $product->get_meta( 'commission_type' );
		$saved_amount  = (float) $product->get_meta( 'commission_amount' );
		$product_price = (float) $product->get_price();

		if ( 'custom' === $product->get_meta( 'affiliate_commission' )
			&& 'fixed' === $saved_type
			&& $product_price > 0
			&& $saved_amount > $product_price
		) {
			set_transient(
				'wca_fixed_commission_warning_' . $post_id,
				sprintf(
					/* translators: 1: commission amount, 2: product price */
					__( 'Fixed commission (%1$s) exceeds the product price (%2$s). Commission will not be processed for this product until the amount is corrected.', 'wc-affiliate' ),
					wc_price( $saved_amount ),
					wc_price( $product_price )
				),
				30
			);
		}

		/**
		 * Action hook fired after saving product commission fields.
		 *
		 * @param int        $post_id Product post ID.
		 * @param WC_Product $product Product object.
		 */
		do_action( 'wc_affiliate_save_product_commission_fields_after', $post_id, $product );
	}

	/**
	 * Display commission fields for WooCommerce product variations.
	 *
	 * @param int    $loop           Variation loop index.
	 * @param array  $variation_data Variation data.
	 * @param object $variation      Variation object.
	 */
	public function show_variation_commission_fields( int $loop, array $variation_data, object $variation ) {
		echo wca_get_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			'variation-commission-fields',
			'views/admin/product',
			array(
				'loop'           => $loop,
				'variation_data' => $variation_data,
				'variation'      => $variation,
			)
		);
	}

	/**
	 * Save commission fields for WooCommerce product variations.
	 *
	 * @param int $variation_id Variation ID.
	 * @param int $loop         Variation loop index.
	 */
	public function save_variation_commission_fields( int $variation_id, $loop ) {
		$variation = wc_get_product( $variation_id );
		$fields    = array(
			'affiliate_commission',
			'commission_type',
			'commission_amount',
			'customer_discount',
			'discount_type',
			'discount_amount',
		);

		foreach ( $fields as $field ) {
			if ( isset( $_POST[ $field ][ $loop ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				$variation->update_meta_data( $field, sanitize_text_field( wp_unslash( $_POST[ $field ][ $loop ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			}
		}

		$variation->save();
	}

	/**
	 * Render the HelpWP Luna chatbot on the plugin's admin page.
	 */
	public function render_chatbot(): void {
		$screen = get_current_screen();
		if ( ! $screen || strpos( $screen->id, 'wc-affiliate' ) === false ) {
			return;
		}
		?>
		<script src="https://helpwp.dev/cdn/chat.min.js"
			data-site-key="89bbb2c6daa4d39883d162b2983fb26a"
			data-agent-name="Luna"
			data-agent-avatar="https://helpwp.dev/cdn/luna.webp"
			data-welcome-message="Hi! I'm Luna, your AI assistant. Ask me anything about WC Affiliate."
			data-formatted="false"
			data-primary-color="#8523f5"
			data-branding="off"
			defer>
		</script>
		<?php
	}

	/**
	 * User meta key recording that the current campaign's offer bar was dismissed.
	 *
	 * Each campaign gets its own key, so dismissing one offer does not silently
	 * hide every future one. Bump this when the campaign changes.
	 */
	protected const OFFER_DISMISSED_META = 'wca_bfcm_offer_dismissed';

	/**
	 * Whether the BFCM upgrade offer should be shown to the current user.
	 *
	 * Hidden when Pro is active, when the user lacks the plugin capability, or
	 * once the user has dismissed it (persisted in user meta, so it never
	 * reappears for that user).
	 *
	 * @return bool True when the offer bar should render.
	 */
	protected function should_show_offer(): bool {
		$capability = apply_filters( 'wc_affiliate_menu_capability', 'manage_options' );

		if ( ! is_user_logged_in() || ! current_user_can( $capability ) ) {
			return false;
		}

		if ( wca_is_pro_activated() ) {
			return false;
		}

		if ( ! wca_is_promo_active() ) {
			return false;
		}

		if ( get_user_meta( get_current_user_id(), self::OFFER_DISMISSED_META, true ) ) {
			return false;
		}

		return (bool) apply_filters( 'wc_affiliate_show_offer_admin_bar', true );
	}

	/**
	 * Add the BFCM upgrade offer node to the admin bar.
	 *
	 * @param \WP_Admin_Bar $wp_admin_bar The admin bar instance.
	 *
	 * @return void
	 */
	public function add_offer_admin_bar_node( $wp_admin_bar ): void {
		if ( ! $this->should_show_offer() ) {
			return;
		}

		$upgrade_url = 'https://wcaffiliate.com/pricing?utm_source=wc-affiliate-free&utm_medium=plugin&utm_campaign=bfcm2026&utm_content=admin-bar';

		$title = sprintf(
			'<span class="wca-offer-text">%1$s</span><span class="wca-offer-dismiss" role="button" tabindex="0" aria-label="%2$s" title="%2$s">&times;</span>',
			esc_html__( 'WC Affiliate: BFCM - Up to 70% OFF', 'wc-affiliate' ),
			esc_attr__( 'Dismiss', 'wc-affiliate' )
		);

		$wp_admin_bar->add_node(
			array(
				'id'    => 'wc-affiliate-offer',
				'title' => $title,
				'href'  => $upgrade_url,
				'meta'  => array(
					'class'  => 'wca-offer-node',
					'target' => '_blank',
				),
			)
		);
	}

	/**
	 * Inline CSS/JS for the offer admin-bar node: orange styling and dismiss
	 * handling (persists the dismissal via admin-ajax so it never returns).
	 *
	 * @return void
	 */
	public function render_offer_admin_bar_assets(): void {
		if ( ! $this->should_show_offer() ) {
			return;
		}

		$nonce = wp_create_nonce( 'wc_affiliate_dismiss_offer' );
		?>
		<style>
			#wpadminbar #wp-admin-bar-wc-affiliate-offer > .ab-item,
			#wpadminbar #wp-admin-bar-wc-affiliate-offer .ab-item *  {
				background: #fa9624;
				color: #0b0b0f !important;
				font-weight: 700 !important;
			}
			#wpadminbar #wp-admin-bar-wc-affiliate-offer .wca-offer-dismiss {
				margin-left: 8px;
				font-size: 16px;
				line-height: 1;
				opacity: 0.85;
				cursor: pointer;
			}
			#wpadminbar #wp-admin-bar-wc-affiliate-offer .wca-offer-dismiss:hover {
				opacity: 1;
			}
		</style>
		<script>
			( function() {
				document.addEventListener( 'click', function( e ) {
					var btn = e.target.closest( '#wp-admin-bar-wc-affiliate-offer .wca-offer-dismiss' );
					if ( ! btn ) {
						return;
					}
					e.preventDefault();
					e.stopPropagation();

					var node = document.getElementById( 'wp-admin-bar-wc-affiliate-offer' );
					if ( node ) {
						node.parentNode.removeChild( node );
					}

					var body = new URLSearchParams();
					body.append( 'action', 'wc_affiliate_dismiss_offer' );
					body.append( 'nonce', '<?php echo esc_js( $nonce ); ?>' );

					window.fetch( '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
						method: 'POST',
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
						body: body.toString(),
					} );
				}, true );
			} )();
		</script>
		<?php
	}

	/**
	 * AJAX handler: persist dismissal of the BFCM offer for the current user.
	 *
	 * @return void
	 */
	public function dismiss_offer_admin_bar(): void {
		check_ajax_referer( 'wc_affiliate_dismiss_offer', 'nonce' );

		$capability = apply_filters( 'wc_affiliate_menu_capability', 'manage_options' );

		if ( ! current_user_can( $capability ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'wc-affiliate' ) ), 403 );
		}

		update_user_meta( get_current_user_id(), self::OFFER_DISMISSED_META, 1 );

		wp_send_json_success();
	}

	/**
	 * Add post state for affiliate dashboard page.
	 *
	 * @param array $post_states Existing post states.
	 * @param mixed $post        Post object.
	 *
	 * @return array Modified post states.
	 */
	public function add_dashboard_post_state( array $post_states, $post ): array {
		$dashboard_page_id = (int) wca_get_dashboard( 'id' );

		if ( $post instanceof WP_Post && 'page' === $post->post_type && $post->ID === $dashboard_page_id ) {
			$post_states['wc_affiliate_dashboard'] = __( 'My Affiliate Dashboard', 'wc-affiliate' );
		}

		return apply_filters( 'wc_affiliate_dashboard_post_states', $post_states, $post );
	}
}
