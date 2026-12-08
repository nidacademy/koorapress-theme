<?php
/**
 * Arabic names for ProScores.
 *
 * ProScores sends team, league and country names in English. This list maps them to Arabic;
 * front.js swaps the text in the browser after the widget renders. Editable in the dashboard:
 * Competitions → Arabic Names. Format: one "English = عربي" pair per line. A league name that
 * exists in several countries can be scoped with the country: "Egypt | Premier League = …".
 */
defined( 'ABSPATH' ) || exit;

function ka_ps_default_names() {
	return <<<'TXT'
# ===== Match status / الحالة =====
FT = انتهت
HT = استراحة
AET = بعد التمديد
Pen. = ركلات الترجيح
Postp. = مؤجلة
Canc. = ملغاة
Abd. = أُلغيت

# ===== League tables / جدول الترتيب =====
Overall = الكل
Home = على أرضه
Away = خارج أرضه
Team = الفريق
Pts = نقاط
P = لعب
W = ف
D = ت
L = خ
GD = الفارق

# ===== Countries & regions / الدول =====
Europe = أوروبا
Asia = آسيا
Africa = أفريقيا
World = العالم
England = إنجلترا
Spain = إسبانيا
Italy = إيطاليا
Germany = ألمانيا
France = فرنسا
Portugal = البرتغال
Netherlands = هولندا
Belgium = بلجيكا
Scotland = اسكتلندا
Turkey = تركيا
Türkiye = تركيا
Greece = اليونان
Austria = النمسا
Brazil = البرازيل
Argentina = الأرجنتين
USA = الولايات المتحدة
Egypt = مصر
Saudi Arabia = السعودية
Morocco = المغرب
Algeria = الجزائر
Tunisia = تونس
Libya = ليبيا
Sudan = السودان
Qatar = قطر
United Arab Emirates = الإمارات
UAE = الإمارات
Kuwait = الكويت
Bahrain = البحرين
Oman = عُمان
Jordan = الأردن
Iraq = العراق
Syria = سوريا
Lebanon = لبنان
Palestine = فلسطين
Iran = إيران
Japan = اليابان
Korea Republic = كوريا الجنوبية
China = الصين
Australia = أستراليا

# ===== Competitions / البطولات =====
UEFA Champions League = دوري أبطال أوروبا
UEFA Europa League = الدوري الأوروبي
UEFA Conference League = دوري المؤتمر الأوروبي
UEFA Europa Conference League = دوري المؤتمر الأوروبي
Asia | Champions League = دوري أبطال آسيا للنخبة
Africa | Champions League = دوري أبطال أفريقيا
Africa | Confederation Cup = كأس الكونفدرالية الأفريقية
England | Premier League = الدوري الإنجليزي الممتاز
Egypt | Premier League = الدوري المصري الممتاز
Premier League = الدوري الممتاز
Africa | CAF Confederation Cup = كأس الكونفدرالية الأفريقية
Africa | CAF Champions League = دوري أبطال أفريقيا
Europe | Youth League = دوري أبطال أوروبا للشباب
South Africa = جنوب أفريقيا
EFL Championship = دوري البطولة الإنجليزية
EFL League One = دوري الدرجة الأولى الإنجليزي
EFL League Two = دوري الدرجة الثانية الإنجليزي
England | National League = الدوري الوطني الإنجليزي
France | National League = دوري الدرجة الثالثة الفرنسي
France | Ligue 2 = دوري الدرجة الثانية الفرنسي
FA Cup = كأس الاتحاد الإنجليزي
EFL Cup = كأس الرابطة الإنجليزية
Spain | La Liga = الدوري الإسباني
Copa del Rey = كأس ملك إسبانيا
Brazil | Serie A = الدوري البرازيلي
Italy | Serie A = الدوري الإيطالي
Coppa Italia = كأس إيطاليا
Austria | Bundesliga = الدوري النمساوي
Germany | Bundesliga = الدوري الألماني
DFB Pokal = كأس ألمانيا
France | Ligue 1 = الدوري الفرنسي
Algeria | Ligue 1 = الدوري الجزائري
Tunisia | Ligue 1 = الدوري التونسي
Eredivisie = الدوري الهولندي
Primeira Liga = الدوري البرتغالي
Liga Portugal = الدوري البرتغالي
Super Lig = الدوري التركي
Saudi Arabia | Pro League = دوري روشن السعودي
Saudi Arabia | Professional League = دوري روشن السعودي
Saudi Arabia | Division 1 = دوري يلو السعودي
Saudi Arabia | King Cup = كأس خادم الحرمين الشريفين
Morocco | Botola Pro = الدوري المغربي
Qatar | Stars League = دوري نجوم قطر
United Arab Emirates | Pro League = دوري أدنوك للمحترفين

# ===== England =====
Arsenal = آرسنال
Aston Villa = أستون فيلا
Bournemouth = بورنموث
Brentford = برينتفورد
Brighton = برايتون
Burnley = بيرنلي
Chelsea = تشيلسي
Crystal Palace = كريستال بالاس
Everton = إيفرتون
Fulham = فولهام
Ipswich Town = إيبسويتش تاون
Leeds United = ليدز يونايتد
Leicester City = ليستر سيتي
Liverpool = ليفربول
Man City = مانشستر سيتي
Man United = مانشستر يونايتد
Man Utd = مانشستر يونايتد
Newcastle United = نيوكاسل يونايتد
Nottm Forest = نوتنغهام فورست
Southampton = ساوثهامبتون
Sunderland = سندرلاند
Tottenham Hotspur = توتنهام
Tottenham = توتنهام
West Ham = وست هام
Wolves = وولفرهامبتون
Coventry City = كوفنتري سيتي
Hull City = هال سيتي
Sheff Utd = شيفيلد يونايتد
Sheff Wed = شيفيلد وينزداي
Norwich City = نوريتش سيتي
Middlesbrough = ميدلزبره
Watford = واتفورد
West Brom = وست بروميتش
Wrexham = ريكسهام
QPR = كوينز بارك رينجرز
Portsmouth = بورتسموث
Derby County = ديربي كاونتي
Bristol City = بريستول سيتي
Cardiff City = كارديف سيتي
Swansea City = سوانزي سيتي
Preston North End = بريستون نورث إند
Stoke City = ستوك سيتي
Millwall = ميلوول
Blackburn = بلاكبيرن
Birmingham = برمنغهام
Charlton Athletic = تشارلتون أثلتيك
Lincoln City = لينكولن سيتي

# ===== Spain =====
Athletic Bilbao = أتلتيك بلباو
Atlético Madrid = أتلتيكو مدريد
Barcelona = برشلونة
Celta Vigo = سيلتا فيغو
Deportivo Alavés = ألافيس
Deportivo La Coruña = ديبورتيفو لاكورونيا
Elche = إلتشي
Espanyol = إسبانيول
Getafe = خيتافي
Girona = جيرونا
Las Palmas = لاس بالماس
Levante = ليفانتي
Málaga = ملقة
Mallorca = ريال مايوركا
Osasuna = أوساسونا
Rayo Vallecano = رايو فاييكانو
Real Betis = ريال بيتيس
Real Madrid = ريال مدريد
Real Oviedo = ريال أوفييدو
Real Sociedad = ريال سوسيداد
Santander = راسينغ سانتاندير
Sevilla = إشبيلية
Valencia = فالنسيا
Villarreal = فياريال

# ===== Italy =====
AC Milan = ميلان
AC Monza = مونزا
Atalanta = أتالانتا
Bologna = بولونيا
Cagliari = كالياري
Como = كومو
Cremonese = كريمونيزي
Empoli = إمبولي
Fiorentina = فيورنتينا
Frosinone = فروزينوني
Genoa = جنوى
İnter = إنتر ميلان
Inter = إنتر ميلان
Juventus = يوفنتوس
Lazio = لاتسيو
Lecce = ليتشي
Napoli = نابولي
Parma = بارما
Pisa = بيزا
Roma = روما
Sassuolo = ساسولو
Torino = تورينو
Udinese = أودينيزي
Venezia = فينيسيا
Verona = فيرونا

# ===== Germany =====
Augsburg = أوغسبورغ
B. Mönchengladbach = بوروسيا مونشنغلادباخ
Bayer Leverkusen = باير ليفركوزن
Bayern Munich = بايرن ميونخ
Dortmund = بوروسيا دورتموند
Eintracht Frankfurt = آينتراخت فرانكفورت
Elversberg = إلفرسبيرغ
Freiburg = فرايبورغ
Hamburg = هامبورغ
Heidenheim = هايدنهايم
Koln = كولن
Mainz 05 = ماينز
Paderborn = بادربورن
RB Leipzig = لايبزيغ
Schalke = شالكه
St. Pauli = سانت باولي
Stuttgart = شتوتغارت
TSG Hoffenheim = هوفنهايم
Union Berlin = أونيون برلين
Werder Bremen = فيردر بريمن
Wolfsburg = فولفسبورغ

# ===== France =====
Angers = أنجيه
Auxerre = أوكسير
Brest = بريست
Le Havre = لوهافر
Le Mans = لومان
Lens = لانس
Lille = ليل
Lorient = لوريان
Lyon = ليون
Marseille = مارسيليا
Metz = ميتز
Monaco = موناكو
Nantes = نانت
Nice = نيس
Paris = باريس إف سي
Paris St Germain = باريس سان جيرمان
RC Strasbourg = ستراسبورغ
Rennes = رين
Toulouse = تولوز
Troyes = تروا

# ===== Europe (other) =====
AEK = أيك أثينا
Ajax = أياكس
Benfica = بنفيكا
Besiktas = بشكتاش
Bodo Glimt = بودو غليمت
Celtic = سلتيك
Club Brugge = كلوب بروج
Fenerbahçe = فنربخشة
Feyenoord = فينورد
Galatasaray = غلطة سراي
Lask Linz = لاسك لينز
Olympiacos = أولمبياكوس
Porto = بورتو
Psv Eindhoven = آيندهوفن
PSV Eindhoven = آيندهوفن
Rangers = رينجرز
Sabah Baku = صباح باكو
Salzburg = سالزبورغ
Shakhtar Donetsk = شاختار دونيتسك
Slavia Prague = سلافيا براغ
Slovan Bratislava = سلوفان براتيسلافا
Sporting Lisbon = سبورتنغ لشبونة
Viking = فايكنغ

# ===== Egypt =====
Al Ahly SC = الأهلي
Al Ahly = الأهلي
Zamalek = الزمالك
Pyramids FC = بيراميدز
Al Masry SC = المصري
Smouha = سموحة
El Gouna FC = الجونة
Wadi Degla SC = وادي دجلة
Ittihad Alexandria SC = الاتحاد السكندري
National Bank of Egypt SC = البنك الأهلي
ZED FC = زد
Abo Qair Semad = أبو قير للأسمدة
Asyut Petroleum = بترول أسيوط
El Mokawloon SC = المقاولون العرب
Olympic El Qanah = القناة
Tala'ea El Gaish = طلائع الجيش
Modern Sport FC = مودرن سبورت
ENPPI Cairo = إنبي
Ceramica Cleopatra FC = سيراميكا كليوباترا
Ghazl El Mahalla = غزل المحلة
Petrojet SC = بتروجت
Ismaily = الإسماعيلي
Haras El Hodood = حرس الحدود
Pharco FC = فاركو

# ===== Saudi Arabia =====
Al Hilal = الهلال
Al-Hilal = الهلال
Al Nassr = النصر
Al-Nassr = النصر
Al Ittihad = الاتحاد
Al-Ittihad = الاتحاد
Al Ahli = الأهلي
Al-Ahli = الأهلي
Al Qadsiah = القادسية
Al Shabab = الشباب
Al Ettifaq = الاتفاق
Al Taawoun = التعاون
Al Fateh = الفتح
Al Fayha = الفيحاء
Al Khaleej = الخليج
Abha = أبها
Al Riyadh = الرياض
Al Okhdood = الأخدود
Al Kholood = الخلود
Al Hazem = الحزم
Al Najma = النجمة
Damac = ضمك
NEOM = نيوم
Al Wehda = الوحدة
Al-Adalah = العدالة
Al Raed = الرائد
Al Orobah = العروبة

# ===== Gulf & Asia =====
Al Ain = العين
Al Wasl F.C. = الوصل
Shabab Al Ahli Club = شباب الأهلي
Al Jazira = الجزيرة
Al Wahda = الوحدة
Sharjah = الشارقة
Al-Sadd = السد
Al Sadd = السد
Al Duhail = الدحيل
Al Rayyan = الريان
Al-Gharafa SC = الغرافة
Al-Shamal SC = الشمال
Al Quwa Al Jawiya = القوة الجوية
Esteghlal = استقلال طهران
Teraktor Sazi = تراكتور
Neftchi Fergana = نفتشي فرغانة
Pakhtakor Tashkent = باختاكور
Newcastle Jets = نيوكاسل جيتس
Kashiwa = كاشيوا ريسول
Kashima = كاشيما أنتلرز
Kobe = فيسيل كوبي
Kyoto Sanga FC = كيوتو سانغا
Gamba Osaka = غامبا أوساكا
Pohang Steelers = بوهانغ ستيلرز
Daejeon Hana Citizen = دايجون هانا سيتيزن
Jeonbuk Hyundai Motors = جيونبوك هيونداي
Beijing Guoan = بكين غوان
Shanghai East Asia = شنغهاي بورت
Ratchaburi = راتشابوري
Buriram Utd = بوريرام يونايتد
Port FC = بورت
Johor Darul Ta'zim F.C. = جوهور دار التعظيم
Cong An Ha Noi FC = كونغ آن هانوي

# ===== North Africa =====
Raja Casablanca = الرجاء
Wydad Casablanca = الوداد
AS FAR Rabat = الجيش الملكي
FAR Rabat = الجيش الملكي
RS Berkane = نهضة بركان
FUS Rabat = الفتح الرباطي
Maghreb Fes = المغرب الفاسي
Hassania Agadir = حسنية أكادير
Ittihad Tanger = اتحاد طنجة
Esperance Tunis = الترجي
Etoile du Sahel = النجم الساحلي
Club Africain = النادي الإفريقي
CS Sfaxien = الصفاقسي
MC Alger = مولودية الجزائر
CR Belouizdad = شباب بلوزداد
JS Kabylie = شبيبة القبائل
USM Alger = اتحاد العاصمة
TXT;
}

