<?php

if (! function_exists('get_app_version')) {
    function get_app_version()
    {
        $file_path = APPPATH . 'config/app_updates.json';
        if (file_exists($file_path)) {
            $data = @file_get_contents($file_path);
            $logs = json_decode($data, true);
            if (!empty($logs) && is_array($logs) && isset($logs[0]['version'])) {
                return 'MKDC V ' . $logs[0]['version'];
            }
        }
        return 'MKDC V 2.1.0'; // Default Fallback
    }
}

// Polyfill mbstring functions if extension is not installed/enabled
if (!function_exists('mb_convert_encoding')) {
    function mb_convert_encoding($string, $to_encoding, $from_encoding = null)
    {
        if (function_exists('iconv')) {
            $from = !empty($from_encoding) ? (is_array($from_encoding) ? $from_encoding[0] : (explode(',', (string)$from_encoding)[0] ?: 'UTF-8')) : 'UTF-8';
            $converted = @iconv(trim($from), trim($to_encoding) . '//IGNORE', (string)$string);
            if ($converted !== false) {
                return $converted;
            }
        }
        return (string)$string;
    }
}

if (!function_exists('mb_strtoupper')) {
    function mb_strtoupper($string, $encoding = 'UTF-8')
    {
        return strtoupper((string)$string);
    }
}

if (!function_exists('mb_strtolower')) {
    function mb_strtolower($string, $encoding = 'UTF-8')
    {
        return strtolower((string)$string);
    }
}

if (! function_exists('tanggal_indo')) {
	function tanggal_indo($tgl)
	{
		$ubah = gmdate($tgl, time() + 60 * 60 * 8);
		$pecah = explode("-", $ubah);
		$tanggal = $pecah[2];
		$bulan = bulan($pecah[1]);
		$tahun = $pecah[0];
		return $tanggal . ' ' . $bulan . ' ' . $tahun;
	}
}

if (! function_exists('bulan')) {
	function bulan($bln)
	{
		switch ($bln) {
			case 1:
				return "Januari";
				break;
			case 2:
				return "Februari";
				break;
			case 3:
				return "Maret";
				break;
			case 4:
				return "April";
				break;
			case 5:
				return "Mei";
				break;
			case 6:
				return "Juni";
				break;
			case 7:
				return "Juli";
				break;
			case 8:
				return "Agustus";
				break;
			case 9:
				return "September";
				break;
			case 10:
				return "Oktober";
				break;
			case 11:
				return "November";
				break;
			case 12:
				return "Desember";
				break;
		}
	}
}

//Format Shortdate
if (! function_exists('shortdate_indo')) {
	function shortdate_indo($tgl)
	{
		$ubah = gmdate($tgl, time() + 60 * 60 * 8);
		$pecah = explode("-", $ubah);
		$tanggal = $pecah[2];
		$bulan = short_bulan($pecah[1]);
		$tahun = $pecah[0];
		return $tanggal . '/' . $bulan . '/' . $tahun;
	}
}

if (! function_exists('short_bulan')) {
	function short_bulan($bln)
	{
		switch ($bln) {
			case 1:
				return "01";
				break;
			case 2:
				return "02";
				break;
			case 3:
				return "03";
				break;
			case 4:
				return "04";
				break;
			case 5:
				return "05";
				break;
			case 6:
				return "06";
				break;
			case 7:
				return "07";
				break;
			case 8:
				return "08";
				break;
			case 9:
				return "09";
				break;
			case 10:
				return "10";
				break;
			case 11:
				return "11";
				break;
			case 12:
				return "12";
				break;
		}
	}
}

//Format Medium date
if (! function_exists('mediumdate_indo')) {
	function mediumdate_indo($tgl)
	{
		$ubah = gmdate($tgl, time() + 60 * 60 * 8);
		$pecah = explode("-", $ubah);
		$tanggal = $pecah[2];
		$bulan = medium_bulan($pecah[1]);
		$tahun = $pecah[0];
		return $tanggal . '-' . $bulan . '-' . $tahun;
	}
}

if (! function_exists('medium_bulan')) {
	function medium_bulan($bln)
	{
		switch ($bln) {
			case 1:
				return "Jan";
				break;
			case 2:
				return "Feb";
				break;
			case 3:
				return "Mar";
				break;
			case 4:
				return "Apr";
				break;
			case 5:
				return "Mei";
				break;
			case 6:
				return "Jun";
				break;
			case 7:
				return "Jul";
				break;
			case 8:
				return "Ags";
				break;
			case 9:
				return "Sep";
				break;
			case 10:
				return "Okt";
				break;
			case 11:
				return "Nov";
				break;
			case 12:
				return "Des";
				break;
		}
	}
}

//Long date indo Format
if (! function_exists('longdate_indo')) {
	function longdate_indo($tanggal)
	{
		$ubah = gmdate($tanggal, time() + 60 * 60 * 8);
		$pecah = explode("-", $ubah);
		$tgl = $pecah[2];
		$bln = $pecah[1];
		$thn = $pecah[0];
		$bulan = bulan($pecah[1]);

		$nama = date("l", mktime(0, 0, 0, $bln, $tgl, $thn));
		$nama_hari = "";
		if ($nama == "Sunday") {
			$nama_hari = "Minggu";
		} else if ($nama == "Monday") {
			$nama_hari = "Senin";
		} else if ($nama == "Tuesday") {
			$nama_hari = "Selasa";
		} else if ($nama == "Wednesday") {
			$nama_hari = "Rabu";
		} else if ($nama == "Thursday") {
			$nama_hari = "Kamis";
		} else if ($nama == "Friday") {
			$nama_hari = "Jumat";
		} else if ($nama == "Saturday") {
			$nama_hari = "Sabtu";
		}
		return $nama_hari . ', ' . $tgl . ' ' . $bulan . ' ' . $thn;
	}
}


/**

 * Function to create custom url

 * uses site_url() function

 *

 * @param string $url any slug

 *

 * @return string site_url

 * 

 */

if (!function_exists('url')) {



	function url($url = '')

	{

		return site_url($url);
	}
}



/**

 * Function to get url of assets folder

 *

 * @param string $url any slug 

 *

 * @return string url

 * 

 */

if (!function_exists('assets_url')) {



	function assets_url($url = '')

	{

		return base_url('assets/' . $url);
	}
}



/**

 * Function to get url of upload folder

 *

 * @param string $url any slug 

 *

 * @return string url

 * 

 */

if (!function_exists('urlUpload')) {



	function urlUpload($url = '', $time = false)

	{

		return base_url('uploads/' . $url) . ($time ? '?' . time() : '');
	}
}



/**

 * Function for user profile url

 *

 * @param string $id - user id of the user

 *

 * @return string profile url

 * 

 */

if (!function_exists('userProfile')) {

	function userProfile($id)
	{
		$CI = &get_instance();
		$img_type = $CI->users_model->getRowById($id, 'img_type');
		$filename = 'users/' . $id . '.' . $img_type;
		$filepath = FCPATH . 'uploads/' . $filename;

		if ($id !== 'default' && !empty($img_type) && file_exists($filepath)) {
			return urlUpload($filename . '?' . time());
		}

		return url('assets/images/user.png');
	}
}









