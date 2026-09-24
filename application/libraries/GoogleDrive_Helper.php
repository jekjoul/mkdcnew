<?php
defined('BASEPATH') or exit('No direct script access allowed');

class GoogleDrive_Helper
{
    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    /**
     * Check if active Google OAuth access token is valid and not expired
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
     * Create a Google Doc from HTML content directly and upload to Google Drive
     */
    public function createGoogleDocFromHtml($filename, $html)
    {
        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            return ['error' => 'Google Drive tidak terhubung. Silakan login menggunakan akun Google Anda terlebih dahulu.'];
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

        $res = $this->uploadFile($tempPath, $clean_name, 'application/msword', true);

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
        $expires_at = $this->CI->session->userdata('google_token_expires_at');
        if (empty($expires_at)) {
            return 3600;
        }
        return max(0, $expires_at - time());
    }

    /**
     * Get or refresh Access Token using OAuth Client Credentials
     */
    public function getAccessToken()
    {
        $this->CI->load->config('google_oauth');
        
        $client_id = setting('google_client_id') ? setting('google_client_id') : $this->CI->config->item('google_oauth_client_id');
        
        if (empty($client_id)) {
            return null;
        }

        $access_token = $this->CI->session->userdata('google_access_token');
        if (empty($access_token)) {
            return null;
        }

        // Check expiration time (with 30-second safety buffer)
        $expires_at = $this->CI->session->userdata('google_token_expires_at');
        if (!empty($expires_at) && time() >= ($expires_at - 30)) {
            $this->CI->session->unset_userdata('google_access_token');
            $this->CI->session->unset_userdata('google_token_expires_at');
            return null;
        }

        return $access_token;
    }

    /**
     * Upload local file to Google Drive and convert to Google Doc/Sheet if requested
     */
    public function uploadFile($filepath, $filename, $mimeType, $convertToGoogleDoc = true)
    {
        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            return ['error' => 'Google Drive tidak terhubung. Silakan login menggunakan akun Google Anda terlebih dahulu.'];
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

        // Get or Create Parent Folder ID
        $folderId = $this->getOrCreateFolderId($accessToken);

        $metadata = [
            'name' => $filename
        ];
        if ($targetMime) {
            $metadata['mimeType'] = $targetMime;
        }
        if ($folderId) {
            $metadata['parents'] = [$folderId];
        }

        $boundary = 'foo_bar_boundary';
        $delimiter = "\r\n--" . $boundary . "\r\n";
        $closeDelimiter = "\r\n--" . $boundary . "--";

        $fields = $delimiter
            . 'Content-Type: application/json; charset=UTF-8' . "\r\n\r\n"
            . json_encode($metadata)
            . $delimiter
            . 'Content-Type: ' . $mimeType . "\r\n\r\n"
            . file_get_contents($filepath)
            . $closeDelimiter;

        $ch = curl_init('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&supportsAllDrives=true');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: multipart/related; boundary=' . $boundary,
            'Content-Length: ' . strlen($fields)
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $output = curl_exec($ch);
        curl_close($ch);

        if (!$output) {
            return ['error' => 'Gagal terhubung ke Google Drive API.'];
        }

        $res = json_decode($output, true);
        if (isset($res['error'])) {
            return ['error' => $res['error']['message']];
        }

        // Set file permissions so anyone with the link can edit/view (or restricted depending on organization)
        if (isset($res['id'])) {
            $this->setPermissions($res['id'], $accessToken);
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
     * Get or create a folder named 'MKDC - Berkas Pembelajaran' on Google Drive
     */
    private function getOrCreateFolderId($accessToken)
    {
        $folderName = 'MKDC - Berkas Pembelajaran';
        $q = "mimeType='application/vnd.google-apps.folder' and name='" . addslashes($folderName) . "' and trashed=false";
        $url = "https://www.googleapis.com/drive/v3/files?q=" . urlencode($q) . "&fields=files(id)";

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

        // If not found, create new folder
        $url = "https://www.googleapis.com/drive/v3/files";
        $data = [
            'name' => $folderName,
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
                // Share folder permissions so files inside inherit properly
                $this->setPermissions($res['id'], $accessToken);
                return $res['id'];
            }
        }

        return null;
    }

    /**
     * Set anyone with link can write permission
     */
    private function setPermissions($fileId, $accessToken)
    {
        $url = "https://www.googleapis.com/drive/v3/files/{$fileId}/permissions";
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
     * Delete file from Google Drive
     */
    public function deleteFile($fileId)
    {
        $accessToken = $this->getAccessToken();
        if (!$accessToken || !$fileId) return false;

        $ch = curl_init("https://www.googleapis.com/drive/v3/files/{$fileId}");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_exec($ch);
        curl_close($ch);

        return true;
    }
}
