<?php
defined('BASEPATH') or exit('No direct script access allowed');

class GoogleAI_Helper
{
    protected $CI;
    protected $api_key;
    protected $model = 'auto';

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->api_key = setting('google_ai_api_key') ?: '';
        $this->model = setting('google_ai_model') ?: 'auto';
    }

    /**
     * Daftar hierarki model Google Gemini terurut dari yang paling canggih / terbaru hingga tercepat / hemat
     * Digunakan untuk Auto-Fallback bertingkat jika terjadi error quota (429), not found (404), atau overloaded (503).
     */
    public static function getModelHierarchy()
    {
        return [
            'gemini-3-flash-preview',
            'gemini-3.5-flash-lite',
            'gemini-flash-lite-latest',
            'gemini-3.6-flash',
            'gemini-3.1-flash-lite',
            'gemini-3.8-flash',
            'gemini-3.7-flash',
            'gemini-3.5-flash',
            'gemini-flash-latest',
            'gemini-pro-latest',
            'gemini-3.1-pro-preview',
            'gemini-4-argon'
        ];
    }

    /**
     * Eksekusi request ke Gemini API dengan Auto-Fallback bertingkat
     * ponytail: Sequential fallback over HTTP endpoints. Upgrade to streaming buffer if real-time token rendering needed.
     *
     * @param string $prompt Konten instruksi prompt
     * @param array $generationConfig Konfigurasi opsional (misal: ['responseMimeType' => 'application/json'])
     * @param string|null $preferred_model Model spesifik pilihan user atau 'auto'
     * @param int $timeout Timeout request per-model dalam detik
     * @return array ['success' => bool, 'text' => string, 'model_used' => string, 'error' => string]
     */
    public function generateContentWithFallback($prompt, $generationConfig = [], $preferred_model = null, $timeout = 25)
    {
        if (empty($this->api_key) || $this->api_key === '0') {
            return [
                'success' => false,
                'text' => '',
                'model_used' => null,
                'error' => 'API Key Google AI belum dikonfigurasikan di halaman Pengaturan API.'
            ];
        }

        $pref = $preferred_model ?: $this->model;
        $hierarchy = self::getModelHierarchy();

        if (empty($pref) || $pref === 'auto') {
            $models_to_try = $hierarchy;
        } else {
            $models_to_try = array_values(array_unique(array_merge([$pref], $hierarchy)));
        }

        $prompt_clean = function_exists('mb_convert_encoding') ? mb_convert_encoding($prompt, 'UTF-8', 'UTF-8') : $prompt;
        $payload = [
            'contents' => [
                ['parts' => [['text' => $prompt_clean]]]
            ]
        ];

        if (!empty($generationConfig)) {
            $payload['generationConfig'] = $generationConfig;
        }

        $json_flags = defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0;
        $json_payload = json_encode($payload, $json_flags);

        $last_error = 'Tidak ada model Gemini yang merespons.';
        $attempt_logs = [];

        foreach ($models_to_try as $model) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . $this->api_key;

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json_payload);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);

            $output = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curl_err = curl_error($ch);
            curl_close($ch);

            if ($http_code === 200 && !empty($output)) {
                $res = json_decode($output, true);
                $text = isset($res['candidates'][0]['content']['parts'][0]['text']) ? $res['candidates'][0]['content']['parts'][0]['text'] : '';
                if (!empty(trim($text))) {
                    return [
                        'success' => true,
                        'text' => $text,
                        'model_used' => $model,
                        'error' => null
                    ];
                }
            }

            // Catat kegagalan dan fallback ke model berikutnya
            $err_msg = "HTTP {$http_code}";
            if (!empty($output)) {
                $res_err = json_decode($output, true);
                if (!empty($res_err['error']['message'])) {
                    $err_msg .= ": " . $res_err['error']['message'];
                }
            } elseif ($curl_err) {
                $err_msg .= ": {$curl_err}";
            }
            $attempt_logs[] = "{$model} ({$err_msg})";
            $last_error = $err_msg;
        }

        return [
            'success' => false,
            'text' => '',
            'model_used' => null,
            'error' => 'Semua model Google AI gagal memproses: ' . implode(' -> ', array_slice($attempt_logs, 0, 4))
        ];
    }

    /**
     * Map class level string/number to Kurikulum Merdeka Phase
     */
    public function getKurikulumFase($classLevel)
    {
        $val = trim(strtoupper($classLevel));
        
        $romanMap = [
            'XII' => 12, 'XI' => 11, 'X' => 10, 'IX' => 9, 'VIII' => 8, 'VII' => 7,
            'VI' => 6, 'V' => 5, 'IV' => 4, 'III' => 3, 'II' => 2, 'I' => 1
        ];

        $num = 0;
        foreach ($romanMap as $roman => $n) {
            if (preg_match('/\b' . $roman . '\b/', $val)) {
                $num = $n;
                break;
            }
        }

        if ($num === 0) {
            if (preg_match('/(\d+)/', $val, $matches)) {
                $num = (int)$matches[1];
            }
        }

        if ($num >= 1 && $num <= 2) return 'Fase A (SD Kelas 1-2)';
        if ($num >= 3 && $num <= 4) return 'Fase B (SD Kelas 3-4)';
        if ($num >= 5 && $num <= 6) return 'Fase C (SD Kelas 5-6)';
        if ($num >= 7 && $num <= 9) return 'Fase D (SMP Kelas 7-9)';
        if ($num == 10) return 'Fase E (SMA/SMK Kelas 10)';
        if ($num >= 11 && $num <= 12) return 'Fase F (SMA/SMK Kelas 11-12)';

        return 'Fase Kurikulum Merdeka (Tingkat ' . $classLevel . ')';
    }

    /**
     * Generate structured learning agenda based on class, subject and Indonesian curriculum
     */
    public function generateAgenda($subjectName, $classLevel, $meetingsCount, $modulListStr = "", $atpContentStr = "", $panduanMapelStr = "", $cpContentStr = "", $tpContentStr = "")
    {
        @set_time_limit(180);
        @ini_set('max_execution_time', 180);

        if (empty($this->api_key) || $this->api_key === '0') {
            return ['error' => 'API Key Google AI belum dikonfigurasikan di halaman Pengaturan API.'];
        }

        $faseName = $this->getKurikulumFase($classLevel);

        if (empty(trim($modulListStr))) {
            return ['error' => 'Belum ada Modul Ajar / RPP yang terdaftar untuk mata pelajaran ini. Silakan ekstrak materi dari CP ke Modul Ajar terlebih dahulu di tab Modul Ajar.'];
        }

        // Parse modul items from modulListStr
        $lines = explode("\n", trim($modulListStr));
        $modul_items = [];
        foreach ($lines as $line) {
            $t = trim($line);
            if (!empty($t)) {
                $modul_items[] = preg_replace('/^\d+[\.\-\)]\s*/', '', $t); // clean numbering prefix if any
            }
        }

        $num_modul = count($modul_items);
        $allocation_instructions = "";

        if ($num_modul > 0 && $meetingsCount > 0) {
            $base_alloc = floor($meetingsCount / $num_modul);
            $rem = $meetingsCount % $num_modul;

            $alloc_lines = [];
            $current_start = 1;
            for ($i = 0; $i < $num_modul; $i++) {
                $count_for_this = $base_alloc + ($i < $rem ? 1 : 0);
                $current_end = $current_start + $count_for_this - 1;

                if ($count_for_this > 0) {
                    $alloc_lines[] = "- Modul Ajar " . ($i + 1) . ": \"" . $modul_items[$i] . "\" -> WAJIB 100% dikembangkan untuk Pertemuan " . $current_start . " s.d. " . $current_end . " (Alokasi: " . $count_for_this . " Pertemuan)";
                }
                $current_start = $current_end + 1;
            }
            $allocation_instructions = implode("\n", $alloc_lines);
        }

        $prompt = "Anda adalah pakar kurikulum nasional Indonesia (Kurikulum Merdeka). "
                . "Buatlah silabus agenda pertemuan KBM (Kegiatan Belajar Mengajar) yang terstruktur, teratur, dan berurutan untuk mata pelajaran '{$subjectName}' "
                . "pada tingkat kelas '{$classLevel}' - {$faseName}. "
                . "Sediakan tepat sebanyak {$meetingsCount} pertemuan KBM. "
                . "\n\n=== ACUAN UTAMA MATERI AGENDA: MODUL AJAR / RPP AKTIF ===\n"
                . "Materi agenda pertemuan KBM HARUS MURNI DIKEMBANGKAN dari daftar Modul Ajar / RPP Aktif berikut (bukan mengambil acuan dari dokumen lain):\n"
                . "--- DAFTAR MODUL AJAR / RPP AKTIF ---\n"
                . "{$modulListStr}\n"
                . "--- AKHIR DAFTAR MODUL AJAR ---\n"
                . "\n=== ATURAN ALOKASI PERTEMUAN KBM PROPORSIONAL & WAJIB BAGI RATA ===\n"
                . "TOTAL PERTEMUAN YANG HARUS DIBUAT = {$meetingsCount} Pertemuan.\n"
                . "Terdapat {$num_modul} Modul Ajar / RPP yang terdaftar.\n"
                . "Anda WAJIB membagikan {$meetingsCount} pertemuan ini secara PROPORSIONAL DAN BAGI RATA ke seluruh Modul Ajar di atas sesuai dengan jadwal alokasi pertemuan ketat berikut:\n"
                . "{$allocation_instructions}\n\n"
                . "ATURAN PENULISAN AGENDA PERTEMUAN:\n"
                . "1. Setiap pertemuan dari 1 s.d. {$meetingsCount} HARUS mengikuti topik Modul Ajar yang dialokasikan padanya secara runtut, logis, dan teratur.\n"
                . "2. Kembangkan setiap topik Modul Ajar menjadi rincian sub-materi harian yang kreatif, praktis, dan kontekstual sesuai dengan perkembangan murid tingkat '{$classLevel}' ({$faseName}).\n"
                . "3. DILARANG KERAS memberikan jumlah pertemuan yang timpang (misalnya 15 pertemuan untuk 1 modul dan hanya 2 pertemuan untuk modul lainnya). Pembagian HARUS persis mengikuti jadwal alokasi di atas.\n"
                . "\nKeluaran HARUS berupa JSON array of objects yang valid tanpa markdown code block formatting (hanya raw JSON string). "
                . "Setiap object harus memiliki atribut: "
                . "1. 'pertemuan' (integer, urutan pertemuan dari 1 sampai {$meetingsCount}) "
                . "2. 'materi' (string, ringkasan materi pelajaran harian yang dikembangkan dari Modul Ajar terkait. Sebutkan aplikasi penerapannya di dunia nyata, serta wajib sertakan 1 contoh judul/topik video pembelajaran YouTube yang relevan untuk ditonton, maksimal 250 karakter) "
                . "3. 'kegiatan' (string, ringkasan metode/kegiatan belajar mengajar aktif dan interaktif, praktikum, diskusi kelompok, atau simulasi nyata yang dipraktikkan murid di kelas berlandaskan Modul Ajar terkait, maksimal 400 karakter). "
                . "PENTING: Di dalam seluruh isi data materi dan kegiatan, hindari penggunaan istilah/kata 'peserta didik', ganti/gunakan kata 'murid' sebagai gantinya. "
                . "Pastikan urutan materi logis, terbagi rata dan proporsional berlandaskan Modul Ajar / RPP Aktif.";

        $ai_res = $this->generateContentWithFallback($prompt, ['responseMimeType' => 'application/json'], $this->model, 60);
        if (!$ai_res['success']) {
            return ['error' => $ai_res['error']];
        }

        $raw_json = $ai_res['text'];
        $clean_json = trim($raw_json);
        
        // Remove markdown block if AI returned it (even if inside the string)
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $clean_json, $matches)) {
            $clean_json = trim($matches[1]);
        } else {
            // Fallback: search for first [ or { and last ] or } to extract JSON
            $first_bracket = strpos($clean_json, '[');
            $first_curly = strpos($clean_json, '{');
            $start = false;
            
            if ($first_bracket !== false && $first_curly !== false) {
                $start = min($first_bracket, $first_curly);
            } elseif ($first_bracket !== false) {
                $start = $first_bracket;
            } elseif ($first_curly !== false) {
                $start = $first_curly;
            }
            
            if ($start !== false) {
                $last_bracket = strrpos($clean_json, ']');
                $last_curly = strrpos($clean_json, '}');
                $end = false;
                
                if ($last_bracket !== false && $last_curly !== false) {
                    $end = max($last_bracket, $last_curly);
                } elseif ($last_bracket !== false) {
                    $end = $last_bracket;
                } elseif ($last_curly !== false) {
                    $end = $last_curly;
                }
                
                if ($end !== false && $end > $start) {
                    $clean_json = substr($clean_json, $start, $end - $start + 1);
                }
            }
        }

        $agenda_data = json_decode($clean_json, true);
        if (!is_array($agenda_data)) {
            return ['error' => 'Format JSON respon AI tidak valid untuk diproses. Respon mentah: ' . substr($raw_json, 0, 200)];
        }

        return $agenda_data;
    }

    /**
     * Generate learning media / content (diagram SVG/HTML, slide HTML, summary/quiz, or YouTube link)
     */
    public function generateAgendaMedia($jenisMedia, $topicMateri, $customPrompt = "")
    {
        @set_time_limit(180);
        @ini_set('max_execution_time', 180);

        if (empty($this->api_key) || $this->api_key === '0') {
            return ['error' => 'API Key Google AI belum dikonfigurasikan di halaman Pengaturan API.'];
        }

        $systemInstruction = "Anda adalah pakar media pembelajaran digital interaktif untuk Kurikulum Merdeka di Indonesia. "
            . "DILARANG KERAS menghasilkan atau membuat skrip/file audio dan video. "
            . "Khusus video, Anda HANYA diperbolehkan mencarikan dan merekomendasikan link video dari YouTube yang relevan. ";

        $promptInfo = !empty($customPrompt) ? " Instruksi Tambahan Guru: {$customPrompt}." : "";

        if ($jenisMedia === 'youtube') {
            $userPrompt = $systemInstruction
                . "Tugas Anda: Cari dan rekomendasikan tepat 1 link video pembelajaran dari YouTube yang paling relevan dan berkualitas tinggi untuk topik materi: '{$topicMateri}'."
                . $promptInfo
                . "\nKeluaran HARUS berupa RAW JSON string tanpa markdown block dengan format object persis berikut:"
                . "\n{"
                . "\n  \"type\": \"youtube\","
                . "\n  \"url\": \"https://www.youtube.com/watch?v=... (isi dengan URL video YouTube aktual/valid)\","
                . "\n  \"title\": \"Judul Video YouTube\","
                . "\n  \"description\": \"Ringkasan singkat isi video\""
                . "\n}";
        } elseif ($jenisMedia === 'gambar') {
            $userPrompt = $systemInstruction
                . "Tugas Anda: Buatlah diagram visual SVG yang indah atau ilustrasi visual dalam format HTML (dapat menggunakan SVG inline atau visual HTML card dengan warna dan styling profesional) untuk menjelaskan topik materi: '{$topicMateri}'."
                . $promptInfo
                . "\nKeluaran HARUS berupa RAW JSON string tanpa markdown block dengan format object persis berikut:"
                . "\n{"
                . "\n  \"type\": \"html\","
                . "\n  \"title\": \"Diagram / Visual '{$topicMateri}'\","
                . "\n  \"content\": \"<div class='ai-media-diagram'>...isi kode HTML SVG/visual card...</div>\""
                . "\n}";
        } elseif ($jenisMedia === 'slide') {
            $userPrompt = $systemInstruction
                . "Tugas Anda: Buatlah slide presentasi ringkas dan interaktif dalam format HTML yang indah (terdiri dari 3-4 slide card interaktif dengan judul slide, poin utama, badge visual, dan styling CSS inline yang rapi) untuk topik materi: '{$topicMateri}'."
                . $promptInfo
                . "\nKeluaran HARUS berupa RAW JSON string tanpa markdown block dengan format object persis berikut:"
                . "\n{"
                . "\n  \"type\": \"html\","
                . "\n  \"title\": \"Slide Presentasi '{$topicMateri}'\","
                . "\n  \"content\": \"<div class='ai-media-slides'>...isi kode HTML slide presentasi...</div>\""
                . "\n}";
        } else {
            // materi / quiz / lembar kerja
            $userPrompt = $systemInstruction
                . "Tugas Anda: Buatlah rangkuman materi pembelajaran yang terstruktur, poin-poin utama, serta 3 soal kuis latihan pilihan ganda interaktif beserta kunci jawabannya dalam format HTML yang rapi untuk topik materi: '{$topicMateri}'."
                . $promptInfo
                . "\nKeluaran HARUS berupa RAW JSON string tanpa markdown block dengan format object persis berikut:"
                . "\n{"
                . "\n  \"type\": \"html\","
                . "\n  \"title\": \"Rangkuman Materi & Kuis '{$topicMateri}'\","
                . "\n  \"content\": \"<div class='ai-media-materi'>...isi kode HTML rangkuman dan kuis...</div>\""
                . "\n}";
        }

        $ai_res = $this->generateContentWithFallback($userPrompt, ['responseMimeType' => 'application/json'], $this->model, 45);
        if (!$ai_res['success']) {
            return ['error' => $ai_res['error']];
        }

        $raw_json = $ai_res['text'];
        $clean_json = trim($raw_json);

        // Remove markdown block if AI returned it (even if inside the string)
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $clean_json, $matches)) {
            $clean_json = trim($matches[1]);
        } else {
            // Fallback: search for first [ or { and last ] or } to extract JSON
            $first_bracket = strpos($clean_json, '[');
            $first_curly = strpos($clean_json, '{');
            $start = false;
            
            if ($first_bracket !== false && $first_curly !== false) {
                $start = min($first_bracket, $first_curly);
            } elseif ($first_bracket !== false) {
                $start = $first_bracket;
            } elseif ($first_curly !== false) {
                $start = $first_curly;
            }
            
            if ($start !== false) {
                $last_bracket = strrpos($clean_json, ']');
                $last_curly = strrpos($clean_json, '}');
                $end = false;
                
                if ($last_bracket !== false && $last_curly !== false) {
                    $end = max($last_bracket, $last_curly);
                } elseif ($last_bracket !== false) {
                    $end = $last_bracket;
                } elseif ($last_curly !== false) {
                    $end = $last_curly;
                }
                
                if ($end !== false && $end > $start) {
                    $clean_json = substr($clean_json, $start, $end - $start + 1);
                }
            }
        }

        $media_data = json_decode($clean_json, true);
        if (!is_array($media_data)) {
            return ['error' => 'Format JSON respon AI tidak valid untuk diproses. Respon mentah: ' . substr($raw_json, 0, 200)];
        }

        return $media_data;
    }

    /**
     * Helper to extract plain text from DOCX and XLSX files
     */
    public function extractDocxText($filepath)
    {
        if (!is_file($filepath)) {
            return '';
        }

        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($filepath) === TRUE) {
                // 1. DOCX File (Word Document)
                if (($index = $zip->locateName('word/document.xml')) !== false) {
                    $xml = $zip->getFromIndex($index);
                    $zip->close();

                    // Extract all tables <w:tbl>...</w:tbl>
                    $table_texts = [];
                    if (preg_match_all('/<w:tbl\b[^>]*>(.*?)<\/w:tbl>/is', $xml, $tblMatches)) {
                        foreach ($tblMatches[1] as $idx => $tblXml) {
                            $rows = [];
                            if (preg_match_all('/<w:tr\b[^>]*>(.*?)<\/w:tr>/is', $tblXml, $trMatches)) {
                                foreach ($trMatches[1] as $trXml) {
                                    $cells = [];
                                    if (preg_match_all('/<w:tc\b[^>]*>(.*?)<\/w:tc>/is', $trXml, $tcMatches)) {
                                        foreach ($tcMatches[1] as $tcXml) {
                                            $cell_text = trim(preg_replace('/[ \t]+/', ' ', strip_tags(str_replace('</w:p>', "\n", $tcXml))));
                                            if ($cell_text !== '') {
                                                $cells[] = $cell_text;
                                            }
                                        }
                                    }
                                    if (!empty($cells)) {
                                        $rows[] = implode(' | ', $cells);
                                    }
                                }
                            }
                            if (!empty($rows)) {
                                $table_texts[] = "--- [TABEL DOKUMEN / KISI-KISI / MATERI POKOK #" . ($idx + 1) . "] ---\n" . implode("\n", $rows);
                            }
                        }
                    }

                    // Full document text
                    $formatted_xml = str_replace(['</w:p>', '</w:tr>', '</w:tc>'], ["\n", "\n", " | "], $xml);
                    $full_text = trim(preg_replace('/[ \t]+/', ' ', strip_tags($formatted_xml)));

                    if (!empty($table_texts)) {
                        $tables_combined = "=== TABEL UTAMA DOKUMEN (KISI-KISI / MATERI POKOK / CAPAIAN PEMBELAJARAN) ===\n" 
                                         . implode("\n\n", $table_texts) 
                                         . "\n=== AKHIR TABEL UTAMA DOKUMEN ===\n\n";
                        return $tables_combined . "=== NARASI / TEKS LENGKAP DOKUMEN ===\n" . $full_text;
                    }

                    return $full_text;
                }

                // 2. XLSX File (Excel Spreadsheet)
                $xlsx_texts = [];
                if (($sIndex = $zip->locateName('xl/sharedStrings.xml')) !== false) {
                    $sXml = $zip->getFromIndex($sIndex);
                    if (preg_match_all('/<t\b[^>]*>(.*?)<\/t>/is', $sXml, $tMatches)) {
                        $xlsx_texts[] = implode("\n", array_map('strip_tags', $tMatches[1]));
                    }
                }

                for ($i = 1; $i <= 5; $i++) {
                    if (($shIndex = $zip->locateName("xl/worksheets/sheet{$i}.xml")) !== false) {
                        $shXml = $zip->getFromIndex($shIndex);
                        $formatted_sh = str_replace(['</row>', '</c>', '</v>'], ["\n", " | ", ""], $shXml);
                        $shText = trim(preg_replace('/[ \t]+/', ' ', strip_tags($formatted_sh)));
                        if (!empty($shText)) {
                            $xlsx_texts[] = $shText;
                        }
                    }
                }

                $zip->close();

                if (!empty($xlsx_texts)) {
                    return "=== TABEL UTAMA DOKUMEN (EXCEL SPREADSHEET) ===\n" . implode("\n\n", $xlsx_texts);
                }
            }
        }

        // Fallback for HTML or plain text files
        $raw = @file_get_contents($filepath);
        if ($raw !== false && substr($raw, 0, 4) === "PK\x03\x04") {
            // Ini file biner zip yang tidak dapat diekstrak strukturnya, jangan kembalikan biner mentah
            return '';
        }

        $res = '';
        if ($raw !== false && (strpos($raw, '<table') !== false || strpos($raw, '<html') !== false)) {
            $raw_formatted = str_replace(
                ['</tr>', '</td>', '</th>', '</p>', '<br>', '<br/>', '<br />'],
                ["\n", " | ", " | ", "\n", "\n", "\n", "\n"],
                $raw
            );
            $res = trim(preg_replace('/[ \t]+/', ' ', strip_tags($raw_formatted)));
        } else {
            $res = trim(preg_replace('/[ \t]+/', ' ', strip_tags((string)$raw)));
        }

        $res = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $res);
        return function_exists('mb_convert_encoding') ? mb_convert_encoding($res, 'UTF-8', 'UTF-8') : $res;
    }

    /**
     * Extract main learning topics / chapters from Capaian Pembelajaran (CP) text using Gemini AI
     */
    public function extractTopicsFromCp($docText, $subjectName, $classLevel)
    {
        @set_time_limit(180);
        @ini_set('max_execution_time', 180);

        if (empty($this->api_key) || $this->api_key === '0') {
            return ['error' => 'API Key Google AI belum dikonfigurasikan di Pengaturan API.'];
        }

        $faseName = $this->getKurikulumFase($classLevel);
        $trimmed_doc = substr($docText, 0, 60000);

        $prompt = "Anda adalah pakar kurikulum nasional Indonesia (Kurikulum Merdeka). "
            . "Berikut adalah dokumen Capaian Pembelajaran (CP) resmi untuk mata pelajaran '{$subjectName}' kelas '{$classLevel}' ({$faseName}):\n"
            . "--- DOKUMEN CAPAIAN PEMBELAJARAN (CP) ---\n{$trimmed_doc}\n--- AKHIR DOKUMEN CP ---\n\n"
            . "TUGAS UTAMA: Analisislah dokumen Capaian Pembelajaran (CP) di atas secara menyeluruh (terutama bagian Rasional, Elemen-elemen Mata Pelajaran, dan Capaian Pembelajaran per Elemen).\n"
            . "Ekstrak dan susunlah daftar Bab / Lingkup Materi Pokok Pembelajaran secara berurutan (misalnya: Bab 1: ..., Bab 2: ..., Bab 3: ...) yang layak dibuatkan masing-masing 1 dokumen Modul Ajar (RPP) mandiri.\n"
            . "Pastikan seluruh elemen dan materi penting dari CP terwakili dengan rapi!\n\n"
            . "Keluaran HARUS berupa RAW JSON array of objects tanpa markdown formatting dengan struktur persis berikut: "
            . "\n["
            . "\n  {"
            . "\n    \"judul\": \"Bab 1: Judul Materi Pokok dari Dokumen CP...\","
            . "\n    \"deskripsi\": \"Ringkasan lingkup materi atau elemen CP yang dibahas pada bab ini...\""
            . "\n  }"
            . "\n]";

        $ai_res = $this->generateContentWithFallback($prompt, ['responseMimeType' => 'application/json'], $this->model, 45);
        if (!$ai_res['success']) {
            return ['error' => $ai_res['error']];
        }

        $raw_text = $ai_res['text'];
        $clean_json = trim($raw_text);

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $clean_json, $matches)) {
            $clean_json = trim($matches[1]);
        }

        $topics = json_decode($clean_json, true);
        if (!is_array($topics)) {
            return ['error' => 'Format JSON ekstraksi materi tidak valid: ' . substr($clean_json, 0, 150)];
        }

        return $topics;
    }

    /**
     * Ekstrak daftar topik/materi Modul Ajar langsung dari bagian Tujuan Pembelajaran (TP) memakai Gemini AI.
     */
    public function extractTopicsFromTp($tpText, $subjectName, $classLevel)
    {
        @set_time_limit(180);
        @ini_set('max_execution_time', 180);

        if (empty($this->api_key) || $this->api_key === '0') {
            return ['error' => 'API Key Google AI belum dikonfigurasikan di Pengaturan API.'];
        }

        $faseName = $this->getKurikulumFase($classLevel);
        $trimmed_doc = substr((string) $tpText, 0, 60000);

        $prompt = "Anda adalah pakar kurikulum nasional Indonesia (Kurikulum Merdeka). "
            . "Berikut adalah dokumen/bagian Tujuan Pembelajaran (TP) resmi untuk mata pelajaran '{$subjectName}' kelas '{$classLevel}' ({$faseName}):\n"
            . "--- SUMBER TUJUAN PEMBELAJARAN (TP) ---\n{$trimmed_doc}\n--- AKHIR SUMBER TP ---\n\n"
            . "TUGAS UTAMA: Ekstrak dan susun daftar topik / lingkup materi Modul Ajar (RPP) LANGSUNG dan EKSKLUSIF dari butir-butir Tujuan Pembelajaran (TP) di atas (BUKAN mengarang dari narasi umum).\n"
            . "Aturan ekstraksi:\n"
            . "1. Setiap Tujuan Pembelajaran (atau kelompok TP yang berada dalam 1 lingkup materi pokok) dijadikan 1 entri Modul Ajar yang berurutan (misalnya: 'Bab 1: ...' atau 'Materi 1: ...' sesuai lingkup materi & rumusan TP).\n"
            . "2. DILARANG mengarang topik di luar daftar Tujuan Pembelajaran di atas.\n"
            . "3. Pastikan seluruh Tujuan Pembelajaran pada sumber TP di atas terwakili dalam daftar Modul Ajar.\n\n"
            . "Keluaran HARUS berupa RAW JSON array of objects tanpa markdown formatting dengan struktur persis berikut: "
            . "\n["
            . "\n  {"
            . "\n    \"judul\": \"Bab 1: Judul Materi Pokok sesuai Tujuan Pembelajaran...\","
            . "\n    \"deskripsi\": \"Rumusan Tujuan Pembelajaran (TP) terkait yang dicakup pada modul ini...\""
            . "\n  }"
            . "\n]";

        $ai_res = $this->generateContentWithFallback($prompt, ['responseMimeType' => 'application/json'], $this->model, 45);
        if (!$ai_res['success']) {
            return ['error' => $ai_res['error']];
        }

        $raw_text = $ai_res['text'];
        $clean_json = trim($raw_text);

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $clean_json, $matches)) {
            $clean_json = trim($matches[1]);
        }

        $topics = json_decode($clean_json, true);
        if (!is_array($topics)) {
            return ['error' => 'Format JSON ekstraksi materi TP tidak valid: ' . substr($clean_json, 0, 150)];
        }

        return $topics;
    }

    /**
     * Extract learning topics / TP from ATP text using Gemini AI
     */
    public function extractTopicsFromAtp($atpText, $subjectName, $classLevel)
    {
        return $this->extractTopicsFromTp($atpText, $subjectName, $classLevel);
    }

    /**
     * Generate HTML Modul Ajar single topic based on TP Context
     */
    public function generateModulHtmlSingle($subjectName, $classLevel, $topic, $tpContext = "", $identitas = [])
    {
        @set_time_limit(180);
        @ini_set('max_execution_time', 180);

        if (empty($this->api_key) || $this->api_key === '0') {
            return ['error' => 'API Key Google AI belum dikonfigurasikan di Pengaturan API.'];
        }

        $context_str = "";
        if (!empty($tpContext)) {
            $short_tp = substr($tpContext, 0, 5000);
            $context_str = "\nSebagai rujukan kurikulum dan Tujuan Pembelajaran (TP) / CP-ATP yang berkesinambungan, berikut kutipan Tujuan Pembelajaran (TP):\n{$short_tp}\n";
        }

        $identitas_block = "";
        if (!empty($identitas) && is_array($identitas)) {
            $e = function ($v) {
                return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
            };
            $penyusun_val = $e($identitas['penyusun'] ?? '-');
            $instansi_val = $e($identitas['instansi'] ?? '-');
            $mapel_val = $e($identitas['mata_pelajaran'] ?? $subjectName);
            $fase_kls_sem_val = $e(trim(($identitas['fase'] ?? '') . ' / ' . ($identitas['kelas_semester'] ?? $classLevel)));
            $tapel_val = $e($identitas['tahun_pelajaran'] ?? '-');
            $materi_val = $e($identitas['materi_pokok'] ?? $topic);
            $alokasi_val = $e($identitas['alokasi_waktu'] ?? 'Sesuai Alokasi Waktu ATP');

            $identitas_block = "\nDATA RESMI IDENTITAS MODUL (WAJIB DISALIN PERSIS KE BAGIAN I. IDENTITAS MODUL; DILARANG MENGUBAH NAMA PENYUSUN, SATUAN PENDIDIKAN, KELAS, SEMESTER, MAUPUN TAHUN PELAJARAN):\n"
                . "<table style=\"width:100%; border-collapse:collapse; border:none;\">\n"
                . "  <tr><td>Penyusun</td><td>:</td><td>{$penyusun_val}</td></tr>\n"
                . "  <tr><td>Satuan Pendidikan</td><td>:</td><td>{$instansi_val}</td></tr>\n"
                . "  <tr><td>Mata Pelajaran</td><td>:</td><td>{$mapel_val}</td></tr>\n"
                . "  <tr><td>Fase / Kelas / Semester</td><td>:</td><td>{$fase_kls_sem_val}</td></tr>\n"
                . "  <tr><td>Tahun Pelajaran</td><td>:</td><td>{$tapel_val}</td></tr>\n"
                . "  <tr><td>Materi Pokok</td><td>:</td><td>{$materi_val}</td></tr>\n"
                . "  <tr><td>Alokasi Waktu</td><td>:</td><td>{$alokasi_val}</td></tr>\n"
                . "</table>\n";
        }

        $prompt = "Anda adalah pakar pendidik Kurikulum Merdeka di Indonesia. "
                . "Buatlah satu Modul Ajar (RPP) interaktif yang mendalam untuk kelas '{$classLevel}' "
                . "mata pelajaran '{$subjectName}' dengan topik spesifik '{$topic}'. "
                . $identitas_block
                . $context_str
                . "\n\nPastikan dokumen memuat struktur dan urutan judul persis seperti berikut (jangan ada yang terlewat): "
                . "\nINFORMASI UMUM"
                . "\nI. IDENTITAS MODUL"
                . "\nII. KOMPETENSI AWAL"
                . "\nIII. PROFIL PELAJAR PANCASILA"
                . "\nIV. SARANA DAN PRASARANA"
                . "\nV. TARGET MURID"
                . "\nVI. MODEL PEMBELAJARAN"
                . "\n\nKOMPONEN INTI"
                . "\nI. TUJUAN PEMBELAJARAN"
                . "\nII. PEMAHAMAN BERMAKNA"
                . "\nIII. PERTANYAAN PEMANTIK"
                . "\nIV. KEGIATAN PEMBELAJARAN (Terdiri dari Kegiatan Pendahuluan, Inti, Penutup)"
                . "\nV. ASESMEN (Beserta Rubrik Penilaian)"
                . "\nVI. PENGAYAAN DAN REMEDIAL"
                . "\nVII. REFLEKSI GURU DAN MURID"
                . "\n\nLAMPIRAN-LAMPIRAN"
                . "\nLAMPIRAN 1 LEMBAR KERJA MURID (LKM)"
                . "\nLAMPIRAN 2 BAHAN BACAAN GURU DAN MURID"
                . "\nLAMPIRAN 3 GLOSARIUM"
                . "\nLAMPIRAN 4 DAFTAR PUSTAKA"
                . "\n\nATURAN FORMAT HTML & PERATAAN KONTEN WAJIB:\n"
                . "- Keluaran HARUS berupa HTML terstruktur rapi menggunakan heading (h2 untuk INFORMASI UMUM / KOMPONEN INTI / LAMPIRAN-LAMPIRAN, h3 untuk judul bernomor Romawi seperti I. IDENTITAS MODUL, dan h4 untuk subbagian seperti Kegiatan Pendahuluan / Inti / Penutup).\n"
                . "- Untuk seluruh daftar poin rincian atau langkah pembelajaran, wajib gunakan tag HTML <ul> dan <ol> dengan <li> yang bersih.\n"
                . "- DILARANG menuliskan angka manual ('1.', '2.', 'a.') atau simbol bullet manual ('-', '•') di awal teks di dalam <li> maupun paragraf poin biasa agar tidak terjadi penomoran ganda dan semua poin tampil lurus rata saat dikonversi ke DOCX.\n"
                . "- PENTING: Di dalam seluruh isi dokumen, hindari penggunaan istilah/kata 'peserta didik' atau 'siswa', ganti/gunakan kata 'murid' sebagai gantinya.\n"
                . "- Jangan gunakan pembungkus markdown code block (```html), kirimkan teks HTML mentah saja.";

        $ai_res = $this->generateContentWithFallback($prompt, [], $this->model, 60);
        if (!$ai_res['success']) {
            return ['error' => $ai_res['error']];
        }

        $html_content = $ai_res['text'];
        $html_content = trim($html_content);
        if (strpos($html_content, '```') === 0) {
            $html_content = preg_replace('/^```(?:html)?|```$/i', '', $html_content);
            $html_content = trim($html_content);
        }

        if (empty($html_content)) {
            return ['error' => 'AI mengembalikan konten kosong.'];
        }

        return ['html' => $html_content];
    }

    /**
     * Generate Rangkuman Pembelajaran dalam bahasa sederhana dan mudah dimengerti
     * berdasarkan CP, ATP, dan KKTP.
     */
    public function generateRangkumanPembelajaran($subjectName, $classLevel, $semester, $kurikulum = 'Kurikulum Merdeka', $cpText = '', $atpText = '', $kktpText = '')
    {
        @set_time_limit(180);
        @ini_set('max_execution_time', 180);

        if (empty($this->api_key) || $this->api_key === '0') {
            return ['error' => 'API Key Google AI belum dikonfigurasikan di halaman Pengaturan API.'];
        }

        $context_cp = !empty($cpText) ? "\n--- DOKUMEN CAPAIAN PEMBELAJARAN (CP) ---\n" . substr($cpText, 0, 3500) . "\n--- AKHIR DOKUMEN CP ---\n" : "";
        $context_atp = !empty($atpText) ? "\n--- DOKUMEN ALUR TUJUAN PEMBELAJARAN (ATP) ---\n" . substr($atpText, 0, 3500) . "\n--- AKHIR DOKUMEN ATP ---\n" : "";
        $context_kktp = !empty($kktpText) ? "\n--- DOKUMEN KRITERIA KETERCAPAIAN (KKTP) ---\n" . substr($kktpText, 0, 3000) . "\n--- AKHIR DOKUMEN KKTP ---\n" : "";

        $prompt = "Anda adalah seorang guru inspiratif yang sangat ramah, hangat, dan piawai menjelaskan pelajaran kepada anak-anak dan orang tua murid.\n"
            . "Tugas Anda adalah membuat RANGKUMAN PEMBELAJARAN SATU SEMESTER yang disusun ke dalam BAHASA YANG SANGAT SEDERHANA, JELAS, DAN MUDAH DIMENGERTI.\n\n"
            . "INFORMASI KELAS & MAPEL:\n"
            . "- Mata Pelajaran : {$subjectName}\n"
            . "- Tingkat / Kelas : {$classLevel}\n"
            . "- Semester : {$semester}\n"
            . "- Kurikulum : {$kurikulum}\n\n"
            . "RUJUKAN DOKUMEN RESMI PEMBELAJARAN (CP, ATP, KKTP):"
            . $context_cp
            . $context_atp
            . $context_kktp . "\n\n"
            . "ATURAN MUTLAK GAYA BAHASA & STRUKTUR PENULISAN (WAJIB DIIKUTI):\n"
            . "1. JANGAN PERNAH MENGGUNAKAN ISTILAH TEKNIS KURIKULUM YANG KAKU ATAU ASING! "
            . "   Dilarang keras memakai istilah birokratis/kurikuler seperti: 'Capaian Pembelajaran', 'Fase', 'Elemen kompetensi', 'Dimensi kognitif', 'Indikator KKTP', 'Peserta didik', 'Pedagogik', 'Asesmen formatif/sumatif', dll. "
            . "   Gunakan sapaan 'anak-anak' atau 'murid'.\n"
            . "2. SEDERHANAKAN KATA DAN BAHASANYA. Gunakan bahasa tutur sehari-hari yang mengalir, komunikatif, dan menyenangkan, seperti sedang berbicara langsung kepada orang tua dan anak murid.\n"
            . "3. BERIKAN BATASAN YANG JELAS: JELASKAN APA YANG CUKUP DIPELAJARI DAN APA YANG BELUM / TIDAK PERLU DIPELAJARI (agar guru dan anak tidak merasa terbebani materi yang terlalu dalam/rumit).\n"
            . "   Contoh gaya bahasa penjelasan yang diinginkan:\n"
            . "   - Misalnya di materi komputer: 'Di semester ini, anak-anak diharapkan bisa memahami tentang hardware komputer, software komputer, dan dasar jaringan.'\n"
            . "   - Untuk hardware: 'Cukup hanya kategori alat input (keyboard, mouse), proses (otak komputer), output (layar, printer), dan penyimpanan (flashdisk). Tidak perlu menghafal spesifikasi teknis komponen dalam yang rumit.'\n"
            . "   - Untuk jaringan: 'Cukup pengenalan alat-alat jaringan yang sering ditemui sehari-hari (kabel LAN, pemancar Wi-Fi, dan router), tidak sampai melakukan konfigurasi atau pengaturan jaringan yang rumit.'\n"
            . "   Terapkan prinsip penyederhanaan dan batasan yang serupa untuk seluruh pokok bahasan mata pelajaran {$subjectName} di semester ini!\n"
            . "4. Output HARUS berupa RAW HTML yang bersih dan rapi (tanpa markdown block ```html). Gunakan styling inline CSS modern, card visual, badge, dan highlight warna yang nyaman dibaca.\n"
            . "5. KONTRASTING WARNA TEKS WAJIB TINGGI (ABU TUA): Seluruh teks narasi, paragraf, dan penjelasan gunakan warna abu-abu tua yang jelas (#374151 atau #1f2937). DILARANG KERAS menggunakan warna teks abu-abu muda/pucat agar mudah dan nyaman dibaca pada latar belakang terang!\n\n"
            . "SUSUN KELUARAN DENGAN STRUKTUR HTML BERIKUT:\n"
            . "<div class='rangkuman-pembelajaran-wrapper'>\n"
            . "  <div class='alert bg-primary-50 border border-primary-200 radius-12 p-20 mb-20'>\n"
            . "     <h5 class='text-primary-800 fw-bold mb-8 d-flex align-items-center gap-2'><iconify-icon icon='solar:sun-2-bold' class='text-warning-600'></iconify-icon> Gambaran Pembelajaran Semester Ini</h5>\n"
            . "     <p class='text-sm mb-0' style='line-height: 1.6; color: #374151;'>[Tuliskan pengantar 1-2 paragraf santai & ramah tentang garis besar materi yang akan dipelajari anak di semester ini, serta mengapa materi ini seru dan bermanfaat untuk kehidupan mereka sehari-hari]</p>\n"
            . "  </div>\n"
            . "  <h6 class='fw-bold text-dark mb-16 d-flex align-items-center gap-2'><iconify-icon icon='solar:list-check-bold' class='text-primary-600'></iconify-icon> Pokok Pembelajaran & Batasan Materi yang Diharapkan:</h6>\n"
            . "  [Buat card untuk setiap pokok materi/bab pembelajaran semester ini:]\n"
            . "  <div class='card border border-neutral-200 radius-10 mb-16 shadow-none'>\n"
            . "     <div class='card-body p-16'>\n"
            . "       <h6 class='fw-bold text-primary-700 mb-8 fs-15'>1. [Nama Pokok Bahasan Sederhana]</h6>\n"
            . "       <p class='text-sm mb-10' style='line-height: 1.6; color: #374151;'>[Penjelasan apa yang akan dimengerti anak dengan kalimat sederhana]</p>\n"
            . "       <div class='p-12 radius-8 border text-xs' style='background-color: #f8fafc; border-color: #cbd5e1; color: #374151;'>\n"
            . "          <strong style='color: #111827;'><iconify-icon icon='solar:pin-bold' class='me-1 text-primary'></iconify-icon>Batasan Materi:</strong> [Tuliskan batasan apa saja yang cukup dipelajari, dan sebutkan apa yang tidak perlu diajarkan terlalu rumit]\n"
            . "       </div>\n"
            . "     </div>\n"
            . "  </div>\n"
            . "  [Ulangi card untuk pokok materi berikutnya...]\n"
            . "  <div class='p-16 bg-success-50 border border-success-200 radius-12 mt-24'>\n"
            . "     <h6 class='text-success-800 fw-bold mb-8 d-flex align-items-center gap-2'><iconify-icon icon='solar:check-circle-bold' class='text-success-600'></iconify-icon> Kemampuan Nyata yang Diharapkan Dimiliki Anak di Akhir Semester:</h6>\n"
            . "     <ul class='mb-0 text-sm ps-20' style='line-height: 1.6; color: #1e3a1e;'>\n"
            . "       <li style='color: #1e3a1e;'>[Kemampuan nyata 1 yang bisa dipraktekkan anak sehari-hari]</li>\n"
            . "       <li style='color: #1e3a1e;'>[Kemampuan nyata 2]</li>\n"
            . "       <li style='color: #1e3a1e;'>[Kemampuan nyata 3]</li>\n"
            . "     </ul>\n"
            . "  </div>\n"
            . "</div>";

        $ai_res = $this->generateContentWithFallback($prompt, [], $this->model, 60);
        if (!$ai_res['success']) {
            return ['error' => $ai_res['error']];
        }

        $html_content = $ai_res['text'];
        $html_content = trim($html_content);
        if (strpos($html_content, '```') === 0) {
            $html_content = preg_replace('/^```(?:html)?|```$/i', '', $html_content);
            $html_content = trim($html_content);
        }

        if (empty($html_content)) {
            return ['error' => 'AI mengembalikan konten rangkuman kosong.'];
        }

        return ['html' => $html_content];
    }
}