/**

 * Function to check and get 'post' request

 *

 * @param string $key - key to check in 'post' request

 *

 * @return string value - uses codeigniter Input library 

 * 

 */

if (!function_exists('post')) {



	function post($key)

	{

		$CI = &get_instance();

		return !empty($CI->input->post($key, true)) ? $CI->input->post($key, true) : false;
	}
}



/**

 * Function to check and get 'get' request

 *

 * @param string $key - key to check in 'get' request

 *

 * @return string value - uses codeigniter Input library 

 * 

 */

if (!function_exists('get')) {



	function get($key)

	{

		$CI = &get_instance();

		return !empty($CI->input->get($key, true)) ? $CI->input->get($key, true) : false;
	}
}



/**

 * Die/Stops the request if its not a 'post' requetst type

 *

 * @return boolean

 * 

 */

if (!function_exists('postAllowed')) {



	function postAllowed()

	{

		$CI = &get_instance();

		if ($CI->input->server('REQUEST_METHOD') !== 'POST')

			die('Invalid Request');



		return true;
	}
}





/**

 * Function to dump the passed data

 * Die & Dumps the whole data passed

 *

 * uses - var_dump & die together

 *

 * @param all $key - All Accepted - string,int,boolean,etc

 *

 * @return boolean

 * 

 */

if (!function_exists('dd')) {



	function dd($key)

	{

		die(var_dump($key));

		return true;
	}
}





/**

 * Function to check if the user is loggedIn

 *

 * @return boolean

 * 

 */

if (!function_exists('is_logged')) {



	function is_logged()

	{

		$CI = &get_instance();



		$login_token_match = false;



		$isLogged = !empty($CI->session->userdata('login')) &&  !empty($CI->session->userdata('logged')) ? (object) $CI->session->userdata('logged') : false;

		$_token = $isLogged && !empty($CI->session->userdata('login_token')) ? $CI->session->userdata('login_token') : false;



		if (!$isLogged) {

			$isLogged = get_cookie('login') && !empty(get_cookie('logged')) ? json_decode(get_cookie('logged')) : false;

			$_token = $isLogged && !empty(get_cookie('login_token')) ? get_cookie('login_token') : false;
		}



		if ($isLogged) {

			$user = $CI->users_model->getById($CI->db->escape((int) $isLogged->id));

			// verify login_token

			$login_token_match = (sha1($user->id . $user->password . $isLogged->time) == $_token);
		}



		return $isLogged && $login_token_match;
	}
}





/**

 * Function that returns the data of loggedIn user

 *

 * @param string $key Any key/Column name that exists in users table

 *

 * @return boolean

 * 

 */

if (!function_exists('logged')) {



	function logged($key = false)

	{

		$CI = &get_instance();



		if (!is_logged())

			return false;



		$logged = !empty($CI->session->userdata('login')) ? $CI->users_model->getById($CI->session->userdata('logged')['id']) : false;



		if (!$logged) {

			$logged = $CI->users_model->getById(json_decode(get_cookie('logged'))->id);
		}



		if (!$key) {
			return $logged;
		}

		return isset($logged->{$key}) ? $logged->{$key} : null;
	}
}



/**
 * Memeriksa apakah user tertentu (atau user yang sedang login) berstatus Admin
 *
 * @param object|array|int|null $user_or_id
 * @return bool
 */
if (!function_exists('is_admin_user')) {

	function is_admin_user($user_or_id = null)
	{
		$CI = &get_instance();

		$userId = null;
		$roleId = null;
		$username = null;

		if ($user_or_id === null) {
			if (!is_logged()) {
				return false;
			}
			$userId = logged('id');
			$roleId = logged('role');
			$username = logged('username');
		} elseif (is_numeric($user_or_id)) {
			$userId = (int) $user_or_id;
			$u_row = $CI->db->get_where('users', ['id' => $userId])->row();
			if ($u_row) {
				$roleId = $u_row->role;
				$username = $u_row->username;
			}
		} elseif (is_object($user_or_id)) {
			$userId = isset($user_or_id->id) ? (int) $user_or_id->id : null;
			$roleId = isset($user_or_id->role) ? $user_or_id->role : null;
			$username = isset($user_or_id->username) ? $user_or_id->username : null;
		} elseif (is_array($user_or_id)) {
			$userId = isset($user_or_id['id']) ? (int) $user_or_id['id'] : null;
			$roleId = isset($user_or_id['role']) ? $user_or_id['role'] : null;
			$username = isset($user_or_id['username']) ? $user_or_id['username'] : null;
		}

		// 1. Role ID 1 adalah Admin
		if ((int) $roleId === 1) {
			return true;
		}

		// 2. Cek username standar admin
		$uname_clean = strtolower(trim((string) $username));
		if ($uname_clean === 'admin' || $uname_clean === 'administrator') {
			return true;
		}

		// 3. Cek di tabel user_roles jika ada multi-role
		if ($userId && $CI->db->table_exists('user_roles')) {
			$user_roles = $CI->db->get_where('user_roles', ['user_id' => $userId])->result();
			foreach ($user_roles as $ur) {
				if ((int) $ur->role_id === 1) {
					return true;
				}
				$r_row = $CI->db->get_where('roles', ['id' => $ur->role_id])->row();
				if ($r_row) {
					$title = strtolower(trim((string) $r_row->title));
					if ($title === 'admin' || $title === 'administrator' || $title === 'superadmin' || ($title !== 'tenaga administrasi sekolah' && strpos($title, 'administrasi') === false && strpos($title, 'admin') !== false)) {
						return true;
					}
				}
			}
		}

		// 4. Cek title pada roleId tunggal
		if ($roleId) {
			$r_row = $CI->db->get_where('roles', ['id' => $roleId])->row();
			if ($r_row) {
				$title = strtolower(trim((string) $r_row->title));
				if ($title === 'admin' || $title === 'administrator' || $title === 'superadmin' || ($title !== 'tenaga administrasi sekolah' && strpos($title, 'administrasi') === false && strpos($title, 'admin') !== false)) {
					return true;
				}
			}
		}

		return false;
	}
}



/**

 * Returns Path of view

 *

 * @param string $path - path/file info

 *

 * @return boolean

 * 

 */

if (!function_exists('viewPath')) {


	function viewPath($path)

	{

		return VIEWPATH . '/' . $path . '.php';
	}
}



/**

 * Returns Path of view

 *

 * @param string $date any format

 *

 * @return string date format Y-m-d that most mysql db supports

 * 

 */

if (!function_exists('DateFomatDb')) {



	function DateFomatDb($date)

	{

		return date('Y-m-d', strtotime($date));
	}
}



/**

 * Currency formating

 *

 * @param int/float/string $amount

 *

 * @return string $amount formated amount with currency symbol

 * 

 */

if (!function_exists('currency')) {



	function currency($amount)

	{

		return '$ ' . $amount;
	}
}