/**
 * Team crests: "English team name = ProScores team number". The number is the one in the crest
 * address livescores.pro/logo/a/<number>/75.png, also shown in the league tables.
 */
function ka_ps_default_logos() {
	return <<<'TXT'
# ===== Europe =====
Paris St Germain = 4322
Real Madrid = 177
Arsenal = 646
Como = 5432
Barcelona = 618
Aston Villa = 393
Man City = 645
Liverpool = 470
Club Brugge = 4333
Sporting Lisbon = 179
Real Betis = 1644
Dortmund = 635
Bayern Munich = 600
Stuttgart = 311
İnter = 505
Lask Linz = 423
Man United = 660
Galatasaray = 472
Fenerbahçe = 399
Roma = 1804
Shakhtar Donetsk = 1717
Viking = 491
Atlético Madrid = 648
Psv Eindhoven = 5670
Bodo Glimt = 408
Napoli = 643
Villarreal = 586
AEK = 1755
RB Leipzig = 637
Sabah Baku = 245
Feyenoord = 5542
Lens = 4696
Porto = 620
Slavia Prague = 1739
Lille = 4934
Slovan Bratislava = 545

# ===== England =====
Brighton = 669
Bournemouth = 676
Brentford = 714
Leeds United = 215
Chelsea = 394
Everton = 469
Tottenham Hotspur = 659
Hull City = 723
Newcastle United = 277
Coventry City = 5340
Fulham = 713
Ipswich Town = 5297
Nottm Forest = 732
Sunderland = 5338
Crystal Palace = 677

# ===== Spain =====
Real Sociedad = 142
Sevilla = 1439
Santander = 617
Athletic Bilbao = 627
Deportivo Alavés = 141
Espanyol = 585
Deportivo La Coruña = 632
Osasuna = 465
Celta Vigo = 224
Levante = 1512
Rayo Vallecano = 647
Valencia = 178
Getafe = 584
Elche = 1418
Málaga = 1758

# ===== Italy =====
Lazio = 1805
AC Milan = 683
Juventus = 644
Frosinone = 1703
Bologna = 685
Genoa = 1795
Cagliari = 679
Atalanta = 463
Torino = 674
AC Monza = 6678
Lecce = 682
Fiorentina = 680
Parma = 675
Sassuolo = 464
Udinese = 1796
Venezia = 1752

# ===== Germany =====
Freiburg = 601
Bayer Leverkusen = 639
Werder Bremen = 599
Eintracht Frankfurt = 623
Elversberg = 5902
Augsburg = 641
TSG Hoffenheim = 642
Hamburg = 309
Mainz 05 = 636
Koln = 640
Paderborn = 604
Schalke = 624
Union Berlin = 603
B. Mönchengladbach = 549

# ===== France =====
Paris = 4784
Lyon = 4030
Marseille = 4870
Brest = 4884
Nice = 4031
Monaco = 4940
Rennes = 4697
Lorient = 4873
Toulouse = 5490
Le Mans = 4783
Troyes = 4144
Auxerre = 5488
RC Strasbourg = 5455
Angers = 5482
Le Havre = 4321

# ===== Egypt =====
Pyramids FC = 25340
Zamalek = 4982
Al Ahly SC = 6554
Ceramica Cleopatra FC = 56190
Ittihad Alexandria SC = 7426
Modern Sport FC = 56279
El Mokawloon SC = 6256
National Bank of Egypt SC = 40551
Smouha = 18173
ZED FC = 4864
Petrojet SC = 8029
Al Masry SC = 7308
Olympic El Qanah = 10334
Wadi Degla SC = 17890
Tala'ea El Gaish = 4983
ENPPI Cairo = 6876
Ghazl El Mahalla = 7250
Asyut Petroleum = 8030
El Gouna FC = 10318

# ===== Asia =====
Kobe = 2820
Kashima = 2817
Kashiwa = 2814
Kyoto Sanga FC = 2446
Gamba Osaka = 2805
Shanghai East Asia = 10577
Johor Darul Ta'zim F.C. = 7489
Jeonbuk Hyundai Motors = 191
Beijing Guoan = 744
Daejeon Hana Citizen = 1481
Cong An Ha Noi FC = 4385
Buriram Utd = 7911
Port FC = 10537
Ratchaburi = 19631
Pohang Steelers = 512
Newcastle Jets = 4736

# ===== Saudi Arabia =====
Damac = 8476
Al Wehda = 5237
Al-Adalah = 8480
Al Raed = 8478
Al Orobah = 8481
Al Okhdood = 8475
TXT;
}

