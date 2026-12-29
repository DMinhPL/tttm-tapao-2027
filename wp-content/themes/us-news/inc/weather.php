<?php
/**
 * Topbar weather: current conditions at the Centre from Open-Meteo
 * (https://open-meteo.com, free, no API key; data CC BY 4.0).
 *
 * - The server asks for a fixed coordinate (Customize > Thời tiết); nothing
 *   about visitors is sent.
 * - Result cached 30 minutes for the whole site (one request per half hour,
 *   whatever the traffic). A failed request backs off for 10 minutes.
 * - If the API is unavailable, the last good reading is used while it is
 *   less than 6 hours old; otherwise only the place name is shown. A made-up
 *   temperature is never shown.
 *
 * @package us-news
 */

defined( 'ABSPATH' ) || exit;

const USNEWS_WEATHER_TTL      = 30 * MINUTE_IN_SECONDS;
const USNEWS_WEATHER_BACKOFF  = 10 * MINUTE_IN_SECONDS;
const USNEWS_WEATHER_MAX_AGE  = 6 * HOUR_IN_SECONDS;
const USNEWS_WEATHER_DEFAULTS = array(
	'show'  => true,
	'label' => 'Tánh Linh, Bình Thuận',
	'lat'   => '11.10',
	'lon'   => '107.69',
);

/**
 * Settings (Customize), with defaults.
 *
 * @return array{show:bool,label:string,lat:float,lon:float}
 */
function usnews_weather_settings() {
	$d = USNEWS_WEATHER_DEFAULTS;
	return array(
		'show'  => (bool) get_theme_mod( 'usnews_weather_show', $d['show'] ),
		'label' => (string) get_theme_mod( 'usnews_weather_label', $d['label'] ),
		'lat'   => (float) get_theme_mod( 'usnews_weather_lat', $d['lat'] ),
		'lon'   => (float) get_theme_mod( 'usnews_weather_lon', $d['lon'] ),
	);
}

/**
 * Vietnamese description + icon for a WMO weather code.
 *
 * @param int  $code   WMO code (Open-Meteo weather_code).
 * @param bool $is_day Daytime.
 * @return array{0:string,1:string} Label, icon name.
 */
function usnews_weather_describe( $code, $is_day ) {
	$code = (int) $code;
	if ( 0 === $code ) {
		return array( 'Trời quang', $is_day ? 'sun' : 'moon' );
	}
	if ( in_array( $code, array( 1, 2 ), true ) ) {
		return array( 1 === $code ? 'Ít mây' : 'Có mây', $is_day ? 'cloud-sun' : 'cloud' );
	}
	if ( 3 === $code ) {
		return array( 'Nhiều mây', 'cloud' );
	}
	if ( in_array( $code, array( 45, 48 ), true ) ) {
		return array( 'Sương mù', 'fog' );
	}
	if ( $code >= 51 && $code <= 57 ) {
		return array( 'Mưa phùn', 'rain' );
	}
	if ( $code >= 61 && $code <= 67 ) {
		return array( $code >= 65 ? 'Mưa to' : 'Mưa', 'rain' );
	}
	if ( $code >= 80 && $code <= 82 ) {
		return array( 82 === $code ? 'Mưa rào mạnh' : 'Mưa rào', 'rain' );
	}
	if ( $code >= 95 ) {
		return array( 'Giông', 'storm' );
	}
	return array( 'Có mây', 'cloud' ); // Snow codes etc. do not occur here.
}

/**
 * Cache key for the configured coordinate.
 *
 * @param array $s Settings.
 * @return string
 */
function usnews_weather_key( $s ) {
	return 'usnews_weather_' . md5( round( $s['lat'], 3 ) . ',' . round( $s['lon'], 3 ) );
}

/**
 * Fetch current conditions from Open-Meteo.
 *
 * @param float $lat Latitude.
 * @param float $lon Longitude.
 * @return array|null {temp, code, is_day, time} or null on failure.
 */
function usnews_weather_fetch( $lat, $lon ) {
	$url = add_query_arg(
		array(
			'latitude'  => round( $lat, 4 ),
			'longitude' => round( $lon, 4 ),
			'current'   => 'temperature_2m,weather_code,is_day',
			'timezone'  => 'Asia/Bangkok',
		),
		'https://api.open-meteo.com/v1/forecast'
	);
	$res = wp_remote_get(
		$url,
		array(
			'timeout'    => 3,
			'user-agent' => 'WordPress theme us-news',
		)
	);
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return null;
	}
	$data = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( ! isset( $data['current']['temperature_2m'], $data['current']['weather_code'] ) || ! is_numeric( $data['current']['temperature_2m'] ) ) {
		return null;
	}
	return array(
		'temp'   => (float) $data['current']['temperature_2m'],
		'code'   => (int) $data['current']['weather_code'],
		'is_day' => ! empty( $data['current']['is_day'] ),
		'time'   => time(),
	);
}