/**

 * Find & returns the vlaue if exists in db

 *

 * @param string $key key which is used to check in db - Refrence: settings table - key column

 *

 * @return string/boolean $value if exists value else false

 * 

 */

if (!function_exists('setting')) {



	function setting($key = '')

	{

		$CI = &get_instance();

		return !empty($value = $CI->settings_model->getValueByKey($key)) ? $value : false;
	}
}





/**

 * Generates teh html for breadcrumb - Supports AdminLte

 *

 * @param array $args Array of values

 * 

 */

if (!function_exists('breadcrumb')) {



	function breadcrumb($args = '')

	{

		$html = '<ol class="breadcrumb">';

		$i = 0;

		foreach ($args as $key => $value) {

			if (count($args) < $i)

				$html .= '<li><a href="' . url($key) . '">' . $value . '</a></li>';

			else

				$html .= '<li class="active">' . $value . '</li>';

			$i++;
		}





		$html .= '</ol>';

		echo $html;
	}
}





/**

 * Finds and return the ipaddres of client user

 *

 * @param array $ipaddress IpAddress

 * 

 */

if (!function_exists('ip_address')) {



	function ip_address()
	{

		$ipaddress = '';

		if (isset($_SERVER['HTTP_CLIENT_IP']))

			$ipaddress = $_SERVER['HTTP_CLIENT_IP'];

		else if (isset($_SERVER['HTTP_X_FORWARDED_FOR']))

			$ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];

		else if (isset($_SERVER['HTTP_X_FORWARDED']))

			$ipaddress = $_SERVER['HTTP_X_FORWARDED'];

		else if (isset($_SERVER['HTTP_FORWARDED_FOR']))

			$ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];

		else if (isset($_SERVER['HTTP_FORWARDED']))

			$ipaddress = $_SERVER['HTTP_FORWARDED'];

		else if (isset($_SERVER['REMOTE_ADDR']))

			$ipaddress = $_SERVER['REMOTE_ADDR'];

		else

			$ipaddress = 'UNKNOWN';

		return $ipaddress;
	}
}



/**

 * Provides the shortcodes which are available in any email template

 *

 * @return array $data Array of shortcodes

 * 

 */

if (!function_exists('getEmailShortCodes')) {



	function getEmailShortCodes()
	{



		$data = [

			'site_url' => site_url(),

			'company_name' => setting('company_name'),

		];



		return $data;
	}
}

if (!function_exists('duaKata')) {


	function duaKata($s, $limit = 2)
	{
		return preg_replace('/((\w+\W*){' . ($limit - 1) . '}(\w+))(.*)/', '${1}', $s);
	}
}

if (!function_exists('namaDuaKata')) {


	function namaDuaKata($kata, $limit = 2)
	{
		$nama2Kata = preg_replace('/((\w+\W*){' . ($limit - 1) . '}(\w+))(.*)/', '${1}', $kata);
		$jmlKata = str_word_count($kata);
		$text_array = explode(' ', $kata);
		if ($jmlKata > 2) {
			$inisial = $text_array[2];
		} else {
			$inisial = "";
		}

		$hasilInisial = mb_substr($inisial, 0, 1);
		if ($inisial == null) {
			$hasilNama = $nama2Kata;
		} else {
			$hasilNama = $nama2Kata . ' ' . $hasilInisial;
		}

		return $hasilNama;
	}
}










/**

 * Redirects with error if user doesnt have the permission to passed key/module

 *

 * @param string $code Code permissions

 * 

 * @return boolean true/false

 * 

 */

if (!function_exists('ifPermissions')) {



	function ifPermissions($code = '')
	{



		$CI = &get_instance();



		if (hasPermissions($code)) {

			return true;
		};



		redirect('errors/permission_denied');

		die;



		return false;
	}
}



/**

 * Check and return boolean if user have the permission to passed key or not

 *

 * @param string $code Code permissions

 * 

 * @return boolean true/false

 * 

 */

if (!function_exists('hasPermissions')) {



	function hasPermissions($code = '')
	{
		$CI = &get_instance();
		$userId = logged('id');
		if (!$userId) {
			return false;
		}

		// Hindari infinite recursion
		static $checking = false;
		if (!$checking && ($code === 'perangkat_pembelajaran_list' || $code === 'perangkat_pembelajaran_edit')) {
			$checking = true;
			$has_guru_perangkat = hasPermissions('menu_perangkat_guru');
			$checking = false;
			if ($has_guru_perangkat) {
				return true;
			}
		}

		if (!$checking && strpos($code, 'kokurikuler') !== false) {
			$checking = true;
			// 1. Jika admin (role 1) atau memiliki permission pembelajaran_list / menu_ekstrakurikuler
			if (logged('role') == 1 || hasPermissions('pembelajaran_list') || hasPermissions('menu_ekstrakurikuler')) {
				$checking = false;
				return true;
			}
			// 2. Jika guru adalah penanggung jawab atau pembimbing salah satu kokurikuler
			$user = $CI->db->get_where('users', ['id' => $userId])->row();
			$ptk_id = $user ? (int) $user->id_ptk : 0;
			if ($ptk_id > 0 && $CI->db->table_exists('kokurikuler')) {
				$is_koku = $CI->db->where('id_ptk_penanggung_jawab', $ptk_id)
					->or_like('id_ptk_pembimbing', '"' . $ptk_id . '"')
					->or_like('id_ptk_pembimbing', (string)$ptk_id)
					->count_all_results('kokurikuler');
				if ($is_koku > 0) {
					$checking = false;
					return true;
				}
			}
			$checking = false;
		}

		// Auto-create tabel user_permissions jika belum ada
		if (!$CI->db->table_exists('user_permissions')) {
			$CI->load->dbforge();
			$CI->dbforge->add_field([
				'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
				'user_id' => ['type' => 'INT', 'constraint' => 11],
				'permission' => ['type' => 'VARCHAR', 'constraint' => 255],
				'created_at' => ['type' => 'DATETIME', 'null' => true],
			]);
			$CI->dbforge->add_key('id', true);
			$CI->dbforge->add_key(['user_id', 'permission']);
			$CI->dbforge->create_table('user_permissions', true);
		}

		// 1. Cek hak akses individual di tabel user_permissions
		$userPerm = $CI->db->get_where('user_permissions', [
			'user_id' => $userId,
			'permission' => $code,
		])->row();
		if ($userPerm) {
			return true;
		}

		// 2. Fallback: Cek hak akses dari role (role_permissions)
		// Ambil semua role dari user_roles
		$roles = [];
		if ($CI->db->table_exists('user_roles')) {
			$userRoles = $CI->db->get_where('user_roles', ['user_id' => $userId])->result();
			foreach ($userRoles as $ur) {
				$roles[] = (int) $ur->role_id;
			}
		}

		// Fallback ke logged('role') bawaan jika user_roles kosong
		if (empty($roles)) {
			$roles[] = (int) logged('role');
		}

		// Periksa hak akses dari daftar role
		$CI->db->where_in('role', $roles);
		$CI->db->where('permission', $code);
		$count = $CI->db->count_all_results('role_permissions');

		return $count > 0;
	}
}



