<?php
/*
Plugin Name: تقویم ایران (شمسی، میلادی، قمری)
Description: تقویم شمسی AJAX با نمایش اختیاری تاریخ میلادی، قمری، مناسبت‌ها، فونت قابل تنظیم و اعداد فارسی
Version: 1.4
Author: plv
Author URI: https://aryanplv.ir
Text Domain: iran-ajax-calendar
*/

if (!defined('ABSPATH')) {
	exit;
}

/* ==================================================
   🔧 تنظیمات افزونه
================================================== */

add_action('admin_menu', 'iran_calendar_add_admin_menu');
add_action('admin_init', 'iran_calendar_register_settings');

function iran_calendar_add_admin_menu() {
	add_options_page(
		'تنظیمات تقویم ایران',
		'تقویم ایران',
		'manage_options',
		'iran-ajax-calendar',
		'iran_calendar_settings_page'
	);
}

function iran_calendar_register_settings() {

	register_setting(
		'iran_calendar_settings',
		'iran_calendar_options',
		[
			'sanitize_callback' => 'iran_calendar_sanitize_options',
		]
	);

	add_settings_section(
		'iran_calendar_main',
		'تنظیمات اصلی',
		'__return_false',
		'iran-ajax-calendar'
	);

	$checkboxes = [
		'show_gregorian'      => 'نمایش تاریخ میلادی',
		'show_hijri'          => 'نمایش تاریخ قمری',
		'show_events'         => 'نمایش مناسبت‌ها',
		'fa_digits_jalali'    => 'اعداد فارسی برای تاریخ شمسی',
		'fa_digits_gregorian' => 'اعداد فارسی برای تاریخ میلادی',
		'fa_digits_hijri'     => 'اعداد فارسی برای تاریخ قمری',
	];

	foreach ($checkboxes as $key => $label) {
		add_settings_field(
			$key,
			$label,
			function () use ($key) {
				$opt = iran_calendar_get_options();

				echo '<label>';
				echo '<input type="checkbox" value="1" name="iran_calendar_options[' . esc_attr($key) . ']" ' . checked(1, $opt[$key] ?? 0, false) . '>';
				echo ' فعال';
				echo '</label>';
			},
			'iran-ajax-calendar',
			'iran_calendar_main'
		);
	}

	add_settings_field(
		'calendar_font',
		'فونت تقویم',
		function () {
			$opt = iran_calendar_get_options();

			$fonts = [
				'inherit'  => 'استفاده از فونت قالب',
				'IRANSans' => 'IRANSans',
				'Vazir'    => 'Vazir',
				'Tahoma'   => 'Tahoma',
			];

			echo '<select name="iran_calendar_options[calendar_font]">';

			foreach ($fonts as $key => $label) {
				echo '<option value="' . esc_attr($key) . '" ' . selected($opt['calendar_font'] ?? 'inherit', $key, false) . '>';
				echo esc_html($label);
				echo '</option>';
			}

			echo '</select>';
		},
		'iran-ajax-calendar',
		'iran_calendar_main'
	);
}

function iran_calendar_default_options() {
	return [
		'show_gregorian'      => 1,
		'show_hijri'          => 1,
		'show_events'         => 1,
		'fa_digits_jalali'    => 1,
		'fa_digits_gregorian' => 0,
		'fa_digits_hijri'     => 1,
		'calendar_font'       => 'inherit',
	];
}

function iran_calendar_get_options() {
	$options = get_option('iran_calendar_options', []);

	return wp_parse_args($options, iran_calendar_default_options());
}

function iran_calendar_sanitize_options($input) {
	$allowed_fonts = ['inherit', 'IRANSans', 'Vazir', 'Tahoma'];

	$font = sanitize_text_field($input['calendar_font'] ?? 'inherit');

	if (!in_array($font, $allowed_fonts, true)) {
		$font = 'inherit';
	}

	return [
		'show_gregorian'      => !empty($input['show_gregorian']) ? 1 : 0,
		'show_hijri'          => !empty($input['show_hijri']) ? 1 : 0,
		'show_events'         => !empty($input['show_events']) ? 1 : 0,
		'fa_digits_jalali'    => !empty($input['fa_digits_jalali']) ? 1 : 0,
		'fa_digits_gregorian' => !empty($input['fa_digits_gregorian']) ? 1 : 0,
		'fa_digits_hijri'     => !empty($input['fa_digits_hijri']) ? 1 : 0,
		'calendar_font'       => $font,
	];
}