/** Parse an "a = b" list (shared by names and crests). */
function ka_ps_parse_pairs( $text ) {
	$map = array();
	foreach ( preg_split( '/\R/u', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' === $line || '#' === $line[0] || false === strpos( $line, '=' ) ) {
			continue;
		}
		list( $en, $val ) = array_map( 'trim', explode( '=', $line, 2 ) );
		if ( '' !== $en && '' !== $val ) {
			$map[ preg_replace( '/\s*\|\s*/u', ' | ', $en ) ] = $val;
		}
	}
	return $map;
}

function ka_ps_logos_text() {
	$saved = get_option( 'ka_ps_logos', null );
	return is_string( $saved ) ? $saved : ka_ps_default_logos();
}

/** Parsed crests: English team name => ProScores team number (digits only). */
function ka_ps_logos_map() {
	static $map = null;
	if ( null === $map ) {
		$map = array_filter( ka_ps_parse_pairs( ka_ps_logos_text() ), 'ctype_digit' );
		/* Crests learned from the widget's league tables fill in teams the list doesn't have. */
		if ( function_exists( 'ka_ps_crests_seen' ) ) {
			foreach ( ka_ps_crests_seen() as $team => $num ) {
				if ( ! isset( $map[ $team ] ) ) {
					$map[ $team ] = (string) (int) $num;
				}
			}
		}
	}
	return $map;
}