/**

 * Redirects with error if user doesnt have the permission to passed key/module

 *

 * @param string $code Code permissions

 * 

 * @return boolean true/false

 * 

 */

if (!function_exists('notAllowedDemo')) {



	function notAllowedDemo($url = '')
	{



		$CI = &get_instance();



		$CI->session->set_flashdata('alert-type', 'danger');

		$CI->session->set_flashdata('alert', 'This action is disabled in <strong>Demo</strong> !');



		redirect($url);



		return false;
	}
}



/**

 * Hides Some Characters in Email. Basically Used in Forget Password System

 *

 * @param string $email Email 

 * 

 * @return string

 * 

 */

if (!function_exists('obfuscate_email')) {



	function obfuscate_email($email)
	{



		$em   = explode("@", $email);

		$name = implode(array_slice($em, 0, count($em) - 1), '@');

		$len  = floor(strlen($name) / 2);



		return substr($name, 0, $len) . str_repeat('*', $len) . "@" . end($em);
	}
}





/**

 * return language code

 *

 * @return string

 * 

 */

if (!function_exists('getUserlang')) {



	function getUserlang()
	{



		return !empty(get_cookie('current_lang', true)) ? get_cookie('current_lang', true) : setting('default_lang');
	}
}





/**

 * return language code

 *

 * @return string

 * 

 */

if (!function_exists('setUserlang')) {



	function setUserlang($code)
	{



		return set_cookie('current_lang', $code, 86400 * 30);

		// set_cookie())



	}
}





function supported_languages()

