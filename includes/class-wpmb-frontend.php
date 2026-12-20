<?php
/**
 * Front-end assets and the data for the thank-you / member panel.
 */

defined( 'ABSPATH' ) || exit;

class WPMB_Frontend {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'elementor/frontend/widget/before_render', array( __CLASS__, 'mark_form' ) );
		add_shortcode( 'wp_pro_member_welcome', array( __CLASS__, 'welcome_shortcode' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widget' ) );
	}

	public static function enqueue() {
		wp_enqueue_style( 'wp-pro-member', WPMB_URL . 'assets/wppm.css', array(), WPMB_VERSION );
		wp_enqueue_script( 'wp-pro-member', WPMB_URL . 'assets/wppm.js', array( 'jquery' ), WPMB_VERSION, true );

		$s    = WPMB_Settings::all();
		$data = array();
		if ( self::is_editor_preview() ) {
			$preview = self::panel_data( null, true );
			if ( empty( $preview['hasCode'] ) ) {
				// No code saved yet: show sample values so the panel can still be styled.
				$preview = array_merge(
					$preview,
					array(
						'codeLabel'    => WPMB_Settings::get( 'code_label' ),
						'code'         => 'MEMBER',
						'bookText'     => WPMB_Settings::get( 'book_text' ),
						'bookSubtext'  => WPMB_Settings::get( 'book_subtext' ),
						'bookUrl'      => '#',
						'bookTarget'   => '_self',
						'codeNote'     => wp_kses_post( WPMB_Settings::replace( WPMB_Settings::get( 'code_note' ) ) ),
						'memberButton' => WPMB_Settings::get( 'member_button' ),
					)
				);
			}
			$preview['hasCode'] = true;
			$data['preview']    = $preview;
			$data['hideDefault'] = '.elementor-widget-heading, .elementor-widget-text-editor';
		}
		wp_localize_script(
			'wp-pro-member',
			'WPMB',
			array(
				'rest'         => esc_url_raw( rest_url( 'wppm/v1/member' ) ),
				'lang'         => WPMB_Settings::current_lang(),
				'hasOffer'     => WPMB_Settings::has_code(),
				'memberButton' => WPMB_Settings::get( 'member_button' ),
				'mode'         => $s['session_mode'],
				'hours'        => (int) $s['session_hours'],
				'key'          => 'wppm_member',
				'cookiePath'   => COOKIEPATH ? COOKIEPATH : '/',
				'version'      => WPMB_Token::version(),
				'promoSelector' => (string) $s['promo_selector'],
				'promoParam'   => (string) $s['promo_param'],
				'welcomeFallback' => WPMB_Settings::get( 'welcome_fallback' ),
				'google'       => WPMB_Google::enabled() ? WPMB_Google::script_data() : null,
				'editMode'     => self::is_editor_preview(),
			) + $data
		);
	}

	/**
	 * [wp_pro_member_welcome text="Welcome, {guest_name}" fallback="Valued Guest" icon="fas fa-user-circle" link=""]
	 * Shows only to members (filled in by the browser, so it works with page caching).
	 */
	public static function welcome_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'text'     => WPMB_Settings::get( 'welcome_text' ),
				'fallback' => WPMB_Settings::get( 'welcome_fallback' ),
				'icon'     => 'far fa-user-circle',
				'link'     => '',
				'class'    => '',
			),
			$atts,
			'wp_pro_member_welcome'
		);
		$icon = '';
		if ( '' !== $atts['icon'] ) {
			if ( wp_style_is( 'font-awesome', 'registered' ) ) {
				wp_enqueue_style( 'font-awesome' );
			} elseif ( wp_style_is( 'elementor-icons-fa-regular', 'registered' ) ) {
				wp_enqueue_style( 'elementor-icons-fa-regular' );
				wp_enqueue_style( 'elementor-icons-fa-solid' );
			}
			$icon = '<span class="wppm-welcome__icon"><i class="' . esc_attr( $atts['icon'] ) . '" aria-hidden="true"></i></span>';
		}
		return self::welcome_markup( $atts['text'], $atts['fallback'], $icon, $atts['link'], $atts['class'], false );
	}

	/** Shared markup for the shortcode and the Elementor widget. */
	public static function welcome_markup( $text, $fallback, $icon_html, $link = '', $class = '', $visible = false ) {
		$tag   = $link ? 'a' : 'span';
		$href  = $link ? ' href="' . esc_url( $link ) . '"' : '';
		$shown = $visible ? str_replace( '{guest_name}', $fallback, $text ) : '';
		return sprintf(
			'<%1$s class="wppm-welcome%2$s"%3$s data-text="%4$s" data-fallback="%5$s">%6$s<span class="wppm-welcome__text">%7$s</span></%1$s>',
			$tag,
			esc_attr( ( $visible ? ' is-visible' : '' ) . ( $class ? ' ' . $class : '' ) ),
			$href,
			esc_attr( $text ),
			esc_attr( $fallback ),
			$icon_html, // Built by the caller from escaped parts / Elementor's icon renderer.
			esc_html( $shown )
		);
	}

	public static function register_widget( $widgets_manager ) {
		require_once WPMB_DIR . 'includes/class-wpmb-welcome-widget.php';
		$widgets_manager->register( new WPMB_Welcome_Widget() );
	}

	private static function is_editor_preview() {
		if ( ! current_user_can( 'edit_posts' ) || ! class_exists( '\\Elementor\\Plugin' ) ) {
			return false;
		}
		$plugin = \Elementor\Plugin::$instance;
		return isset( $plugin->preview ) && $plugin->preview->is_preview_mode();
	}

	/**
	 * Add data-wppm to Elementor Form widgets that use the "WP Pro Member" action,
	 * so the script knows which forms (and which popups) it manages.
	 */
	public static function mark_form( $widget ) {
		if ( 'form' !== $widget->get_name() ) {
			return;
		}
		$settings = $widget->get_settings_for_display();
		$actions  = isset( $settings['submit_actions'] ) ? (array) $settings['submit_actions'] : array();
		if ( ! in_array( WPMB_ACTION, $actions, true ) ) {
			return;
		}
		$hide  = isset( $settings['wppm_hide_selector'] ) ? $settings['wppm_hide_selector'] : '';
		$attrs = array(
			'data-wppm'      => '1',
			'data-wppm-hide' => $hide,
		);
		if ( WPMB_Google::enabled() && ( ! isset( $settings['wppm_google'] ) || 'yes' === $settings['wppm_google'] ) ) {
			$attrs['data-wppm-google'] = ( isset( $settings['wppm_google_position'] ) && 'bottom' === $settings['wppm_google_position'] ) ? 'bottom' : 'top';
			$attrs['data-wppm-form']   = isset( $settings['form_name'] ) ? (string) $settings['form_name'] : '';
		}
		$widget->add_render_attribute( '_wrapper', $attrs );
	}

	/**
	 * Texts and links for the panel. The code itself is only included when $with_code is true
	 * (after a successful subscription or with a valid member token).
	 */
	public static function panel_data( $lang = null, $with_code = false, $name = '' ) {
		$name  = trim( (string) $name );
		$vars  = array( 'guest_name' => esc_html( '' !== $name ? $name : WPMB_Settings::get( 'welcome_fallback', $lang ) ) );
		$data = array(
			'heading'   => wp_specialchars_decode( WPMB_Settings::replace( WPMB_Settings::get( 'heading', $lang ), $vars ), ENT_QUOTES ),
			'message'   => wp_kses_post( WPMB_Settings::replace( WPMB_Settings::get( 'message', $lang ), $vars ) ),
			'guestName' => $name,
			'hasCode'   => false,
			'copied'    => WPMB_Settings::get( 'copied_text', $lang ),
		);
		if ( $with_code && WPMB_Settings::has_code() ) {
			$s                    = WPMB_Settings::all();
			$data['hasCode']      = true;
			$data['codeLabel']    = WPMB_Settings::get( 'code_label', $lang );
			$data['code']         = trim( $s['discount_code'] );
			$data['bookText']     = WPMB_Settings::get( 'book_text', $lang );
			$data['bookSubtext']  = WPMB_Settings::get( 'book_subtext', $lang );
			$data['bookUrl']      = WPMB_Settings::booking_url();
			$data['bookTarget']   = $s['booking_target'];
			$data['codeNote']     = wp_kses_post( WPMB_Settings::replace( WPMB_Settings::get( 'code_note', $lang ), $vars ) );
			$data['memberButton'] = WPMB_Settings::get( 'member_button', $lang );
		}
		return $data;
	}
}
