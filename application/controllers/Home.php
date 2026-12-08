<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Home extends MY_Controller {

	function __construct()
	{
        parent::__construct();
    }

	public function index()
	{
		$this->load->model('Model_settings', 'Settings');
		$settings = $this->Settings->get_fields(array('field' => 'Website_name'));
		$this->load->view('view_home', array(
			'page_title' => trim($settings['Website_name'] ?? ''),
		));
	}
}