function iran_calendar_settings_page() {
	?>
	<div class="wrap">
		<h1>تنظیمات تقویم ایران</h1>

		<form method="post" action="options.php">
			<?php
			settings_fields('iran_calendar_settings');
			do_settings_sections('iran-ajax-calendar');
			submit_button();
			?>
		</form>

		<hr>

		<p>
			برای نمایش تقویم در برگه یا نوشته، از این شورتکد استفاده کنید:
		</p>

		<code>[iran_ajax_calendar]</code>
	</div>
	<?php
}

/* ==================================================
   📅 شورتکد
================================================== */

add_action('init', 'iran_calendar_register_shortcode');

function iran_calendar_register_shortcode() {
	add_shortcode('iran_ajax_calendar', 'iran_ajax_calendar_shortcode');
}

/*
 * برای ویجت‌ها و بعضی قالب‌ها/صفحه‌سازها
 */
add_filter('widget_text', 'do_shortcode');
add_filter('widget_text_content', 'do_shortcode');

function iran_ajax_calendar_shortcode() {

	$opt = iran_calendar_get_options();

	$font = ($opt['calendar_font'] ?? 'inherit') === 'inherit'
		? 'inherit'
		: $opt['calendar_font'] . ', Tahoma, sans-serif';

	wp_enqueue_script('jquery');

	wp_register_script(
		'iran-calendar-script',
		'',
		['jquery'],
		'1.4',
		true
	);

	wp_enqueue_script('iran-calendar-script');

	wp_localize_script(
		'iran-calendar-script',
		'IranCalendarData',
		[
			'ajaxurl' => admin_url('admin-ajax.php'),
			'nonce'   => wp_create_nonce('iran_calendar_nonce'),
		]
	);

	wp_add_inline_script(
		'iran-calendar-script',
		"
		window.iranCalendarOffset = window.iranCalendarOffset || 0;

		window.iranLoadCalendar = function(step, today) {
			step = typeof step === 'undefined' ? 0 : step;
			today = typeof today === 'undefined' ? false : today;

			if (today) {
				window.iranCalendarOffset = 0;
			} else {
				window.iranCalendarOffset += step;
			}

			jQuery('#iran-calendar-body').html('<div class=\"iran-calendar-loading\">در حال بارگذاری…</div>');

			jQuery.post(
				IranCalendarData.ajaxurl,
				{
					action: 'load_iran_calendar',
					nonce: IranCalendarData.nonce,
					offset: window.iranCalendarOffset
				},
				function(response) {
					if (response && response.success) {
						jQuery('#iran-calendar-body').html(response.data.html);
					} else {
						jQuery('#iran-calendar-body').html('<div class=\"iran-calendar-error\">خطا در بارگذاری تقویم</div>');
					}
				}
			).fail(function() {
				jQuery('#iran-calendar-body').html('<div class=\"iran-calendar-error\">ارتباط با سرور برقرار نشد</div>');
			});
		};

		jQuery(function() {
			window.iranLoadCalendar(0, true);
		});
		"
	);

	ob_start();
	?>
	<style>
		.iran-calendar {
			direction: rtl;
			font-family: <?php echo esc_attr($font); ?>;
			max-width: 100%;
			margin: 20px 0;
		}

		.iran-calendar * {
			box-sizing: border-box;
		}

		.iran-calendar-nav {
			text-align: center;
			margin-bottom: 12px;
		}

		.iran-calendar-nav button {
			padding: 7px 14px;
			margin: 2px;
			border-radius: 7px;
			border: 1px solid #ccc;
			background: #f8f9fa;
			cursor: pointer;
			font-family: inherit;
			color: #343a40;
		}

		.iran-calendar-nav button:hover {
			background: #e9ecef;
		}

		.iran-calendar-caption {
			text-align: center;
			font-size: 18px;
			font-weight: bold;
			margin-bottom: 8px;
		}

		.iran-calendar-table-wrap {
			width: 100%;
			overflow-x: auto;
			-webkit-overflow-scrolling: touch;
		}

		.iran-calendar-table {
			width: 100%;
			min-width: 760px;
			border-collapse: collapse;
			table-layout: fixed;
		}

		.iran-calendar-table th {
			background: #343a40;
			color: #fff;
			padding: 8px;
			text-align: center;
		}

		.iran-calendar-table td {
			border: 1px solid #dee2e6;
			padding: 8px;
			vertical-align: top;
			min-height: 88px;
			height: 88px;
			background: #fff;
		}

		.iran-calendar-day {
			display: block;
			font-weight: bold;
			margin-bottom: 4px;
		}

		.iran-calendar-today {
			background: #fff3cd !important;
			border: 2px solid #ffc107 !important;
		}

		.iran-calendar-event-day {
			background: #fff5f5;
		}

		.iran-calendar-event {
			display: block;
			margin-top: 4px;
			color: #c0392b;
			font-size: 12px;
			font-weight: bold;
			line-height: 1.7;
		}

		.iran-calendar-extra {
			display: block;
			font-size: 12px;
			color: #555;
			line-height: 1.7;
		}

		.iran-calendar-loading,
		.iran-calendar-error {
			text-align: center;
			padding: 20px;
			border: 1px solid #dee2e6;
			background: #f8f9fa;
		}

		.iran-calendar-error {
			color: #c0392b;
		}

		@media (max-width: 600px) {
			.iran-calendar-table th,
			.iran-calendar-table td {
				padding: 5px;
				font-size: 12px;
			}

			.iran-calendar-table td {
				height: 75px;
			}

			.iran-calendar-extra,
			.iran-calendar-event {
				font-size: 10px;
			}
		}
	</style>

	<div class="iran-calendar">
		<div class="iran-calendar-nav">
			<button type="button" onclick="iranLoadCalendar(-1, false)">ماه قبل</button>
			<button type="button" onclick="iranLoadCalendar(0, true)">امروز</button>
			<button type="button" onclick="iranLoadCalendar(1, false)">ماه بعد</button>
		</div>

		<div id="iran-calendar-body">
			<div class="iran-calendar-loading">در حال بارگذاری…</div>
		</div>
	</div>
	<?php

	return ob_get_clean();
}

