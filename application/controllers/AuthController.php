<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class AuthController extends CI_Controller {
	public function __construct()
	{
		parent::__construct();
		$this->load->library('form_validation');
		$this->load->helper('url');
		$this->load->helper('form');
		$this->load->model('AuthModel');
	}

	public function index()
	{
		if ($this->input->server('REQUEST_METHOD') === 'POST') {
			$this->form_validation->set_rules('first_name', 'First Name', 'required|trim|min_length[2]|max_length[50]');
			$this->form_validation->set_rules('last_name', 'Last Name', 'required|trim|min_length[2]|max_length[50]');
			$this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email|max_length[50]|is_unique[user_table.email]');
			$this->form_validation->set_rules('password', 'Password', 'required|min_length[2]|max_length[255]');
			$this->form_validation->set_rules('user_type', 'User Type', 'required|in_list[Employee,Dealer]');


			if ($this->form_validation->run() == FALSE) {
				$response = array(
					'success' => false,
					'errors' => array()
				);

				$errors = $this->form_validation->error_array();
				foreach ($errors as $field => $error) {
					$response['errors'][$field] = $error;
				}

				$this->output
					->set_content_type('application/json')
					->set_output(json_encode($response));
				return;
			}

			$data = array(
				'firstname' => $this->input->post('first_name'),
				'lastname' => $this->input->post('last_name'),
				'email' => $this->input->post('email'),
				'password' => password_hash($this->input->post('password'), PASSWORD_DEFAULT),
				'user_type' => strtolower($this->input->post('user_type')),
				'created_at' => date('Y-m-d H:i:s'),
				'updated_at' => date('Y-m-d H:i:s')
			);

			$result = $this->AuthModel->signup($data);

			if ($result) {
				$response = array(
					'success' => true,
					'message' => 'Sign up successful! You can now sign in.'
				);
			} else {
				$response = array(
					'success' => false,
					'message' => 'An error occurred. Please try again later.'
				);
			}

			
			$this->output
				->set_content_type('application/json')
				->set_output(json_encode($response));
		} else {
			
			$this->load->view('signup.html');
		}
	}

    public function signin()
	{
		$this->load->view('signin.html');
	}
}