/** The editable list (saved text, or the default list). */
function ka_ps_names_text() {
	$saved = get_option( 'ka_ps_names', null );
	return is_string( $saved ) ? $saved : ka_ps_default_names();
}

/** Parsed map: English => Arabic. */
function ka_ps_names_map() {
	static $map = null;
	if ( null === $map ) {
		$map = ka_ps_parse_pairs( ka_ps_names_text() );
	}
	return $map;
}

/** Print the map only on pages that show a ProScores block. */
function ka_ps_mark_used() {
	$GLOBALS['ka_ps_used'] = true;
}
add_action( 'wp_footer', function () {
	if ( empty( $GLOBALS['ka_ps_used'] ) ) {
		return;
	}
	$flags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
	echo '<script id="ka-ps-names">window.KA_PS_NAMES=' . wp_json_encode( get_option( 'ka_cz_ps_arabic', 1 ) ? ka_ps_names_map() : new stdClass(), $flags ) . ';window.KA_PS_LOGOS=' . wp_json_encode( ka_ps_logos_map(), $flags ) . ';window.KA_PS_LEAGUE_LOGOS=' . wp_json_encode( ka_ps_league_logos(), $flags ) . ';window.KA_PS_HIDE=' . wp_json_encode( array( 'c' => function_exists( 'ka_ps_hidden_countries' ) ? array_values( ka_ps_hidden_countries() ) : array(), 'l' => function_exists( 'ka_ps_hidden_leagues' ) ? ka_ps_hidden_leagues() : array() ), $flags ) . ';window.KA_PS_ONLY=' . wp_json_encode( array( 'l' => function_exists( 'ka_ps_my_leagues' ) ? ka_ps_my_leagues() : array(), 's' => (bool) get_option( 'ka_cz_strip_mine', 1 ), 'm' => (bool) get_option( 'ka_cz_ps_mine', 0 ), 'all' => function_exists( 'ka_ps_all_url' ) ? ka_ps_all_url() : '' ), $flags ) . ';</script>' . "\n";
}, 5 );

