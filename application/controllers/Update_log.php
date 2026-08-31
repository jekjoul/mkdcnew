<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Update_log extends CI_Controller
{
    public $page_data;

    public function __construct()
    {
        parent::__construct();
        $this->page_data = [];
        $this->page_data['page'] = new stdClass();
    }

    public function index()
    {
        $this->page_data['page']->title = 'Update Log';
        $this->page_data['page']->titleUrl = 'update_log';
        $this->page_data['page']->subtitle = 'Log Pembaruan Aplikasi';
        $this->page_data['page']->subtitleUrl = 'update_log';
        $this->page_data['page']->icon = 'solar:history-linear';

        $logs = [];
        $file_path = APPPATH . 'config/app_updates.json';
        if (file_exists($file_path)) {
            $data = @file_get_contents($file_path);
            $logs = json_decode($data, true) ?: [];
        }

        $this->page_data['logs'] = $logs;
        $this->load->view('update_log/index', $this->page_data);
    }
}