/* ==================================================
   🔄 AJAX
================================================== */

add_action('wp_ajax_load_iran_calendar', 'iran_calendar_ajax_load');
add_action('wp_ajax_nopriv_load_iran_calendar', 'iran_calendar_ajax_load');

function iran_calendar_ajax_load() {

	check_ajax_referer('iran_calendar_nonce', 'nonce');

	$opt    = iran_calendar_get_options();
	$offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;

	$now_timestamp = current_time('timestamp');

	$current_jalali = iran_calendar_gregorian_to_jalali(
		(int) date('Y', $now_timestamp),
		(int) date('n', $now_timestamp),
		(int) date('j', $now_timestamp)
	);

	$current_jy = (int) $current_jalali[0];
	$current_jm = (int) $current_jalali[1];

	$total_months = ($current_jy * 12) + ($current_jm - 1) + $offset;
	$jy           = (int) floor($total_months / 12);
	$jm           = ($total_months % 12) + 1;

	if ($jm <= 0) {
		$jm += 12;
		$jy--;
	}

	$html = iran_calendar_render_month($jy, $jm, $opt, $now_timestamp);

	wp_send_json_success(
		[
			'html' => $html,
		]
	);
}

function iran_calendar_render_month($jy, $jm, $opt, $now_timestamp) {

	$month_names = [
		1  => 'فروردین',
		2  => 'اردیبهشت',
		3  => 'خرداد',
		4  => 'تیر',
		5  => 'مرداد',
		6  => 'شهریور',
		7  => 'مهر',
		8  => 'آبان',
		9  => 'آذر',
		10 => 'دی',
		11 => 'بهمن',
		12 => 'اسفند',
	];

	$week_days = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];

	$start_gregorian = iran_calendar_jalali_to_gregorian($jy, $jm, 1);
	$start_timestamp = mktime(12, 0, 0, $start_gregorian[1], $start_gregorian[2], $start_gregorian[0]);

	$first_week_day = ((int) date('w', $start_timestamp) + 1) % 7;
	$days_in_month  = iran_calendar_jalali_month_days($jy, $jm);

	$today_jalali = iran_calendar_gregorian_to_jalali(
		(int) date('Y', $now_timestamp),
		(int) date('n', $now_timestamp),
		(int) date('j', $now_timestamp)
	);

	$events = iran_calendar_month_events();

	ob_start();

	echo '<div class="iran-calendar-caption">';
	echo esc_html($month_names[$jm] . ' ' . iran_calendar_fa_if($jy, $opt['fa_digits_jalali'] ?? 0));
	echo '</div>';

	echo '<div class="iran-calendar-table-wrap">';
	echo '<table class="iran-calendar-table">';
	echo '<thead><tr>';

	foreach ($week_days as $week_day) {
		echo '<th>' . esc_html($week_day) . '</th>';
	}

	echo '</tr></thead>';
	echo '<tbody><tr>';

	for ($i = 0; $i < $first_week_day; $i++) {
		echo '<td></td>';
	}

	$week_counter = $first_week_day;

	for ($day = 1; $day <= $days_in_month; $day++) {

		$day_timestamp = strtotime('+' . ($day - 1) . ' days', $start_timestamp);

		$classes = [];

		if (
			(int) $today_jalali[0] === (int) $jy &&
			(int) $today_jalali[1] === (int) $jm &&
			(int) $today_jalali[2] === (int) $day
		) {
			$classes[] = 'iran-calendar-today';
		}

		$event_text = $events[$jm][$day] ?? '';

		if (!empty($opt['show_events']) && $event_text) {
			$classes[] = 'iran-calendar-event-day';
		}

		$class_attr = $classes ? ' class="' . esc_attr(implode(' ', $classes)) . '"' : '';

		echo '<td' . $class_attr . '>';

		echo '<span class="iran-calendar-day">';
		echo esc_html(iran_calendar_fa_if($day, $opt['fa_digits_jalali'] ?? 0));
		echo '</span>';

		if (!empty($opt['show_gregorian'])) {
			$gregorian_date = date('Y/m/d', $day_timestamp);

			echo '<span class="iran-calendar-extra">';
			echo '🌍 ' . esc_html(iran_calendar_fa_if($gregorian_date, $opt['fa_digits_gregorian'] ?? 0));
			echo '</span>';
		}

		if (!empty($opt['show_hijri'])) {
			$hijri_date = iran_calendar_simple_hijri($day_timestamp);

			echo '<span class="iran-calendar-extra">';
			echo '🌙 ' . esc_html(iran_calendar_fa_if($hijri_date, $opt['fa_digits_hijri'] ?? 0));
			echo '</span>';
		}

		if (!empty($opt['show_events']) && $event_text) {
			echo '<span class="iran-calendar-event">';
			echo esc_html($event_text);
			echo '</span>';
		}

		echo '</td>';

		$week_counter++;

		if ($week_counter % 7 === 0 && $day !== $days_in_month) {
			echo '</tr><tr>';
		}
	}

	while ($week_counter % 7 !== 0) {
		echo '<td></td>';
		$week_counter++;
	}

	echo '</tr></tbody>';
	echo '</table>';
	echo '</div>';

	return ob_get_clean();
}

