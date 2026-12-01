<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

ERROR - 2026-11-29 06:30:09 --> Severity: Warning --> Attempt to read property "img_type" on null C:\xampp85\htdocs\mkdcnew\application\core\MY_Model.php 43
ERROR - 2026-11-29 06:55:56 --> CP INPUT id=626 tingkat=1 id_mapel=9 nama=[Informatika]
ERROR - 2026-11-29 06:55:56 --> CP OUTPUT count=2
ERROR - 2026-11-29 06:55:58 --> Severity: Warning --> Attempt to read property "nama_mapel" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1865
ERROR - 2026-11-29 06:55:58 --> Severity: Warning --> Attempt to read property "nama_tingkat" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1865
ERROR - 2026-11-29 06:55:58 --> Severity: Warning --> Attempt to read property "nama_mapel" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 06:55:58 --> Severity: Warning --> Attempt to read property "nama_tingkat" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 06:55:58 --> Severity: Warning --> Attempt to read property "tahun_pelajaran" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 06:55:58 --> Severity: Warning --> Attempt to read property "semester" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 06:55:58 --> Severity: Warning --> Attempt to read property "nama_ptk" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 06:55:58 --> Severity: Warning --> Attempt to read property "nama_mapel" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 2329
ERROR - 2026-11-29 06:55:58 --> Severity: Warning --> Attempt to read property "nama_tingkat" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 2330
ERROR - 2026-11-29 06:55:58 --> Severity: Warning --> Attempt to read property "semester" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 2331
ERROR - 2026-11-29 06:57:23 --> [AI-CPATP-TRACE] ENTER id=626 field=file_cp_atp semester= method=post uri=perangkat_pembelajaran/generate_berkas_ai/626
ERROR - 2026-11-29 06:57:23 --> [AI-CPATP-TRACE] POST_KEYS=field,semester_target,bentuk_soal,jumlah_pg,jumlah_essai,alokasi_waktu,custom_prompt,include_cover post_field='file_cp_atp'
ERROR - 2026-11-29 06:57:25 --> [AI-CPATP-TRACE] AI_REQUEST field=file_cp_atp prompt_bytes=9589
ERROR - 2026-11-29 06:57:43 --> [AI-CPATP-TRACE] AI_RESPONSE field=file_cp_atp success=1 text_bytes=12105 error=
ERROR - 2026-11-29 06:57:43 --> [AI-CPATP-TRACE] FILE_RESULT field=file_cp_atp generated_docx=1 exists=1 bytes=384236
ERROR - 2026-11-29 06:57:49 --> Google Drive resumable upload failed http=400 body={
  "error": {
    "code": 400,
    "message": "Bad Request",
    "errors": [
      {
        "message": "Bad Request",
        "domain": "global",
        "reason": "badRequest"
      }
    ]
  }
}

