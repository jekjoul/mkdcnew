<?php
defined('BASEPATH') or exit('No direct script access allowed');

class GoogleDrive_Helper
{
    protected $CI;

    public function __construct()
    {
        $this->CI = get_instance();
    }

    /**
     * Cek apakah mode sentralisasi Google Drive sekolah diaktifkan
     */
    public function isCentralEnabled()
    {
        return setting('google_drive_central_enabled') !== '0';
    }

    /**
     * Cek apakah akun Google Drive sekolah telah terhubung dan memiliki token
     */
    public function isSchoolConnected()
    {
        $school_refresh_token = setting('google_drive_school_refresh_token');
        $school_access_token = setting('google_drive_school_access_token');
        return !empty($school_refresh_token) || !empty($school_access_token);
    }

    /**
     * Alias for ensureFolderStructure for backward and controller compatibility
     */
    public function ensureSchoolRootFolder($accessToken = null)
    {
        return $this->ensureFolderStructure($accessToken);
    }

    /**
     * Dapatkan ringkasan status koneksi Google Drive Sekolah Terpusat
     */
    public function checkSchoolDriveStatus()
    {
        $refresh_token = setting('google_drive_school_refresh_token');
        $access_token = setting('google_drive_school_access_token');
        $expires_at = (int)setting('google_drive_school_token_expires_at');
        $email = setting('google_drive_school_account_email');
        $folder_id = setting('google_drive_school_root_folder_id');

        $has_refresh = !empty($refresh_token);
        $has_access = !empty($access_token);
        $is_expired = empty($expires_at) || ($expires_at <= time());
        $remaining = max(0, $expires_at - time());
        $access_token_valid = $has_access && !$is_expired;

        if (!$has_refresh && !$has_access) {
            $desc = 'Akun Google Drive Sekolah belum dihubungkan. Klik tombol Hubungkan untuk mengaktifkan sentralisasi berkas.';
            return [
                'connected' => false,
                'status' => 'not_connected',
                'badge_class' => 'bg-danger-600',
                'badge_text' => 'Belum Terhubung',
                'description' => $desc,
                'message' => $desc,
                'email' => $email,
                'folder_id' => $folder_id,
                'has_refresh' => false,
                'has_refresh_token' => false,
                'access_token_valid' => false,
                'token_remaining_seconds' => 0,
                'token_valid' => false
            ];
        }

        if ($has_refresh) {
            $desc = 'Akun Google Drive Sekolah terhubung dengan otorisasi offline (auto-refresh token aktif).';
            return [
                'connected' => true,
                'status' => 'connected',
                'badge_class' => 'bg-success-600',
                'badge_text' => 'Terhubung',
                'description' => $desc,
                'message' => $desc,
                'email' => $email,
                'folder_id' => $folder_id,
                'has_refresh' => true,
                'has_refresh_token' => true,
                'access_token_valid' => $access_token_valid,
                'token_remaining_seconds' => $remaining,
                'token_valid' => true
            ];
        }

        if ($has_access && !$is_expired) {
            $desc = 'Token akses aktif, namun refresh token belum tersimpan. Hubungkan ulang akun untuk otorisasi permanen.';
            return [
                'connected' => true,
                'status' => 'connected_temporary',
                'badge_class' => 'bg-success-600',
                'badge_text' => 'Terhubung (Sementara)',
                'description' => $desc,
                'message' => $desc,
                'email' => $email,
                'folder_id' => $folder_id,
                'has_refresh' => false,
                'has_refresh_token' => false,
                'access_token_valid' => true,
                'token_remaining_seconds' => $remaining,
                'token_valid' => true
            ];
        }

        $desc = 'Token akses telah kedaluwarsa dan refresh token tidak ditemukan. Silakan hubungkan ulang akun.';
        return [
            'connected' => false,
            'status' => 'expired',
            'badge_class' => 'bg-warning-600',
            'badge_text' => 'Sesi Kedaluwarsa',
            'description' => $desc,
            'message' => $desc,
            'email' => $email,
            'folder_id' => $folder_id,
            'has_refresh' => false,
            'has_refresh_token' => false,
            'access_token_valid' => false,
            'token_remaining_seconds' => 0,
            'token_valid' => false
        ];
    }