{



	$supported_languages = json_decode('{

		"en":{

			"name":"English",

			"nativeName":"english"

		},

		"es":{

			"name":"Spanish",

			"nativeName":"español"

		},

		"hi":{

			"name":"Hindi",

			"nativeName":"हिन्दी"

		}

	}');





	$all_languages = json_decode('{

		"ab":{

			"name":"Abkhaz",

			"nativeName":"аҧсуа"

		},

		"aa":{

			"name":"Afar",

			"nativeName":"Afaraf"

		},

		"af":{

			"name":"Afrikaans",

			"nativeName":"Afrikaans"

		},

		"ak":{

			"name":"Akan",

			"nativeName":"Akan"

		},

		"sq":{

			"name":"Albanian",

			"nativeName":"Shqip"

		},

		"am":{

			"name":"Amharic",

			"nativeName":"አማርኛ"

		},

		"ar":{

			"name":"Arabic",

			"nativeName":"العربية"

		},

		"an":{

			"name":"Aragonese",

			"nativeName":"Aragonés"

		},

		"hy":{

			"name":"Armenian",

			"nativeName":"Հայերեն"

		},

		"as":{

			"name":"Assamese",

			"nativeName":"অসমীয়া"

		},

		"av":{

			"name":"Avaric",

			"nativeName":"авар мацӀ, магӀарул мацӀ"

		},

		"ae":{

			"name":"Avestan",

			"nativeName":"avesta"

		},

		"ay":{

			"name":"Aymara",

			"nativeName":"aymar aru"

		},

		"az":{

			"name":"Azerbaijani",

			"nativeName":"azərbaycan dili"

		},

		"bm":{

			"name":"Bambara",

			"nativeName":"bamanankan"

		},

		"ba":{

			"name":"Bashkir",

			"nativeName":"башҡорт теле"

		},

		"eu":{

			"name":"Basque",

			"nativeName":"euskara, euskera"

		},

		"be":{

			"name":"Belarusian",

			"nativeName":"Беларуская"

		},

		"bn":{

			"name":"Bengali",

			"nativeName":"বাংলা"

		},

		"bh":{

			"name":"Bihari",

			"nativeName":"भोजपुरी"

		},

		"bi":{

			"name":"Bislama",

			"nativeName":"Bislama"

		},

		"bs":{

			"name":"Bosnian",

			"nativeName":"bosanski jezik"

		},

		"br":{

			"name":"Breton",

			"nativeName":"brezhoneg"

		},

		"bg":{

			"name":"Bulgarian",

			"nativeName":"български език"

		},

		"my":{

			"name":"Burmese",

			"nativeName":"ဗမာစာ"

		},

		"ca":{

			"name":"Catalan; Valencian",

			"nativeName":"Català"

		},

		"ch":{

			"name":"Chamorro",

			"nativeName":"Chamoru"

		},

		"ce":{

			"name":"Chechen",

			"nativeName":"нохчийн мотт"

		},

		"ny":{

			"name":"Chichewa; Chewa; Nyanja",

			"nativeName":"chiCheŵa, chinyanja"

		},

		"zh":{

			"name":"Chinese",

			"nativeName":"中文 (Zhōngwén), 汉语, 漢語"

		},

		"cv":{

			"name":"Chuvash",

			"nativeName":"чӑваш чӗлхи"

		},

		"kw":{

			"name":"Cornish",

			"nativeName":"Kernewek"

		},

		"co":{

			"name":"Corsican",

			"nativeName":"corsu, lingua corsa"

		},

		"cr":{

			"name":"Cree",

			"nativeName":"ᓀᐦᐃᔭᐍᐏᐣ"

		},

		"hr":{

			"name":"Croatian",

			"nativeName":"hrvatski"

		},

		"cs":{

			"name":"Czech",

			"nativeName":"česky, čeština"

		},

		"da":{

			"name":"Danish",

			"nativeName":"dansk"

		},

		"dv":{

			"name":"Divehi; Dhivehi; Maldivian;",

			"nativeName":"ދިވެހި"

		},

		"nl":{

			"name":"Dutch",

			"nativeName":"Nederlands, Vlaams"

		},

		"en":{

			"name":"English",

			"nativeName":"English"

		},

		"eo":{

			"name":"Esperanto",

			"nativeName":"Esperanto"

		},

		"et":{

			"name":"Estonian",

			"nativeName":"eesti, eesti keel"

		},

		"ee":{

			"name":"Ewe",

			"nativeName":"Eʋegbe"

		},

		"fo":{

			"name":"Faroese",

			"nativeName":"føroyskt"

		},

		"fj":{

			"name":"Fijian",

			"nativeName":"vosa Vakaviti"

		},

		"fi":{

			"name":"Finnish",

			"nativeName":"suomi, suomen kieli"

		},

		"fr":{

			"name":"French",

			"nativeName":"français, langue française"

		},

		"ff":{

			"name":"Fula; Fulah; Pulaar; Pular",

			"nativeName":"Fulfulde, Pulaar, Pular"

		},

		"gl":{

			"name":"Galician",

			"nativeName":"Galego"

		},

		"ka":{

			"name":"Georgian",

			"nativeName":"ქართული"

		},

		"de":{

			"name":"German",

			"nativeName":"Deutsch"

		},

		"el":{

			"name":"Greek, Modern",

			"nativeName":"Ελληνικά"

		},

		"gn":{

			"name":"Guaraní",

			"nativeName":"Avañeẽ"

		},

		"gu":{

			"name":"Gujarati",

			"nativeName":"ગુજરાતી"

		},

		"ht":{

			"name":"Haitian; Haitian Creole",

			"nativeName":"Kreyòl ayisyen"

		},

		"ha":{

			"name":"Hausa",

			"nativeName":"Hausa, هَوُسَ"

		},

		"he":{

			"name":"Hebrew (modern)",

			"nativeName":"עברית"

		},

		"hz":{

			"name":"Herero",

			"nativeName":"Otjiherero"

		},

		"hi":{

			"name":"Hindi",

			"nativeName":"हिन्दी, हिंदी"

		},

		"ho":{

			"name":"Hiri Motu",

			"nativeName":"Hiri Motu"

		},

		"hu":{

			"name":"Hungarian",

			"nativeName":"Magyar"

		},

		"ia":{

			"name":"Interlingua",

			"nativeName":"Interlingua"

		},

		"id":{

			"name":"Indonesian",

			"nativeName":"Bahasa Indonesia"

		},

		"ie":{

			"name":"Interlingue",

			"nativeName":"Originally called Occidental; then Interlingue after WWII"

		},

		"ga":{

			"name":"Irish",

			"nativeName":"Gaeilge"

		},

		"ig":{

			"name":"Igbo",

			"nativeName":"Asụsụ Igbo"

		},

		"ik":{

			"name":"Inupiaq",

			"nativeName":"Iñupiaq, Iñupiatun"

		},

		"io":{

			"name":"Ido",

			"nativeName":"Ido"

		},

		"is":{

			"name":"Icelandic",

			"nativeName":"Íslenska"

		},

		"it":{

			"name":"Italian",

			"nativeName":"Italiano"

		},

		"iu":{

			"name":"Inuktitut",

			"nativeName":"ᐃᓄᒃᑎᑐᑦ"

		},

		"ja":{

			"name":"Japanese",

			"nativeName":"日本語 (にほんご／にっぽんご)"

		},

		"jv":{

			"name":"Javanese",

			"nativeName":"basa Jawa"

		},

		"kl":{

			"name":"Kalaallisut, Greenlandic",

			"nativeName":"kalaallisut, kalaallit oqaasii"

		},

		"kn":{

			"name":"Kannada",

			"nativeName":"ಕನ್ನಡ"

		},

		"kr":{

			"name":"Kanuri",

			"nativeName":"Kanuri"

		},

		"ks":{

			"name":"Kashmiri",

			"nativeName":"कश्मीरी, كشميري‎"

		},

		"kk":{

			"name":"Kazakh",

			"nativeName":"Қазақ тілі"

		},

		"km":{

			"name":"Khmer",

			"nativeName":"ភាសាខ្មែរ"

		},

		"ki":{

			"name":"Kikuyu, Gikuyu",

			"nativeName":"Gĩkũyũ"

		},

		"rw":{

			"name":"Kinyarwanda",

			"nativeName":"Ikinyarwanda"

		},

		"ky":{

			"name":"Kirghiz, Kyrgyz",

			"nativeName":"кыргыз тили"

		},

		"kv":{

			"name":"Komi",

			"nativeName":"коми кыв"

		},

		"kg":{

			"name":"Kongo",

			"nativeName":"KiKongo"

		},

		"ko":{

			"name":"Korean",

			"nativeName":"한국어 (韓國語), 조선말 (朝鮮語)"

		},

		"ku":{

			"name":"Kurdish",

			"nativeName":"Kurdî, كوردی‎"

		},

		"kj":{

			"name":"Kwanyama, Kuanyama",

			"nativeName":"Kuanyama"

		},

		"la":{

			"name":"Latin",

			"nativeName":"latine, lingua latina"

		},

		"lb":{

			"name":"Luxembourgish, Letzeburgesch",

			"nativeName":"Lëtzebuergesch"

		},

		"lg":{

			"name":"Luganda",

			"nativeName":"Luganda"

		},

		"li":{

			"name":"Limburgish, Limburgan, Limburger",

			"nativeName":"Limburgs"

		},

		"ln":{

			"name":"Lingala",

			"nativeName":"Lingála"

		},

		"lo":{

			"name":"Lao",

			"nativeName":"ພາສາລາວ"

		},

		"lt":{

			"name":"Lithuanian",

			"nativeName":"lietuvių kalba"

		},

		"lu":{

			"name":"Luba-Katanga",

			"nativeName":""

		},

		"lv":{

			"name":"Latvian",

			"nativeName":"latviešu valoda"

		},

		"gv":{

			"name":"Manx",

			"nativeName":"Gaelg, Gailck"

		},

		"mk":{

			"name":"Macedonian",

			"nativeName":"македонски јазик"

		},

		"mg":{

			"name":"Malagasy",

			"nativeName":"Malagasy fiteny"

		},

		"ms":{

			"name":"Malay",

			"nativeName":"bahasa Melayu, بهاس ملايو‎"

		},

		"ml":{

			"name":"Malayalam",

			"nativeName":"മലയാളം"

		},

		"mt":{

			"name":"Maltese",

			"nativeName":"Malti"

		},

		"mi":{

			"name":"Māori",

			"nativeName":"te reo Māori"

		},

		"mr":{

			"name":"Marathi (Marāṭhī)",

			"nativeName":"मराठी"

		},

		"mh":{

			"name":"Marshallese",

			"nativeName":"Kajin M̧ajeļ"

		},

		"mn":{

			"name":"Mongolian",

			"nativeName":"монгол"

		},

		"na":{

			"name":"Nauru",

			"nativeName":"Ekakairũ Naoero"

		},

		"nv":{

			"name":"Navajo, Navaho",

			"nativeName":"Diné bizaad, Dinékʼehǰí"

		},

		"nb":{

			"name":"Norwegian Bokmål",

			"nativeName":"Norsk bokmål"

		},

		"nd":{

			"name":"North Ndebele",

			"nativeName":"isiNdebele"

		},

		"ne":{

			"name":"Nepali",

			"nativeName":"नेपाली"

		},

		"ng":{

			"name":"Ndonga",

			"nativeName":"Owambo"

		},

		"nn":{

			"name":"Norwegian Nynorsk",

			"nativeName":"Norsk nynorsk"

		},

		"no":{

			"name":"Norwegian",

			"nativeName":"Norsk"

		},

		"ii":{

			"name":"Nuosu",

			"nativeName":"ꆈꌠ꒿ Nuosuhxop"

		},

		"nr":{

			"name":"South Ndebele",

			"nativeName":"isiNdebele"

		},

		"oc":{

			"name":"Occitan",

			"nativeName":"Occitan"

		},

		"oj":{

			"name":"Ojibwe, Ojibwa",

			"nativeName":"ᐊᓂᔑᓈᐯᒧᐎᓐ"

		},

		"cu":{

			"name":"Old Church Slavonic, Church Slavic, Church Slavonic, Old Bulgarian, Old Slavonic",

			"nativeName":"ѩзыкъ словѣньскъ"

		},

		"om":{

			"name":"Oromo",

			"nativeName":"Afaan Oromoo"

		},

		"or":{

			"name":"Oriya",

			"nativeName":"ଓଡ଼ିଆ"

		},

		"os":{

			"name":"Ossetian, Ossetic",

			"nativeName":"ирон æвзаг"

		},

		"pa":{

			"name":"Panjabi, Punjabi",

			"nativeName":"ਪੰਜਾਬੀ, پنجابی‎"

		},

		"pi":{

			"name":"Pāli",

			"nativeName":"पाऴि"

		},

		"fa":{

			"name":"Persian",

			"nativeName":"فارسی"

		},

		"pl":{

			"name":"Polish",

			"nativeName":"polski"

		},

		"ps":{

			"name":"Pashto, Pushto",

			"nativeName":"پښتو"

		},

		"pt":{

			"name":"Portuguese",

			"nativeName":"Português"

		},

		"qu":{

			"name":"Quechua",

			"nativeName":"Runa Simi, Kichwa"

		},

		"rm":{

			"name":"Romansh",

			"nativeName":"rumantsch grischun"

		},

		"rn":{

			"name":"Kirundi",

			"nativeName":"kiRundi"

		},

		"ro":{

			"name":"Romanian, Moldavian, Moldovan",

			"nativeName":"română"

		},

		"ru":{

			"name":"Russian",

			"nativeName":"русский язык"

		},

		"sa":{

			"name":"Sanskrit (Saṁskṛta)",

			"nativeName":"संस्कृतम्"

		},

		"sc":{

			"name":"Sardinian",

			"nativeName":"sardu"

		},

		"sd":{

			"name":"Sindhi",

			"nativeName":"सिन्धी, سنڌي، سندھی‎"

		},

		"se":{

			"name":"Northern Sami",

			"nativeName":"Davvisámegiella"

		},

		"sm":{

			"name":"Samoan",

			"nativeName":"gagana faa Samoa"

		},

		"sg":{

			"name":"Sango",

			"nativeName":"yângâ tî sängö"

		},

		"sr":{

			"name":"Serbian",

			"nativeName":"српски језик"

		},

		"gd":{

			"name":"Scottish Gaelic; Gaelic",

			"nativeName":"Gàidhlig"

		},

		"sn":{

			"name":"Shona",

			"nativeName":"chiShona"

		},

		"si":{

			"name":"Sinhala, Sinhalese",

			"nativeName":"සිංහල"

		},

		"sk":{

			"name":"Slovak",

			"nativeName":"slovenčina"

		},

		"sl":{

			"name":"Slovene",

			"nativeName":"slovenščina"

		},

		"so":{

			"name":"Somali",

			"nativeName":"Soomaaliga, af Soomaali"

		},

		"st":{

			"name":"Southern Sotho",

			"nativeName":"Sesotho"

		},

		"es":{

			"name":"Spanish; Castilian",

			"nativeName":"español, castellano"

		},

		"su":{

			"name":"Sundanese",

			"nativeName":"Basa Sunda"

		},

		"sw":{

			"name":"Swahili",

			"nativeName":"Kiswahili"

		},

		"ss":{

			"name":"Swati",

			"nativeName":"SiSwati"

		},

		"sv":{

			"name":"Swedish",

			"nativeName":"svenska"

		},

		"ta":{

			"name":"Tamil",

			"nativeName":"தமிழ்"

		},

		"te":{

			"name":"Telugu",

			"nativeName":"తెలుగు"

		},

		"tg":{

			"name":"Tajik",

			"nativeName":"тоҷикӣ, toğikī, تاجیکی‎"

		},

		"th":{

			"name":"Thai",

			"nativeName":"ไทย"

		},

		"ti":{

			"name":"Tigrinya",

			"nativeName":"ትግርኛ"

		},

		"bo":{

			"name":"Tibetan Standard, Tibetan, Central",

			"nativeName":"བོད་ཡིག"

		},

		"tk":{

			"name":"Turkmen",

			"nativeName":"Türkmen, Түркмен"

		},

		"tl":{

			"name":"Tagalog",

			"nativeName":"Wikang Tagalog, ᜏᜒᜃᜅ᜔ ᜆᜄᜎᜓᜄ᜔"

		},

		"tn":{

			"name":"Tswana",

			"nativeName":"Setswana"

		},

		"to":{

			"name":"Tonga (Tonga Islands)",

			"nativeName":"faka Tonga"

		},

		"tr":{

			"name":"Turkish",

			"nativeName":"Türkçe"

		},

		"ts":{

			"name":"Tsonga",

			"nativeName":"Xitsonga"

		},

		"tt":{

			"name":"Tatar",

			"nativeName":"татарча, tatarça, تاتارچا‎"

		},

		"tw":{

			"name":"Twi",

			"nativeName":"Twi"

		},

		"ty":{

			"name":"Tahitian",

			"nativeName":"Reo Tahiti"

		},

		"ug":{

			"name":"Uighur, Uyghur",

			"nativeName":"Uyƣurqə, ئۇيغۇرچە‎"

		},

		"uk":{

			"name":"Ukrainian",

			"nativeName":"українська"

		},

		"ur":{

			"name":"Urdu",

			"nativeName":"اردو"

		},

		"uz":{

			"name":"Uzbek",

			"nativeName":"zbek, Ўзбек, أۇزبېك‎"

		},

		"ve":{

			"name":"Venda",

			"nativeName":"Tshivenḓa"

		},

		"vi":{

			"name":"Vietnamese",

			"nativeName":"Tiếng Việt"

		},

		"vo":{

			"name":"Volapük",

			"nativeName":"Volapük"

		},

		"wa":{

			"name":"Walloon",

			"nativeName":"Walon"

		},

		"cy":{

			"name":"Welsh",

			"nativeName":"Cymraeg"

		},

		"wo":{

			"name":"Wolof",

			"nativeName":"Wollof"

		},

		"fy":{

			"name":"Western Frisian",

			"nativeName":"Frysk"

		},

		"xh":{

			"name":"Xhosa",

			"nativeName":"isiXhosa"

		},

		"yi":{

			"name":"Yiddish",

			"nativeName":"ייִדיש"

		},

		"yo":{

			"name":"Yoruba",

			"nativeName":"Yorùbá"

		},

		"za":{

			"name":"Zhuang, Chuang",

			"nativeName":"Saɯ cueŋƅ, Saw cuengh"

		}

	}');



	return $supported_languages;



	//    die(var_dump($list));

}