/** Widget league number => uploaded logo URL (KooraPress → Leagues → Edit → Logo). */
function ka_ps_league_logos() {
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'ka_competition', 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => 'ka_logo', 'fields' => 'ids' ) ) as $id ) {
		$m   = array();
		$url = ka_competition_logo_url( $id );
		if ( $url && preg_match( '#/a/(\d+)/#', (string) get_post_meta( $id, 'ka_ps_path', true ), $m ) ) {
			$out[ (int) $m[1] ] = $url;
		}
	}
	return $out ? $out : new stdClass();
}

/* ---------- Dashboard editor: Competitions → Arabic Names ---------- */
add_action( 'admin_menu', function () {
	add_submenu_page( KA_DASH_SLUG, 'Arabic Names (ProScores)', 'Arabic Names', 'manage_options', 'ka-ps-names', 'ka_ps_names_page' );
} );

add_action( 'admin_post_ka_ps_names', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'ka_ps_names' );
	if ( isset( $_POST['ka_reset'] ) ) {
		delete_option( 'ka_ps_names' );
		delete_option( 'ka_ps_logos' );
		$msg = 'reset';
	} else {
		update_option( 'ka_ps_names', sanitize_textarea_field( wp_unslash( $_POST['ka_ps_names'] ?? '' ) ) );
		update_option( 'ka_ps_logos', sanitize_textarea_field( wp_unslash( $_POST['ka_ps_logos'] ?? '' ) ) );
		$msg = 'saved';
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'ka-ps-names', 'ka_msg' => $msg ), admin_url( 'admin.php' ) ) );
	exit;
} );

