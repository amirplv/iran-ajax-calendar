<?php
/*
Plugin Name: تقویم ایران (شمسی، میلادی، قمری)
Description: تقویم شمسی AJAX با نمایش اختیاری تاریخ میلادی، قمری، مناسبت‌ها، فونت قابل تنظیم و اعداد فارسی
Version: 1.3
Author: plv
Author URI: https://aryanplv.ir
Text Domain: iran-ajax-calendar
*/

if (!defined('ABSPATH')) exit;

/* ==================================================
   🔧 تنظیمات افزونه
================================================== */

add_action('admin_menu', function () {
	add_options_page(
		'تنظیمات تقویم ایران',
		'تقویم ایران',
		'manage_options',
		'iran-ajax-calendar',
		'iran_calendar_settings_page'
	);
});

add_action('admin_init', function () {

	register_setting(
		'iran_calendar_settings',
		'iran_calendar_options',
		['sanitize_callback' => 'iran_calendar_sanitize_options']
	);

	add_settings_section(
		'iran_calendar_main',
		'تنظیمات اصلی',
		'__return_false',
		'iran-ajax-calendar'
	);

	/* نمایش‌ها */
	$checkboxes = [
		'show_gregorian' => 'نمایش تاریخ میلادی',
		'show_hijri'     => 'نمایش تاریخ قمری',
		'show_events'    => 'نمایش مناسبت‌ها',

		'fa_digits_jalali'    => 'اعداد فارسی برای تاریخ شمسی',
		'fa_digits_gregorian'=> 'اعداد فارسی برای تاریخ میلادی',
		'fa_digits_hijri'     => 'اعداد فارسی برای تاریخ قمری',
	];

	foreach ($checkboxes as $key => $label) {
		add_settings_field($key, $label, function () use ($key) {
			$opt = get_option('iran_calendar_options', []);
			echo '<label><input type="checkbox" value="1" name="iran_calendar_options['.$key.']" '
			     . checked(1, $opt[$key] ?? 0, false) . '> فعال</label>';
		}, 'iran-ajax-calendar', 'iran_calendar_main');
	}

	/* فونت */
	add_settings_field('calendar_font', 'فونت تقویم', function () {
		$opt = get_option('iran_calendar_options', []);
		$fonts = [
			'inherit' => 'استفاده از فونت قالب',
			'IRANSans' => 'IRANSans',
			'Vazir' => 'Vazir',
			'Tahoma' => 'Tahoma',
		];
		echo '<select name="iran_calendar_options[calendar_font]">';
		foreach ($fonts as $k => $v) {
			echo '<option value="'.$k.'" '.selected($opt['calendar_font'] ?? 'inherit', $k, false).'>'.$v.'</option>';
		}
		echo '</select>';
	}, 'iran-ajax-calendar', 'iran_calendar_main');
});