if (!function_exists('is_daftar_ulang_aktif')) {
	function is_daftar_ulang_aktif()
	{
		$status = setting('daftar_ulang_status');
		if ($status !== 'Aktif') {
			return false;
		}

		$start_date = setting('daftar_ulang_start_date');
		$end_date = setting('daftar_ulang_end_date');
		$now = date('Y-m-d H:i:s');

		if (!empty($start_date) && $now < $start_date) {
			return false;
		}

		if (!empty($end_date) && $now > $end_date) {
			return false;
		}

		return true;
	}
}

if (!function_exists('get_list_bank')) {
	function get_list_bank()
	{
		return [
			'Bank Mandiri',
			'BRI',
			'BCA',
			'BNI',
			'BSI',
			'BTN',
			'CIMB Niaga',
			'Bank Permata',
			'OCBC Indonesia',
			'Bank Danamon',
			'Panin Bank',
			'Bank SMBC Indonesia',
			'Maybank Indonesia',
			'Bank Mega',
			'DBS Indonesia',
			'Bank BJB',
			'Bank Jatim',
			'Bank Jateng',
			'Bank DKI',
			'BPD Bali',
			'HSBC Indonesia',
			'UOB Indonesia',
			'KB Bank',
			'Hana Bank',
			'ICBC Indonesia',
			'Bank Jago',
			'Allo Bank',
			'Bank Neo Commerce',
			'Bank Artha Graha',
			'Bank Muamalat'
		];
	}
}