function ka_ps_names_page() {
	$msg = sanitize_key( $_GET['ka_msg'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<div class="wrap kd kd-plain">
		<?php ka_dash_topbar( 'names', 'Arabic Names', 'English names from the scores widget, shown in Arabic on the site.' ); ?>
		<?php if ( $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo 'reset' === $msg ? 'The default list has been restored.' : 'Names saved.'; ?></p></div>
		<?php endif; ?>
		<div class="kd-info"><span class="dashicons dashicons-info-outline"></span><div><p>ProScores sends team, league and country names in English. Every name in this list is shown in Arabic on the site. Names that are not in the list stay in English.</p>
		<ul style="list-style:disc;padding-inline-start:20px">
			<li>One name per line: <code>Real Madrid = ريال مدريد</code></li>
			<li>Copy the English name exactly as it appears on the site (spelling, accents and dots matter).</li>
			<li>For a league name used in several countries, put the country first: <code>Egypt | Premier League = الدوري المصري الممتاز</code></li>
			<li>Lines starting with <code>#</code> are notes and are ignored.</li>
		</ul></div></div>
		<form class="kd-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<h2><span class="kd-tile dashicons dashicons-editor-ul"></span>Names</h2>
			<?php wp_nonce_field( 'ka_ps_names' ); ?>
			<input type="hidden" name="action" value="ka_ps_names">
			<textarea name="ka_ps_names" rows="28" class="large-text code" dir="auto" style="font-size:14px;line-height:1.7"><?php echo esc_textarea( ka_ps_names_text() ); ?></textarea>
			<p><?php printf( '%d names in the list.', count( ka_ps_names_map() ) ); ?></p>

			<h2 id="crests"><span class="kd-tile dashicons dashicons-shield"></span>Team crests</h2>
			<p>Crests shown next to team names in the match lists. One team per line: the English name exactly as on the site, then the team's ProScores number, e.g. <code>Arsenal = 646</code>.</p>
			<p>To find a number: open a league table on the site, right-click the team's crest and inspect it. The number is in the crest address <code>livescores.pro/logo/a/<strong>646</strong>/75.png</code>. Teams without a number show a plain placeholder.</p>
			<textarea name="ka_ps_logos" rows="14" class="large-text code" dir="ltr" style="font-size:14px;line-height:1.7"><?php echo esc_textarea( ka_ps_logos_text() ); ?></textarea>
			<p><?php printf( '%d crests in the list.', count( ka_ps_logos_map() ) ); ?></p>
			<p class="kd-foot">
				<?php submit_button( 'Save names', 'primary', 'submit', false ); ?>
				<button type="submit" name="ka_reset" value="1" class="button" onclick="return confirm('Replace the list with the default names? Your edits will be lost.');">Restore default list</button>
			</p>
		</form>
	</div>
	<?php
}