    /**
     * Live test connection to Google Drive API
     */
    public function testConnection()
    {
        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            return [
                'success' => false,
                'error' => 'Token Google Drive Sekolah tidak tersedia atau sudah kedaluwarsa. Harap hubungkan ulang akun Google Drive Sekolah.'
            ];
        }

        $ch = curl_init('https://www.googleapis.com/drive/v3/about?fields=user,storageQuota');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $output = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!$output || $http_code >= 400) {
            $err = json_decode($output, true);
            $msg = isset($err['error']['message']) ? $err['error']['message'] : ('HTTP ' . $http_code . ' gagal mengakses Google Drive API');
            return [
                'success' => false,
                'error' => $msg
            ];
        }

        $data = json_decode($output, true);
        $user = isset($data['user']) ? $data['user'] : [];
        $email = isset($user['emailAddress']) ? $user['emailAddress'] : '';
        $displayName = isset($user['displayName']) ? $user['displayName'] : '';
        $quota = isset($data['storageQuota']) ? $data['storageQuota'] : [];

        if (!empty($email)) {
            $this->CI->load->model('settings_model');
            $this->CI->settings_model->updateByKey('google_drive_school_account_email', $email);
        }

        return [
            'success' => true,
            'email' => $email,
            'name' => $displayName,
            'quota' => $quota
        ];
    }

    /**
     * Check if active Google OAuth access token is valid and not expired
     * Dalam mode sentralisasi: hanya memverifikasi koneksi Google Drive sekolah (guru tidak perlu login drive perorangan)
     */
    public function isTokenValid()
    {
        $token = $this->getAccessToken();
        return !empty($token);
    }

    /**
     * Alias for isTokenValid for compatibility
     */
    public function isClientValid()
    {
        return $this->isTokenValid();
    }

    /**
     * Dapatkan pesan error penolakan aksi sesuai konteks konfigurasi Google Drive
     */
    public function getTokenErrorMessage($action = 'Aksi')
    {
        if ($this->isCentralEnabled()) {
            if (!$this->isSchoolConnected()) {
                return "{$action} ditolak: Akun Google Drive Sekolah belum terhubung. Silakan hubungi Administrator untuk menghubungkan akun Google Drive Sekolah di menu Pengaturan.";
            }
            return "{$action} ditolak: Sesi otorisasi Google Drive Sekolah kedaluwarsa atau tidak valid. Silakan hubungi Administrator untuk memperbarui koneksi di menu Pengaturan.";
        }
        return "{$action} ditolak: Masa berlaku token Google Drive Anda telah habis atau belum login Google. Silakan Logout akun Anda terlebih dahulu, kemudian Login kembali menggunakan Google.";
    }

    /**
     * Ambil Access Token khusus Akun Google Drive Sekolah Terpusat (auto-refresh jika perlu)
     */
    public function getCentralAccessToken()
    {
        $school_refresh_token = setting('google_drive_school_refresh_token');
        $school_access_token = setting('google_drive_school_access_token');
        $school_expires_at = (int)setting('google_drive_school_token_expires_at');

        if (empty($school_refresh_token) && empty($school_access_token)) {
            return null;
        }

        // Jika access token sekolah masih valid (> 60 detik buffer)
        if (!empty($school_access_token) && ($school_expires_at > (time() + 60))) {
            return $school_access_token;
        }

        // Jika ada refresh token sekolah, perbarui token secara otomatis
        if (!empty($school_refresh_token)) {
            $refreshed = $this->refreshSchoolAccessToken();
            if ($refreshed) {
                return $refreshed;
            }
        }

        // Fallback jika belum kedaluwarsa penuh
        if (!empty($school_access_token) && ($school_expires_at > time())) {
            return $school_access_token;
        }

        return null;
    }

    /**
     * Refresh School Google Drive access token using refresh token
     */
    public function refreshSchoolAccessToken()
    {
        $this->CI->load->config('google_oauth');
        $this->CI->load->model('settings_model');

        $client_id = setting('google_client_id') ? setting('google_client_id') : $this->CI->config->item('google_oauth_client_id');
        $client_secret = setting('google_client_secret');
        $refresh_token = setting('google_drive_school_refresh_token');

        if (empty($client_id) || empty($client_secret) || empty($refresh_token)) {
            return null;
        }

        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'client_id' => $client_id,
            'client_secret' => $client_secret,
            'refresh_token' => $refresh_token,
            'grant_type' => 'refresh_token'
        ]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);

        $output = curl_exec($ch);
        curl_close($ch);

        if (!$output) {
            return null;
        }

        $res = json_decode($output, true);
        if (!empty($res['access_token'])) {
            $new_token = $res['access_token'];
            $expires_in = isset($res['expires_in']) ? (int)$res['expires_in'] : 3600;
            $expires_at = time() + $expires_in;

            $this->CI->settings_model->updateByKey('google_drive_school_access_token', $new_token);
            $this->CI->settings_model->updateByKey('google_drive_school_token_expires_at', (string)$expires_at);

            return $new_token;
        }

        return null;
    }

    /**
     * Create a Google Doc from HTML content directly and upload to Google Drive
     */
    public function createGoogleDocFromHtml($filename, $html, $tahun_pelajaran = null, $userEmail = null)
    {
        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            return ['error' => $this->getTokenErrorMessage('Pembuatan dokumen Google Doc')];
        }

        $clean_name = $filename;
        if (strpos($clean_name, '.docx') === false) {
            $clean_name .= '.docx';
        }

        $word_html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">'
                   . '<head><meta charset="utf-8"><title>' . html_escape(str_replace('.docx', '', $clean_name)) . '</title>'
                   . '<style>body { font-family: "Calibri", sans-serif; font-size: 11pt; line-height: 1.5; } h1 { font-size: 18pt; color: #1f4e78; } h2 { font-size: 14pt; color: #2e74b5; } h3 { font-size: 12pt; color: #5b9bd5; } table { border-collapse: collapse; width: 100%; margin: 12px 0; } th, td { border: 1px solid #a6a6a6; padding: 8px; text-align: left; } th { background-color: #f2f2f2; }</style></head>'
                   . '<body>' . $html . '</body></html>';

        $tempPath = sys_get_temp_dir() . '/' . uniqid('gdoc_') . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $clean_name);
        file_put_contents($tempPath, $word_html);

        $res = $this->uploadFile($tempPath, $clean_name, 'application/msword', true, $tahun_pelajaran, $userEmail);

        if (is_file($tempPath)) {
            @unlink($tempPath);
        }

        return $res;
    }

    /**
     * Get remaining seconds before token expires
     */
    public function getTokenRemainingSeconds()
    {
        $token = $this->getAccessToken();
        if (empty($token)) {
            return 0;
        }

        $central_enabled = setting('google_drive_central_enabled');
        if ($central_enabled !== '0' && setting('google_drive_school_refresh_token')) {
            return 86400;
        }

        $expires_at = (int)setting('google_drive_school_token_expires_at');
        if (empty($expires_at)) {
            $expires_at = $this->CI->session->userdata('google_token_expires_at');
        }
        if (empty($expires_at)) {
            return 3600;
        }
        return max(0, $expires_at - time());
    }

    /**
     * Get or refresh Access Token: Prioritas Akun Sekolah Terpusat, Fallback ke Sesi Pengguna
     */
    public function getAccessToken()
    {
        $this->CI->load->config('google_oauth');

        // 1. Jika mode sentralisasi aktif, gunakan khusus Akun Google Drive Sekolah Terpusat
        if ($this->isCentralEnabled()) {
            return $this->getCentralAccessToken();
        }

        // 2. Fallback mode perorangan legacy: Gunakan Sesi Pengguna Lokal (jika ada)
        $user_access_token = $this->CI->session->userdata('google_access_token');
        if (!empty($user_access_token)) {
            $user_expires_at = $this->CI->session->userdata('google_token_expires_at');
            if (!empty($user_expires_at) && time() >= ($user_expires_at - 30)) {
                $this->CI->session->unset_userdata('google_access_token');
                $this->CI->session->unset_userdata('google_token_expires_at');
                return null;
            }
            return $user_access_token;
        }

        return null;
    }

    /**
     * Upload local file to Google Drive and convert to Google Doc/Sheet if requested
     */
    public function uploadFile($filepath, $filename, $mimeType, $convertToGoogleDoc = true, $tahun_pelajaran = null, $userEmail = null)
    {
        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            return ['error' => $this->getTokenErrorMessage('Unggah berkas ke Google Drive')];
        }

        // Map mime type to Google Docs format
        $targetMime = null;
        if ($convertToGoogleDoc) {
            if (strpos($mimeType, 'word') !== false || strpos($filename, '.docx') !== false) {
                $targetMime = 'application/vnd.google-apps.document'; // Convert to Google Docs
            } elseif (strpos($mimeType, 'excel') !== false || strpos($filename, '.xlsx') !== false) {
                $targetMime = 'application/vnd.google-apps.spreadsheet'; // Convert to Google Sheets
            }
        }

        // Dapatkan / Buat Subfolder Tahun Pelajaran di dalam folder "Datacenter Jangan dihapus"
        $folderId = $this->getOrCreateFolderId($accessToken, $tahun_pelajaran);

        // Standarisasi nama file di Google Drive: jika dikonversi ke Google Doc/Sheet, hilangkan ekstensi ganda
        $driveFileName = $filename;
        if ($targetMime) {
            $driveFileName = preg_replace('/\.(docx|xlsx|doc|xls)$/i', '', $filename);
        }

        $metadata = [
            'name' => $driveFileName
        ];
        if ($targetMime) {
            $metadata['mimeType'] = $targetMime;
        }
        if ($folderId) {
            $metadata['parents'] = [$folderId];
        }

        $metadataJson = json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $fileBytes = is_readable($filepath) ? file_get_contents($filepath) : false;
        if ($metadataJson === false || $fileBytes === false) {
            return ['error' => 'Metadata atau file DOCX tidak valid.'];
        }

        // Resumable upload: hindari multipart parser Google yang sering mengembalikan 400.
        $endpoint = 'https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable&supportsAllDrives=true';
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $metadataJson,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json; charset=UTF-8',
                'X-Upload-Content-Type: ' . $mimeType,
                'X-Upload-Content-Length: ' . strlen($fileBytes)
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 30
        ]);
        $sessionResponse = curl_exec($ch);
        $sessionCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        $uploadUrl = '';
        foreach (curl_getinfo($ch) as $key => $value) {
            if (strtolower($key) === 'redirect_url') $uploadUrl = $value;
        }
        // cURL tidak expose response headers tanpa callback; ambil Location melalui header mode.
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $metadataJson, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken, 'Content-Type: application/json; charset=UTF-8', 'X-Upload-Content-Type: ' . $mimeType, 'X-Upload-Content-Length: ' . strlen($fileBytes)], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false, CURLOPT_TIMEOUT => 30]);
        $raw = curl_exec($ch); $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE); $sessionCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); $curlError = curl_error($ch); curl_close($ch);
        $headers = substr($raw, 0, $headerSize); $sessionResponse = substr($raw, $headerSize);
        if (!preg_match('/^Location:\s*(.+)$/mi', $headers, $match)) {
            $detail = json_decode($sessionResponse, true); $message = $detail['error']['message'] ?? trim($sessionResponse) ?: ($curlError ?: 'Gagal membuat sesi upload Google Drive.');
            log_message('error', 'Google Drive resumable init failed http=' . $sessionCode . ' message=' . $message);
            return ['error' => $message, 'http_code' => $sessionCode];
        }
        $uploadUrl = trim($match[1]);
        $ch = curl_init($uploadUrl);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => 'PUT', CURLOPT_POSTFIELDS => $fileBytes, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken, 'Content-Type: ' . $mimeType, 'Content-Length: ' . strlen($fileBytes), 'Content-Range: bytes 0-' . (strlen($fileBytes) - 1) . '/' . strlen($fileBytes)], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false, CURLOPT_TIMEOUT => 60]);
        $output = curl_exec($ch); $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); $curlError = curl_error($ch); curl_close($ch);
        if (!$output) return ['error' => 'Upload Google Drive gagal' . ($curlError ? ': ' . $curlError : '.'), 'http_code' => $httpCode];
        $res = json_decode($output, true);
        if (isset($res['error'])) {
            $message = $res['error']['message'] ?? 'Google Drive API error';
            log_message('error', 'Google Drive resumable upload failed http=' . $httpCode . ' body=' . substr($output, 0, 2000));
            return ['error' => $message, 'http_code' => $httpCode];
        }

        // Set file permissions so anyone with the link can edit/view (and teacher account has direct editor access)
        if (isset($res['id'])) {
            $this->setPermissions($res['id'], $accessToken, $userEmail);
        }

        return $res;
    }

    /**
     * Update Google Docs document style to Landscape orientation
     */
    public function setDocumentLandscape($fileId)
    {
        if (empty($fileId)) return false;

        $accessToken = $this->getAccessToken();
        if (!$accessToken) return false;

        // A4 Landscape: width = 841.89 PT (297 mm), height = 595.28 PT (210 mm)
        $url = "https://docs.googleapis.com/v1/documents/{$fileId}:batchUpdate";
        $data = [
            'requests' => [
                [
                    'updateDocumentStyle' => [
                        'documentStyle' => [
                            'pageSize' => [
                                'width' => ['magnitude' => 841.89, 'unit' => 'PT'],
                                'height' => ['magnitude' => 595.28, 'unit' => 'PT']
                            ],
                            'marginTop' => ['magnitude' => 36.0, 'unit' => 'PT'],
                            'marginBottom' => ['magnitude' => 36.0, 'unit' => 'PT'],
                            'marginLeft' => ['magnitude' => 36.0, 'unit' => 'PT'],
                            'marginRight' => ['magnitude' => 36.0, 'unit' => 'PT']
                        ],
                        'fields' => 'pageSize,marginTop,marginBottom,marginLeft,marginRight'
                    ]
                ]
            ]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $output = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ($http_code === 200);
    }

    /**
     * Dapatkan atau buat hierarki folder Google Drive:
     * Folder Utama: "Datacenter Jangan dihapus"
     * Subfolder: "[Tahun Pelajaran]" (contoh: "Tahun Pelajaran 2026-2027" atau "2026-2027")
     */
    public function getOrCreateFolderId($accessToken, $tahun_pelajaran = null)
    {
        $rootFolderName = setting('google_drive_school_root_folder_name');
        if (empty($rootFolderName)) {
            $rootFolderName = 'Datacenter Jangan dihapus';
        }

        $rootFolderId = $this->getOrCreateRootFolderId($accessToken, $rootFolderName);
        if (!$rootFolderId) {
            return null;
        }

        // Tentukan tahun pelajaran (dari parameter atau aktif dari database)
        if (empty($tahun_pelajaran)) {
            $active_ta = $this->CI->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
            $tahun_pelajaran = $active_ta ? $active_ta->tahun_pelajaran : date('Y');
        }

        return $this->getOrCreateSubFolderId($accessToken, $rootFolderId, $tahun_pelajaran);
    }

    /**
     * Dapatkan atau buat folder induk (root) "Datacenter Jangan dihapus"
     */
    public function getOrCreateRootFolderId($accessToken, $rootFolderName = 'Datacenter Jangan dihapus')
    {
        // 1. Cek cached ID dari setting
        $savedId = setting('google_drive_school_root_folder_id');
        if (!empty($savedId)) {
            $ch = curl_init("https://www.googleapis.com/drive/v3/files/{$savedId}?fields=id,name,trashed&supportsAllDrives=true");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $check = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($http_code === 200 && $check) {
                $meta = json_decode($check, true);
                if (!empty($meta['id']) && empty($meta['trashed'])) {
                    return $meta['id'];
                }
            }
        }

        // 2. Cari berdasarkan nama folder
        $q = "mimeType='application/vnd.google-apps.folder' and name='" . addslashes($rootFolderName) . "' and trashed=false";
        $url = "https://www.googleapis.com/drive/v3/files?q=" . urlencode($q) . "&fields=files(id,name)&supportsAllDrives=true&includeItemsFromAllDrives=true";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $output = curl_exec($ch);
        curl_close($ch);

        if ($output) {
            $res = json_decode($output, true);
            if (!empty($res['files'][0]['id'])) {
                $foundId = $res['files'][0]['id'];
                $this->CI->load->model('settings_model');
                $this->CI->settings_model->updateByKey('google_drive_school_root_folder_id', $foundId);
                return $foundId;
            }
        }

        // 3. Jika belum ada, buat folder induk baru
        $url = "https://www.googleapis.com/drive/v3/files?supportsAllDrives=true";
        $data = [
            'name' => $rootFolderName,
            'mimeType' => 'application/vnd.google-apps.folder'
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $output = curl_exec($ch);
        curl_close($ch);

        if ($output) {
            $res = json_decode($output, true);
            if (isset($res['id'])) {
                $this->setPermissions($res['id'], $accessToken);
                $this->CI->load->model('settings_model');
                $this->CI->settings_model->updateByKey('google_drive_school_root_folder_id', $res['id']);
                return $res['id'];
            }
        }

        return null;
    }

    /**
     * Dapatkan atau buat subfolder tahun pelajaran didalam folder induk
     */
    public function getOrCreateSubFolderId($accessToken, $rootFolderId, $tahun_pelajaran)
    {
        $clean_ta = str_replace('/', '-', trim($tahun_pelajaran));
        $raw_ta = trim($tahun_pelajaran);
        $formal_ta = 'Tahun Pelajaran ' . $clean_ta;

        // Cari subfolder tahun pelajaran di dalam root folder
        $q = "mimeType='application/vnd.google-apps.folder' and '{$rootFolderId}' in parents and (name='" . addslashes($formal_ta) . "' or name='" . addslashes($clean_ta) . "' or name='" . addslashes($raw_ta) . "') and trashed=false";
        $url = "https://www.googleapis.com/drive/v3/files?q=" . urlencode($q) . "&fields=files(id,name)&supportsAllDrives=true&includeItemsFromAllDrives=true";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $output = curl_exec($ch);
        curl_close($ch);

        if ($output) {
            $res = json_decode($output, true);
            if (!empty($res['files'][0]['id'])) {
                return $res['files'][0]['id'];
            }
        }

        // Buat subfolder baru jika belum ada (gunakan format Tahun Pelajaran 2026-2027)
        $url = "https://www.googleapis.com/drive/v3/files?supportsAllDrives=true";
        $data = [
            'name' => $formal_ta,
            'mimeType' => 'application/vnd.google-apps.folder',
            'parents' => [$rootFolderId]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $output = curl_exec($ch);
        curl_close($ch);

        if ($output) {
            $res = json_decode($output, true);
            if (isset($res['id'])) {
                $this->setPermissions($res['id'], $accessToken);
                return $res['id'];
            }
        }

        return $rootFolderId;
    }

    /**
     * Memastikan struktur folder root dan subfolder tahun pelajaran aktif siap digunakan
     */
    public function ensureFolderStructure($accessToken = null)
    {
        if (!$accessToken) {
            $accessToken = $this->getAccessToken();
        }
        if (!$accessToken) {
            return ['success' => false, 'error' => 'Token Google Drive tidak tersedia. Silakan hubungkan akun Google Drive Sekolah.'];
        }

        $rootFolderName = setting('google_drive_school_root_folder_name') ?: 'Datacenter Jangan dihapus';
        $rootFolderId = $this->getOrCreateRootFolderId($accessToken, $rootFolderName);
        if (!$rootFolderId) {
            return ['success' => false, 'error' => 'Gagal membuat/menemukan folder utama "' . $rootFolderName . '".'];
        }

        $active_ta = $this->CI->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
        $tahun_pelajaran = $active_ta ? $active_ta->tahun_pelajaran : date('Y');
        $subFolderId = $this->getOrCreateSubFolderId($accessToken, $rootFolderId, $tahun_pelajaran);

        return [
            'success' => true,
            'root_folder_id' => $rootFolderId,
            'root_folder_name' => $rootFolderName,
            'sub_folder_id' => $subFolderId,
            'tahun_pelajaran' => $tahun_pelajaran
        ];
    }

    /**
     * Set permission: anyone with link can write (edit) dan beri hak akses writer ke akun guru
     */
    public function setPermissions($fileId, $accessToken = null, $userEmail = null)
    {
        if (empty($fileId)) {
            return false;
        }

        if (!$accessToken) {
            $accessToken = $this->getAccessToken();
        }
        if (!$accessToken) {
            return false;
        }

        $url = "https://www.googleapis.com/drive/v3/files/{$fileId}/permissions?supportsAllDrives=true";

        // 1. Opsi Publik: Siapa saja yang memiliki tautan dapat mengedit (writer)
        $data = [
            'role' => 'writer',
            'type' => 'anyone'
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_exec($ch);
        curl_close($ch);

        // 2. Beri hak akses writer (editor) langsung ke akun Google guru yang sedang login atau bersangkutan
        $emails = [];
        if (!empty($userEmail) && filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
            $emails[] = strtolower(trim($userEmail));
        }

        if (function_exists('logged')) {
            $login_email = logged('email');
            if (!empty($login_email) && filter_var($login_email, FILTER_VALIDATE_EMAIL)) {
                $emails[] = strtolower(trim($login_email));
            }

            $id_ptk = logged('id_ptk');
            if (!empty($id_ptk)) {
                $ptk = $this->CI->db->select('email')->where('id_ptk', (int)$id_ptk)->get('ptk')->row();
                if (!empty($ptk) && !empty($ptk->email) && filter_var($ptk->email, FILTER_VALIDATE_EMAIL)) {
                    $emails[] = strtolower(trim($ptk->email));
                }
            }
        }

        $school_email = strtolower(trim((string)setting('google_drive_school_account_email')));
        $emails = array_values(array_unique(array_filter($emails)));

        foreach ($emails as $email) {
            if ($email === $school_email) {
                continue;
            }

            $user_data = [
                'role' => 'writer',
                'type' => 'user',
                'emailAddress' => $email
            ];

            $ch = curl_init($url . '&sendNotificationEmail=false');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($user_data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            curl_exec($ch);
            curl_close($ch);
        }

        return true;
    }

    /**
     * Download/export file from Google Drive to local server path
     */
    public function downloadGoogleFile($fileId, $localPath, $isXlsx = false)
    {
        if (empty($fileId)) return false;

        $accessToken = $this->getAccessToken();
        if ($accessToken) {
            // If converted to Google Doc/Sheet, we must export it with target mime type
            $exportMime = $isXlsx 
                ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' 
                : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

            $url = "https://www.googleapis.com/drive/v3/files/{$fileId}/export?mimeType=" . urlencode($exportMime);

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            $data = curl_exec($ch);
            
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($http_code === 200 && $data) {
                file_put_contents($localPath, $data);
                return true;
            }

            // Fallback for raw binary files (not converted to Google Docs)
            $alt_url = "https://www.googleapis.com/drive/v3/files/{$fileId}?alt=media";
            $ch = curl_init($alt_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            $alt_data = curl_exec($ch);
            $alt_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($alt_code === 200 && $alt_data) {
                file_put_contents($localPath, $alt_data);
                return true;
            }
        }

        // Public Fallback: Files created by GoogleDrive_Helper have public permissions set
        $publicExportUrl = $isXlsx 
            ? "https://docs.google.com/spreadsheets/d/{$fileId}/export?format=xlsx" 
            : "https://docs.google.com/document/d/{$fileId}/export?format=docx";

        $ch = curl_init($publicExportUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');
        $publicData = curl_exec($ch);
        $publicCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($publicCode === 200 && !empty($publicData) && strlen($publicData) > 500) {
            file_put_contents($localPath, $publicData);
            return true;
        }

        // Secondary public download fallback
        $publicDlUrl = "https://drive.google.com/uc?export=download&id=" . urlencode($fileId);
        $ch = curl_init($publicDlUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');
        $ucData = curl_exec($ch);
        $ucCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($ucCode === 200 && !empty($ucData) && strlen($ucData) > 500) {
            file_put_contents($localPath, $ucData);
            return true;
        }

        return false;
    }

    /**
     * Delete file from Google Drive (permanent delete, fallback to trash if 403)
     */
    public function deleteFile($fileId)
    {
        if (empty($fileId)) return false;

        // Extract ID if full Google Drive/Docs URL was passed
        if (preg_match('/[-\w]{25,}/', $fileId, $matches)) {
            $fileId = $matches[0];
        }

        $accessToken = $this->getAccessToken();
        if (!$accessToken || !$fileId) return false;

        // 1. Try permanent deletion
        $ch = curl_init("https://www.googleapis.com/drive/v3/files/{$fileId}?supportsAllDrives=true");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $output = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code === 200 || $http_code === 204 || $http_code === 404) {
            return true;
        }

        // 2. Fallback: If 403 (insufficient permissions for permanent delete), move to trash
        if ($http_code === 403) {
            $ch = curl_init("https://www.googleapis.com/drive/v3/files/{$fileId}?supportsAllDrives=true");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['trashed' => true]));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            $trash_output = curl_exec($ch);
            $trash_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return ($trash_code === 200 || $trash_code === 204);
        }

        return false;
    }
}