// lang_codes();


if (!function_exists('waktu_relatif_indo')) {
	function waktu_relatif_indo($datetime)
	{
		if (empty($datetime)) {
			return '-';
		}
		$ts = is_numeric($datetime) ? (int)$datetime : strtotime((string)$datetime);
		if (!$ts) {
			return (string)$datetime;
		}
		$diff = time() - $ts;
		if ($diff < 60) {
			return 'Baru saja';
		}
		if ($diff < 3600) {
			return floor($diff / 60) . ' menit lalu';
		}
		if ($diff < 86400) {
			return floor($diff / 3600) . ' jam lalu';
		}
		if ($diff < 172800) {
			return 'Kemarin, ' . date('H:i', $ts);
		}
		if ($diff < 604800) {
			return floor($diff / 86400) . ' hari lalu';
		}
		return date('d/m/Y H:i', $ts);
	}
}

if (!function_exists('_ci_notifikasi_model')) {
	function _ci_notifikasi_model()
	{
		$CI =& get_instance();
		if (!isset($CI->notifikasi_model)) {
			$CI->load->model('Notifikasi_model', 'notifikasi_model');
		}
		return $CI->notifikasi_model;
	}
}

if (!function_exists('push_notif_user')) {
	function push_notif_user($id_user, array $data, $id_ptk = null)
	{
		return _ci_notifikasi_model()->push_to_user($id_user, $data, $id_ptk);
	}
}

if (!function_exists('push_notif_ptk')) {
	function push_notif_ptk($id_ptk, array $data)
	{
		return _ci_notifikasi_model()->push_to_ptk($id_ptk, $data);
	}
}

if (!function_exists('push_notif_role')) {
	function push_notif_role($roles, array $data, $exclude_user_id = null)
	{
		return _ci_notifikasi_model()->push_to_role($roles, $data, $exclude_user_id);
	}
}

if (!function_exists('push_notif_wali_siswa')) {
	function push_notif_wali_siswa($id_siswa, array $data)
	{
		return _ci_notifikasi_model()->push_to_wali_kelas_by_siswa($id_siswa, $data);
	}
}

if (!function_exists('push_notif_wali_pembelajaran')) {
	function push_notif_wali_pembelajaran($id_pembelajaran, array $data)
	{
		return _ci_notifikasi_model()->push_to_wali_kelas_by_pembelajaran($id_pembelajaran, $data);
	}
}

/**
 * Daftar fitur / menu sidebar untuk kontrol mode pemeliharaan (maintenance)
 */