function iran_calendar_sanitize_options($input) {
	return [
		'show_gregorian' => !empty($input['show_gregorian']) ? 1 : 0,
		'show_hijri' => !empty($input['show_hijri']) ? 1 : 0,
		'show_events' => !empty($input['show_events']) ? 1 : 0,

		'fa_digits_jalali' => !empty($input['fa_digits_jalali']) ? 1 : 0,
		'fa_digits_gregorian' => !empty($input['fa_digits_gregorian']) ? 1 : 0,
		'fa_digits_hijri' => !empty($input['fa_digits_hijri']) ? 1 : 0,

		'calendar_font' => sanitize_text_field($input['calendar_font'] ?? 'inherit'),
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
    </div>
	<?php
}

/* ==================================================
   📅 شورتکد
================================================== */

add_shortcode('iran_ajax_calendar', 'iran_ajax_calendar_shortcode');

function iran_ajax_calendar_shortcode() {

	wp_enqueue_script('jquery');
	wp_register_script('iran-cal-js', false);
	wp_enqueue_script('iran-cal-js');

	wp_localize_script('iran-cal-js', 'IranCal', [
		'ajaxurl' => admin_url('admin-ajax.php'),
	]);

	wp_add_inline_script('iran-cal-js', "
        let calOffset = 0;
        function iranLoadCalendar(step=0,today=false){
            if(today){calOffset=0;} else {calOffset+=step;}
            jQuery.post(IranCal.ajaxurl,{
                action:'load_iran_calendar',
                offset:calOffset,
                today:today?1:0
            },function(res){
                jQuery('#iran-calendar-body').html(res);
            });
        }
        jQuery(document).ready(()=>iranLoadCalendar());
    ");

	$opt = get_option('iran_calendar_options', []);
	$font = ($opt['calendar_font'] ?? 'inherit') === 'inherit'
		? 'inherit'
		: $opt['calendar_font'].',sans-serif';

	ob_start(); ?>
    <style>
        .iran-calendar{font-family:<?php echo esc_attr($font); ?>;max-width:100%}
        .calendar-nav{text-align:center;margin-bottom:10px}
        .calendar-nav button{padding:6px 12px;margin:2px;border-radius:6px;border:1px solid #ccc;background:#f8f9fa;cursor:pointer}
        .calendar-table{width:100%;border-collapse:collapse}
        .calendar-table th{background:#343a40;color:#fff;padding:8px}
        .calendar-table td{border:1px solid #dee2e6;padding:8px;vertical-align:top}
        .today{background:#fff3cd;font-weight:bold}
        .event{color:#c0392b;font-weight:bold}
        .caption{text-align:center;font-size:18px;font-weight:bold;margin-bottom:6px}
        @media(max-width:600px){
            .calendar-table th,.calendar-table td{padding:5px;font-size:12px}
        }
    </style>

    <div class="iran-calendar">
        <div class="calendar-nav">
            <button onclick="iranLoadCalendar(-1)">ماه قبل</button>
            <button onclick="iranLoadCalendar(0,true)">امروز</button>
            <button onclick="iranLoadCalendar(1)">ماه بعد</button>
        </div>
        <div id="iran-calendar-body">در حال بارگذاری…</div>
    </div>
	<?php
	return ob_get_clean();
}

/* ==================================================
   🔄 AJAX
================================================== */

add_action('wp_ajax_load_iran_calendar', 'load_iran_calendar');
add_action('wp_ajax_nopriv_load_iran_calendar', 'load_iran_calendar');

function load_iran_calendar() {

	$opt = get_option('iran_calendar_options', []);

	$offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;
	$base = current_time('timestamp');
	$time = strtotime("$offset month", $base);

	$tmp = gregorian_to_jalali(date('Y',$time), date('m',$time), 1);
	$jy=$tmp[0]; $jm=$tmp[1];

	$monthNames=[1=>"فروردین",2=>"اردیبهشت",3=>"خرداد",4=>"تیر",5=>"مرداد",6=>"شهریور",7=>"مهر",8=>"آبان",9=>"آذر",10=>"دی",11=>"بهمن",12=>"اسفند"];

	echo '<div class="caption">'.$monthNames[$jm].' '.fa_if($jy,$opt['fa_digits_jalali']??0).'</div>';
	echo '<table class="calendar-table"><tr><th>ش</th><th>ی</th><th>د</th><th>س</th><th>چ</th><th>پ</th><th>ج</th></tr><tr>';

	$week=(date('w',strtotime(date('Y-m-01',$time)))+1)%7;
	for($i=0;$i<$week;$i++) echo '<td></td>';

	$days=($jm<=6)?31:(($jm<=11)?30:29);
	$events=iran_month_events();

	$now=current_time('timestamp');
	$t=gregorian_to_jalali(date('Y',$now),date('m',$now),date('d',$now));

	for($d=1;$d<=$days;$d++){
		$cls=[];
		if($t[0]==$jy && $t[1]==$jm && $t[2]==$d) $cls[]='today';
		if(!empty($opt['show_events']) && isset($events[$jm][$d])) $cls[]='event';

		$g=strtotime("+".($d-1)." day",$time);
		$gdate=date('Y/m/d',$g);
		$hijri=simple_hijri($g);

		echo '<td class="'.implode(' ',$cls).'">';
		echo '<strong>'.fa_if($d,$opt['fa_digits_jalali']??0).'</strong><br>';
		if(!empty($opt['show_gregorian'])) echo '🌍 '.fa_if($gdate,$opt['fa_digits_gregorian']??0).'<br>';
		if(!empty($opt['show_hijri'])) echo '🌙 '.fa_if($hijri,$opt['fa_digits_hijri']??0);
		echo '</td>';

		if((++$week)%7==0) echo '</tr><tr>';
	}

	echo '</tr></table>';

	wp_die();
}

/* ==================================================
   🧩 ابزارها
================================================== */

function fa_if($str,$on){
	return $on ? str_replace(
		['0','1','2','3','4','5','6','7','8','9'],
		['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'],
		$str
	) : $str;
}

function simple_hijri($ts){
	$base=strtotime("2024-07-07");
	$days=floor(($ts-$base)/86400);
	$d=(($days%30)+30)%30; if(!$d)$d=30;
	$m=floor((($days%354)+354)%354/29.5);
	$months=["محرم","صفر","ربیع‌الاول","ربیع‌الثانی","جمادی‌الاول","جمادی‌الثانی","رجب","شعبان","رمضان","شوال","ذیقعده","ذیحجه"];
	return $d.' '.$months[$m];
}

function iran_month_events(){
	return [
		1=>[1=>'نوروز',13=>'سیزده‌بدر'],
		11=>[22=>'پیروزی انقلاب']
	];
}

function gregorian_to_jalali($gy,$gm,$gd){
	$gdm=[0,31,59,90,120,151,181,212,243,273,304,334];
	$jy=($gy<=1600)?0:979; $gy-=($gy<=1600)?621:1600;
	$gy2=($gm>2)?($gy+1):$gy;
	$days=(365*$gy)+floor(($gy2+3)/4)-floor(($gy2+99)/100)+floor(($gy2+399)/400)-80+$gd+$gdm[$gm-1];
	$jy+=33*floor($days/12053); $days%=12053;
	$jy+=4*floor($days/1461); $days%=1461;
	if($days>365){$jy+=floor(($days-1)/365);$days=($days-1)%365;}
	$jm=($days<186)?1+floor($days/31):7+floor(($days-186)/30);
	$jd=1+(($days<186)?($days%31):(($days-186)%30));
	return [$jy,$jm,$jd];
}