/* ==================================================
   🧩 ابزارها
================================================== */

function iran_calendar_fa_if($str, $on) {
	$str = (string) $str;

	if (!$on) {
		return $str;
	}

	return str_replace(
		['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
		['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
		$str
	);
}

function iran_calendar_simple_hijri($timestamp) {
	/*
	 * این تبدیل تقریبی است.
	 * برای تاریخ قمری کاملاً دقیق باید از API یا کتابخانه تخصصی استفاده شود.
	 */
	$base_timestamp = strtotime('2024-07-07 12:00:00');
	$days           = (int) floor(($timestamp - $base_timestamp) / DAY_IN_SECONDS);

	$month_names = [
		'محرم',
		'صفر',
		'ربیع‌الاول',
		'ربیع‌الثانی',
		'جمادی‌الاول',
		'جمادی‌الثانی',
		'رجب',
		'شعبان',
		'رمضان',
		'شوال',
		'ذی‌القعده',
		'ذی‌الحجه',
	];

	$total_days = (($days % 354) + 354) % 354;
	$month      = (int) floor($total_days / 29.5);
	$day        = (int) floor($total_days - floor($month * 29.5)) + 1;

	if ($month < 0) {
		$month = 0;
	}

	if ($month > 11) {
		$month = 11;
	}

	return $day . ' ' . $month_names[$month];
}

function iran_calendar_month_events() {
	return [
		1  => [
			1  => 'نوروز',
			2  => 'تعطیل نوروز',
			3  => 'تعطیل نوروز',
			4  => 'تعطیل نوروز',
			12 => 'روز جمهوری اسلامی',
			13 => 'روز طبیعت',
		],
		3  => [
			14 => 'رحلت امام خمینی',
			15 => 'قیام ۱۵ خرداد',
		],
		11 => [
			22 => 'پیروزی انقلاب اسلامی',
		],
		12 => [
			29 => 'روز ملی شدن صنعت نفت',
		],
	];
}

function iran_calendar_jalali_month_days($jy, $jm) {
	if ($jm >= 1 && $jm <= 6) {
		return 31;
	}

	if ($jm >= 7 && $jm <= 11) {
		return 30;
	}

	return iran_calendar_is_jalali_leap($jy) ? 30 : 29;
}

function iran_calendar_is_jalali_leap($jy) {
	$breaks = [
		-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181,
		1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394,
		2456, 3178,
	];

	$break_count = count($breaks);
	$gy          = $jy + 621;
	$leap_j      = -14;
	$jp          = $breaks[0];

	if ($jy < $jp || $jy >= $breaks[$break_count - 1]) {
		return false;
	}

	for ($i = 1; $i < $break_count; $i++) {
		$jm = $breaks[$i];
		$jump = $jm - $jp;

		if ($jy < $jm) {
			break;
		}

		$leap_j += (int) floor($jump / 33) * 8 + (int) floor(($jump % 33) / 4);
		$jp = $jm;
	}

	$n = $jy - $jp;

	$leap_j += (int) floor($n / 33) * 8 + (int) floor((($n % 33) + 3) / 4);

	if (($jump % 33) === 4 && ($jump - $n) === 4) {
		$leap_j++;
	}

	$leap_g = (int) floor($gy / 4) - (int) floor((floor($gy / 100) + 1) * 3 / 4) - 150;

	$march = 20 + $leap_j - $leap_g;

	if (($jump - $n) < 6) {
		$n = $n - $jump + (int) floor(($jump + 4) / 33) * 33;
	}

	$leap = ((($n + 1) % 33) - 1) % 4;

	if ($leap === -1) {
		$leap = 4;
	}

	return $leap === 0;
}

function iran_calendar_gregorian_to_jalali($gy, $gm, $gd) {
	$g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];

	if ($gy > 1600) {
		$jy = 979;
		$gy -= 1600;
	} else {
		$jy = 0;
		$gy -= 621;
	}

	$gy2 = ($gm > 2) ? ($gy + 1) : $gy;

	$days = (365 * $gy)
		+ floor(($gy2 + 3) / 4)
		- floor(($gy2 + 99) / 100)
		+ floor(($gy2 + 399) / 400)
		- 80
		+ $gd
		+ $g_d_m[$gm - 1];

	$jy += 33 * floor($days / 12053);
	$days %= 12053;

	$jy += 4 * floor($days / 1461);
	$days %= 1461;

	if ($days > 365) {
		$jy += floor(($days - 1) / 365);
		$days = ($days - 1) % 365;
	}

	if ($days < 186) {
		$jm = 1 + floor($days / 31);
		$jd = 1 + ($days % 31);
	} else {
		$jm = 7 + floor(($days - 186) / 30);
		$jd = 1 + (($days - 186) % 30);
	}

	return [(int) $jy, (int) $jm, (int) $jd];
}

function iran_calendar_jalali_to_gregorian($jy, $jm, $jd) {
	if ($jy > 979) {
		$gy = 1600;
		$jy -= 979;
	} else {
		$gy = 621;
	}

	$days = (365 * $jy)
		+ floor($jy / 33) * 8
		+ floor((($jy % 33) + 3) / 4)
		+ 78
		+ $jd;

	if ($jm < 7) {
		$days += ($jm - 1) * 31;
	} else {
		$days += (($jm - 7) * 30) + 186;
	}

	$gy += 400 * floor($days / 146097);
	$days %= 146097;

	if ($days > 36524) {
		$gy += 100 * floor(--$days / 36524);
		$days %= 36524;

		if ($days >= 365) {
			$days++;
		}
	}

	$gy += 4 * floor($days / 1461);
	$days %= 1461;

	if ($days > 365) {
		$gy += floor(($days - 1) / 365);
		$days = ($days - 1) % 365;
	}

	$gd = $days + 1;

	$sal_a = [
		0,
		31,
		(($gy % 4 === 0 && $gy % 100 !== 0) || ($gy % 400 === 0)) ? 29 : 28,
		31,
		30,
		31,
		30,
		31,
		31,
		30,
		31,
		30,
		31,
	];

	for ($gm = 1; $gm <= 12; $gm++) {
		$v = $sal_a[$gm];

		if ($gd <= $v) {
			break;
		}

		$gd -= $v;
	}

	return [(int) $gy, (int) $gm, (int) $gd];
}