if (!function_exists('get_sidebar_features_list')) {
	function get_sidebar_features_list()
	{
		return [
			// Portal Guru
			'guru_agenda' => [
				'title'       => 'Agenda & Jurnal Guru',
				'group'       => 'Portal Saya (Guru)',
				'icon'        => 'solar:notebook-linear',
				'controllers' => ['jurnal_guru'],
				'actions'     => ['guru' => ['agenda', 'rekap_absensi_agenda', 'pengaturan_agenda']],
				'url'         => 'guru/agenda'
			],
			'guru_nilai' => [
				'title'       => 'Nilai Siswa (Guru)',
				'group'       => 'Portal Saya (Guru)',
				'icon'        => 'solar:clipboard-list-linear',
				'controllers' => [],
				'actions'     => ['guru' => ['nilai', 'asesmen_formatif']],
				'url'         => 'guru/nilai'
			],
			'guru_jadwal' => [
				'title'       => 'Jadwal Mengajar Saya',
				'group'       => 'Portal Saya (Guru)',
				'icon'        => 'akar-icons:schedule',
				'controllers' => [],
				'actions'     => ['guru' => ['jadwal']],
				'url'         => 'guru/jadwal'
			],
			'guru_siswa' => [
				'title'       => 'Data Siswa (Guru)',
				'group'       => 'Portal Saya (Guru)',
				'icon'        => 'solar:users-group-two-rounded-linear',
				'controllers' => [],
				'actions'     => ['guru' => ['siswa']],
				'url'         => 'guru/siswa'
			],
			'perangkat_pembelajaran' => [
				'title'       => 'Perangkat Pembelajaran',
				'group'       => 'Portal Saya (Guru)',
				'icon'        => 'solar:document-add-linear',
				'controllers' => ['perangkat_pembelajaran'],
				'actions'     => ['guru' => ['perangkat', 'perangkat_detail', 'simpan_berkas', 'hapus_berkas', 'unduh_berkas']],
				'url'         => 'guru/perangkat'
			],
			'guru_gaji' => [
				'title'       => 'Penghasilan Saya (Gaji Guru)',
				'group'       => 'Portal Saya (Guru)',
				'icon'        => 'solar:wallet-money-bold',
				'controllers' => ['gaji_saya'],
				'actions'     => ['guru' => ['gaji']],
				'url'         => 'gaji_saya'
			],

			// Menu Khusus
			'walikelas' => [
				'title'       => 'Menu Wali Kelas (Rapor PTS)',
				'group'       => 'Menu Khusus',
				'icon'        => 'solar:diploma-verified-bold',
				'controllers' => ['walikelas', 'rapor_pts'],
				'actions'     => ['guru' => ['rapor_wali_kelas', 'persentase_rapor_pts']],
				'url'         => 'guru/rapor_wali_kelas'
			],
			'kepala_sekolah' => [
				'title'       => 'Menu Kepala Sekolah',
				'group'       => 'Menu Khusus',
				'icon'        => 'solar:square-academic-cap-2-bold-duotone',
				'controllers' => ['kepala_sekolah'],
				'actions'     => [],
				'url'         => 'kepala_sekolah'
			],

			// Tugas Tambahan / Modul Utama
			'kepegawaian' => [
				'title'       => 'Kepegawaian (PTK)',
				'group'       => 'Tugas Tambahan / Modul Utama',
				'icon'        => 'icon-park-outline:user-business',
				'controllers' => ['ptk', 'tugas_tambahan_ptk', 'export_ptk', 'edit_inline_ptk', 'generate_niy', 'sync_dapodik_ptk'],
				'actions'     => [],
				'url'         => 'ptk/ptk'
			],
			'kesiswaan' => [
				'title'       => 'Kesiswaan',
				'group'       => 'Tugas Tambahan / Modul Utama',
				'icon'        => 'solar:users-group-two-rounded-linear',
				'controllers' => ['siswa', 'export_siswa', 'edit_inline_siswa', 'generate_nipd', 'buku_induk_siswa', 'calon_siswa'],
				'actions'     => [],
				'url'         => 'siswa/all'
			],
			'kedisiplinan' => [
				'title'       => 'Kedisiplinan & BK',
				'group'       => 'Tugas Tambahan / Modul Utama',
				'icon'        => 'solar:shield-warning-bold',
				'controllers' => ['kedisiplinan', 'konseling', 'bk'],
				'actions'     => [],
				'url'         => 'kedisiplinan'
			],
			'pembelajaran' => [
				'title'       => 'Pembelajaran & Kurikulum',
				'group'       => 'Tugas Tambahan / Modul Utama',
				'icon'        => 'solar:notebook-linear',
				'controllers' => ['pembelajaran', 'jadwal_pelajaran', 'kalender_pendidikan', 'kokurikuler', 'ekstrakurikuler', 'kelas_jauh', 'tahun_pelajaran', 'tutup_semester', 'agenda_pembelajaran'],
				'actions'     => [],
				'url'         => 'pembelajaran'
			],
			'nilai_siswa' => [
				'title'       => 'Nilai Siswa (Admin/TAS)',
				'group'       => 'Tugas Tambahan / Modul Utama',
				'icon'        => 'solar:clipboard-list-linear',
				'controllers' => ['nilai_siswa', 'rapor'],
				'actions'     => [],
				'url'         => 'nilai_siswa'
			],
			'kepanitiaan' => [
				'title'       => 'Kepanitiaan',
				'group'       => 'Tugas Tambahan / Modul Utama',
				'icon'        => 'solar:users-group-rounded-bold',
				'controllers' => ['kepanitiaan'],
				'actions'     => [],
				'url'         => 'kepanitiaan'
			],
			'presensi' => [
				'title'       => 'Presensi / Absensi',
				'group'       => 'Tugas Tambahan / Modul Utama',
				'icon'        => 'solar:calendar-date-bold',
				'controllers' => ['presensi', 'fingerprint_bridge'],
				'actions'     => [],
				'url'         => 'presensi'
			],
			'persuratan' => [
				'title'       => 'Persuratan',
				'group'       => 'Tugas Tambahan / Modul Utama',
				'icon'        => 'solar:letter-bold',
				'controllers' => ['surat'],
				'actions'     => [],
				'url'         => 'surat/surat_masuk'
			],
			'pencetakan' => [
				'title'       => 'Pencetakan Dokumen',
				'group'       => 'Tugas Tambahan / Modul Utama',
				'icon'        => 'solar:printer-bold',
				'controllers' => ['pencetakan'],
				'actions'     => [],
				'url'         => 'pencetakan'
			],
			'penggajian' => [
				'title'       => 'Penggajian Guru & TAS',
				'group'       => 'Tugas Tambahan / Modul Utama',
				'icon'        => 'solar:wallet-money-bold',
				'controllers' => ['penggajian'],
				'actions'     => [],
				'url'         => 'penggajian'
			],
			'kepesantrenan' => [
				'title'       => 'Kepesantrenan',
				'group'       => 'Tugas Tambahan / Modul Utama',
				'icon'        => 'solar:moon-stars-bold',
				'controllers' => ['kepesantrenan'],
				'actions'     => [],
				'url'         => 'kepesantrenan'
			],
			'sarpras' => [
				'title'       => 'Sarpras',
				'group'       => 'Tugas Tambahan / Modul Utama',
				'icon'        => 'solar:box-minimalistic-bold',
				'controllers' => ['sarpras'],
				'actions'     => [],
				'url'         => 'sarpras'
			],
			'alumni' => [
				'title'       => 'Alumni',
				'group'       => 'Tugas Tambahan / Modul Utama',
				'icon'        => 'solar:user-speak-rounded-bold',
				'controllers' => ['alumni'],
				'actions'     => [],
				'url'         => 'alumni'
			],
			'master_data' => [
				'title'       => 'Master Data',
				'group'       => 'Tugas Tambahan / Modul Utama',
				'icon'        => 'solar:database-bold',
				'controllers' => ['master', 'lembaga', 'mapel', 'master_tugas_tambahan'],
				'actions'     => [],
				'url'         => 'master'
			],
		];
	}
}

if (!function_exists('get_feature_maintenance_setting')) {
	function get_feature_maintenance_setting()
	{
		$raw = setting('feature_maintenance');
		if (empty($raw)) {
			return [];
		}
		if (is_array($raw)) {
			return $raw;
		}
		$decoded = json_decode($raw, true);
		return is_array($decoded) ? $decoded : [];
	}
}

if (!function_exists('is_feature_maintenance_active')) {
	function is_feature_maintenance_active($key)
	{
		$features = get_feature_maintenance_setting();
		return !empty($features[$key]);
	}
}

if (!function_exists('is_feature_in_maintenance')) {
	function is_feature_in_maintenance($key)
	{
		return is_feature_maintenance_active($key);
	}
}

if (!function_exists('check_current_feature_maintenance')) {
	function check_current_feature_maintenance($class = null, $method = null)
	{
		$CI =& get_instance();
		if ($class === null) {
			$class = strtolower((string) $CI->router->fetch_class());
		} else {
			$class = strtolower((string) $class);
		}
		if ($method === null) {
			$method = strtolower((string) $CI->router->fetch_method());
		} else {
			$method = strtolower((string) $method);
		}

		$all_features = get_sidebar_features_list();
		$maint_setting = get_feature_maintenance_setting();

		if (empty($maint_setting)) {
			return false;
		}

		foreach ($all_features as $key => $feat) {
			if (empty($maint_setting[$key])) {
				continue;
			}

			// Check controllers
			if (!empty($feat['controllers']) && in_array($class, $feat['controllers'], true)) {
				return ['key' => $key, 'title' => $feat['title']];
			}

			// Check actions (e.g. for shared controller like 'guru')
			if (!empty($feat['actions']) && isset($feat['actions'][$class])) {
				foreach ($feat['actions'][$class] as $prefix) {
					if ($method === $prefix || strpos($method, $prefix) === 0) {
						return ['key' => $key, 'title' => $feat['title']];
					}
				}
			}
		}

		return false;
	}
}

if (!function_exists('sidebar_maintenance_badge')) {
	function sidebar_maintenance_badge($key)
	{
		if (!is_feature_maintenance_active($key)) {
			return '';
		}
		if (is_admin_user()) {
			return '<span class="badge bg-warning-50 text-warning-700 border border-warning-300 rounded-pill ms-auto me-2 px-6 py-2" style="font-size: 9px; line-height: 1;" title="Sedang ditutup untuk umum (Maintenance)">Maint</span>';
		} else {
			return '<span class="badge bg-warning-600 text-white rounded-pill ms-auto me-2 px-6 py-2" style="font-size: 9px; line-height: 1;">Perbaikan</span>';
		}
	}
}