ERROR - 2026-11-29 06:57:49 --> [AI-CPATP-TRACE] DRIVE_RESULT field=file_cp_atp id= error=Bad Request response_keys=error,http_code
ERROR - 2026-11-29 06:57:49 --> [AI-CPATP-TRACE] DB_SKIP field=file_cp_atp reason=drive_upload_failed
ERROR - 2026-11-29 06:57:49 --> [AI-CPATP-TRACE] DB_RESULT field=file_cp_atp db_saved=0 payload=[] db_error={"code":0,"message":""}
ERROR - 2026-11-29 06:57:49 --> [AI-CPATP-TRACE] DB_VERIFY field=file_cp_atp file=0 drive=0
ERROR - 2026-11-29 06:57:50 --> CP INPUT id=626 tingkat=1 id_mapel=9 nama=[Informatika]
ERROR - 2026-11-29 06:57:50 --> CP OUTPUT count=2
ERROR - 2026-11-29 06:57:50 --> Severity: Warning --> Attempt to read property "nama_mapel" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1865
ERROR - 2026-11-29 06:57:50 --> Severity: Warning --> Attempt to read property "nama_tingkat" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1865
ERROR - 2026-11-29 06:57:50 --> Severity: Warning --> Attempt to read property "nama_mapel" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 06:57:50 --> Severity: Warning --> Attempt to read property "nama_tingkat" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 06:57:50 --> Severity: Warning --> Attempt to read property "tahun_pelajaran" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 06:57:50 --> Severity: Warning --> Attempt to read property "semester" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 06:57:50 --> Severity: Warning --> Attempt to read property "nama_ptk" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 06:57:50 --> Severity: Warning --> Attempt to read property "nama_mapel" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 2329
ERROR - 2026-11-29 06:57:50 --> Severity: Warning --> Attempt to read property "nama_tingkat" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 2330
ERROR - 2026-11-29 06:57:50 --> Severity: Warning --> Attempt to read property "semester" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 2331
ERROR - 2026-11-29 07:30:56 --> CP INPUT id=626 tingkat=1 id_mapel=9 nama=[Informatika]
ERROR - 2026-11-29 07:30:56 --> CP OUTPUT count=2
ERROR - 2026-11-29 07:30:56 --> Severity: Warning --> Attempt to read property "nama_mapel" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1865
ERROR - 2026-11-29 07:30:56 --> Severity: Warning --> Attempt to read property "nama_tingkat" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1865
ERROR - 2026-11-29 07:30:56 --> Severity: Warning --> Attempt to read property "nama_mapel" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 07:30:56 --> Severity: Warning --> Attempt to read property "nama_tingkat" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 07:30:56 --> Severity: Warning --> Attempt to read property "tahun_pelajaran" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 07:30:56 --> Severity: Warning --> Attempt to read property "semester" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 07:30:56 --> Severity: Warning --> Attempt to read property "nama_ptk" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 07:30:56 --> Severity: Warning --> Attempt to read property "nama_mapel" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 2329
ERROR - 2026-11-29 07:30:56 --> Severity: Warning --> Attempt to read property "nama_tingkat" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 2330
ERROR - 2026-11-29 07:30:56 --> Severity: Warning --> Attempt to read property "semester" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 2331
ERROR - 2026-11-29 07:41:09 --> CP INPUT id=626 tingkat=1 id_mapel=9 nama=[Informatika]
ERROR - 2026-11-29 07:41:10 --> CP OUTPUT count=2
ERROR - 2026-11-29 07:41:10 --> Severity: Warning --> Attempt to read property "nama_mapel" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1865
ERROR - 2026-11-29 07:41:10 --> Severity: Warning --> Attempt to read property "nama_tingkat" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1865
ERROR - 2026-11-29 07:41:10 --> Severity: Warning --> Attempt to read property "nama_mapel" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 07:41:10 --> Severity: Warning --> Attempt to read property "nama_tingkat" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 07:41:10 --> Severity: Warning --> Attempt to read property "tahun_pelajaran" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 07:41:10 --> Severity: Warning --> Attempt to read property "semester" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 07:41:10 --> Severity: Warning --> Attempt to read property "nama_ptk" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 07:41:10 --> Severity: Warning --> Attempt to read property "nama_mapel" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 2329
ERROR - 2026-11-29 07:41:10 --> Severity: Warning --> Attempt to read property "nama_tingkat" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 2330
ERROR - 2026-11-29 07:41:10 --> Severity: Warning --> Attempt to read property "semester" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 2331
ERROR - 2026-11-29 07:41:15 --> [AI-CPATP-TRACE] ENTER id=626 field=file_cp_atp semester= method=post uri=perangkat_pembelajaran/generate_berkas_ai/626
ERROR - 2026-11-29 07:41:15 --> [AI-CPATP-TRACE] POST_KEYS=field,semester_target,bentuk_soal,jumlah_pg,jumlah_essai,alokasi_waktu,custom_prompt,include_cover post_field='file_cp_atp'
ERROR - 2026-11-29 07:41:17 --> [AI-CPATP-TRACE] AI_REQUEST field=file_cp_atp prompt_bytes=9589
ERROR - 2026-11-29 07:41:36 --> [AI-CPATP-TRACE] AI_RESPONSE field=file_cp_atp success=1 text_bytes=15137 error=
ERROR - 2026-11-29 07:41:36 --> [AI-CPATP-TRACE] FILE_RESULT field=file_cp_atp generated_docx=1 exists=1 bytes=388146
ERROR - 2026-11-29 07:41:47 --> [AI-CPATP-TRACE] DRIVE_RESULT field=file_cp_atp id=1WpoPwDiKKT9m6PurhAF75mRojSR9imRJLfLwx6_Zv48 error= response_keys=kind,id,name,mimeType
ERROR - 2026-11-29 07:41:47 --> [AI-CPATP-TRACE] DB_COLUMNS field=file_cp_atp file_col=1 drive_col=1
ERROR - 2026-11-29 07:41:47 --> [AI-CPATP-TRACE] DB_RESULT field=file_cp_atp db_saved=1 payload={"file_cp_atp":"KF06AB7-CP-ATP-Informatika-VII-2026-2027.docx","cp_atp_drive_file_id":"1WpoPwDiKKT9m6PurhAF75mRojSR9imRJLfLwx6_Zv48"} db_error={"code":0,"message":""}
ERROR - 2026-11-29 07:41:47 --> [AI-CPATP-TRACE] DB_VERIFY field=file_cp_atp file=1 drive=1
ERROR - 2026-11-29 07:41:48 --> CP INPUT id=626 tingkat=1 id_mapel=9 nama=[Informatika]
ERROR - 2026-11-29 07:41:48 --> CP OUTPUT count=2
ERROR - 2026-11-29 07:41:48 --> Severity: Warning --> Attempt to read property "nama_mapel" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1865
ERROR - 2026-11-29 07:41:48 --> Severity: Warning --> Attempt to read property "nama_tingkat" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1865
ERROR - 2026-11-29 07:41:48 --> Severity: Warning --> Attempt to read property "nama_mapel" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 07:41:48 --> Severity: Warning --> Attempt to read property "nama_tingkat" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 07:41:48 --> Severity: Warning --> Attempt to read property "tahun_pelajaran" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 07:41:48 --> Severity: Warning --> Attempt to read property "semester" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 07:41:48 --> Severity: Warning --> Attempt to read property "nama_ptk" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 1871
ERROR - 2026-11-29 07:41:48 --> Severity: Warning --> Attempt to read property "nama_mapel" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 2329
ERROR - 2026-11-29 07:41:48 --> Severity: Warning --> Attempt to read property "nama_tingkat" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 2330
ERROR - 2026-11-29 07:41:48 --> Severity: Warning --> Attempt to read property "semester" on array C:\xampp85\htdocs\mkdcnew\application\views\perangkat_pembelajaran\detail.php 2331