/**
 * Current reading for the configured place (cached), or null.
 *
 * @return array|null
 */
function usnews_weather_current() {
	$s   = usnews_weather_settings();
	$key = usnews_weather_key( $s );

	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	// Not cached: fetch unless a recent attempt failed or another request is fetching.
	if ( ! get_transient( $key . '_wait' ) ) {
		set_transient( $key . '_wait', 1, USNEWS_WEATHER_BACKOFF ); // Lock + failure back-off.
		$fresh = usnews_weather_fetch( $s['lat'], $s['lon'] );
		if ( $fresh ) {
			set_transient( $key, $fresh, USNEWS_WEATHER_TTL );
			update_option( $key . '_last', $fresh, false );
			delete_transient( $key . '_wait' );
			return $fresh;
		}
	}

	// Fall back to the last good reading while it is recent enough.
	$last = get_option( $key . '_last' );
	return is_array( $last ) && time() - (int) $last['time'] < USNEWS_WEATHER_MAX_AGE ? $last : null;
}

/**
 * Topbar weather item. Prints nothing when switched off.
 */
function usnews_weather_topbar() {
	$s = usnews_weather_settings();
	if ( ! $s['show'] ) {
		return;
	}
	$w     = usnews_weather_current();
	$label = '' !== trim( $s['label'] ) ? $s['label'] : USNEWS_WEATHER_DEFAULTS['label'];

	if ( ! $w ) {
		printf( '<span class="topbar__item topbar__weather">%s%s</span>', usnews_icon( 'pin' ), esc_html( $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- icon is static SVG.
		return;
	}

	[ $desc, $icon ] = usnews_weather_describe( $w['code'], $w['is_day'] );
	$temp            = (int) round( $w['temp'] );
	$title           = sprintf( '%s: %s, %d°C · cập nhật %s · Nguồn: Open-Meteo', $label, $desc, $temp, wp_date( 'H:i', $w['time'] ) );
	printf(
		'<span class="topbar__item topbar__weather" title="%1$s">%2$s%3$s <span class="topbar__weather-desc">· %4$s</span> <strong>%5$d&deg;C</strong></span>',
		esc_attr( $title ),
		usnews_icon( $icon ), // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG.
		esc_html( $label ),
		esc_html( $desc ),
		(int) $temp
	);
}

/**
 * Customize > Thời tiết.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 */
function usnews_weather_customize( $wp_customize ) {
	$d = USNEWS_WEATHER_DEFAULTS;
	$wp_customize->add_section(
		'usnews_weather',
		array(
			'title'       => 'Thời tiết (thanh trên cùng)',
			'description' => 'Thời tiết hiện tại lấy từ Open-Meteo theo tọa độ bên dưới, cập nhật mỗi 30 phút. Mặc định là khu vực TTTM Tàpao.',
			'priority'    => 35,
		)
	);

	$wp_customize->add_setting( 'usnews_weather_show', array( 'default' => $d['show'], 'sanitize_callback' => 'wp_validate_boolean' ) );
	$wp_customize->add_control( 'usnews_weather_show', array( 'section' => 'usnews_weather', 'type' => 'checkbox', 'label' => 'Hiển thị thời tiết' ) );

	$wp_customize->add_setting( 'usnews_weather_label', array( 'default' => $d['label'], 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'usnews_weather_label', array( 'section' => 'usnews_weather', 'type' => 'text', 'label' => 'Tên địa điểm hiển thị' ) );

	$coord = static function ( $min, $max ) {
		return static function ( $v, $setting ) use ( $min, $max ) {
			$v = str_replace( ',', '.', trim( (string) $v ) );
			return is_numeric( $v ) && (float) $v >= $min && (float) $v <= $max ? (string) round( (float) $v, 4 ) : $setting->default;
		};
	};
	$wp_customize->add_setting( 'usnews_weather_lat', array( 'default' => $d['lat'], 'sanitize_callback' => $coord( -90, 90 ) ) );
	$wp_customize->add_control( 'usnews_weather_lat', array( 'section' => 'usnews_weather', 'type' => 'text', 'label' => 'Vĩ độ (latitude)', 'description' => 'Ví dụ: 11.10' ) );

	$wp_customize->add_setting( 'usnews_weather_lon', array( 'default' => $d['lon'], 'sanitize_callback' => $coord( -180, 180 ) ) );
	$wp_customize->add_control( 'usnews_weather_lon', array( 'section' => 'usnews_weather', 'type' => 'text', 'label' => 'Kinh độ (longitude)', 'description' => 'Ví dụ: 107.69' ) );
}
add_action( 'customize_register', 'usnews_weather_customize' );
