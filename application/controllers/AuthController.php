<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class AuthController extends CI_Controller {
	public function __construct()
	{
		parent::__construct();
		$this->load->library('form_validation');
		$this->load->library('session');
		$this->load->helper('url');
		$this->load->helper('form');
		$this->load->model('AuthModel');
		
		header('Access-Control-Allow-Origin: *');
		header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
		header('Access-Control-Allow-Headers: Content-Type');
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
		if ($this->input->server('REQUEST_METHOD') === 'POST') {
			$email = $this->input->post('email');
			$password = $this->input->post('password');
			
			// Validate email and password
			$this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email');
			$this->form_validation->set_rules('password', 'Password', 'required');
			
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
			
			$user = $this->AuthModel->get_user_by_email($email);
			
			if (!$user) {
				$response = array(
					'success' => false,
					'message' => 'Invalid email or password.'
				);
				$this->output
					->set_content_type('application/json')
					->set_output(json_encode($response));
				return;
			}
			
			if (!password_verify($password, $user->password)) {
				$response = array(
					'success' => false,
					'message' => 'Invalid email or password.'
				);
				$this->output
					->set_content_type('application/json')
					->set_output(json_encode($response));
				return;
			}
			
			if (strtolower($user->user_type) === 'dealer') {
				$needsProfileCompletion = $this->AuthModel->needs_profile_completion($user->id);
				
				if ($needsProfileCompletion) {
					$city = $this->input->post('city');
					$state = $this->input->post('state');
					$zipcode = $this->input->post('zipcode');
					
					if ($city && $state && $zipcode) {
						$this->form_validation->set_rules('city', 'City', 'required|trim|max_length[50]');
						$this->form_validation->set_rules('state', 'State', 'required|trim|max_length[50]');
						$this->form_validation->set_rules('zipcode', 'Zipcode', 'required|trim|max_length[10]');
						
						if ($this->form_validation->run() == FALSE) {
							$response = array(
								'success' => false,
								'errors' => array(),
								'needs_profile_completion' => true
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
						
						$updateData = array(
							'city' => $city,
							'state' => $state,
							'zipcode' => $zipcode,
							'updated_at' => date('Y-m-d H:i:s')
						);
						
						$result = $this->AuthModel->update_dealer_profile($user->id, $updateData);
						
						if ($result) {
							$session_data = array(
								'user_id' => $user->id,
								'email' => $user->email,
								'user_type' => $user->user_type,
								'firstname' => $user->firstname,
								'lastname' => $user->lastname,
								'logged_in' => true
							);
							$this->session->set_userdata($session_data);
							
							$response = array(
								'success' => true,
								'message' => 'Profile completed successfully!',
								'redirect_url' => base_url('index.php/AuthController/view')
							);
						} else {
							$response = array(
								'success' => false,
								'message' => 'Failed to update profile. Please try again.',
								'needs_profile_completion' => true
							);
						}
					} else {
						$response = array(
							'success' => true,
							'needs_profile_completion' => true,
							'message' => 'Please complete your profile information.'
						);
					}
				} else {
					$session_data = array(
						'user_id' => $user->id,
						'email' => $user->email,
						'user_type' => $user->user_type,
						'firstname' => $user->firstname,
						'lastname' => $user->lastname,
						'logged_in' => true
					);
					$this->session->set_userdata($session_data);
					
					$response = array(
						'success' => true,
						'message' => 'Sign in successful!',
						'redirect_url' => base_url('index.php/AuthController/view')
					);
				}
			} else {
				$session_data = array(
					'user_id' => $user->id,
					'email' => $user->email,
					'user_type' => $user->user_type,
					'firstname' => $user->firstname,
					'lastname' => $user->lastname,
					'logged_in' => true
				);
				$this->session->set_userdata($session_data);
				
				$response = array(
					'success' => true,
					'message' => 'Sign in successful!',
					'redirect_url' => base_url('index.php/AuthController/view')
				);
			}
			
			$this->output
				->set_content_type('application/json')
				->set_output(json_encode($response));
		} else {
			$this->load->view('signin.html');
		}
	}
	
	public function view()
	{
		if (!$this->session->userdata('logged_in')) {
			redirect('AuthController/signin');
			return;
		}
		
		$user_type = $this->session->userdata('user_type');
		$user_id = $this->session->userdata('user_id');
		
		
		$per_page = 5;
		$page = $this->input->get('page') ? (int)$this->input->get('page') : 1;
		$offset = ($page - 1) * $per_page;
		$search_zipcode = $this->input->get('zipcode') ? trim($this->input->get('zipcode')) : '';
		
		if (strtolower($user_type) === 'employee') {
			$data['users'] = $this->AuthModel->get_all_users_paginated($per_page, $offset, $search_zipcode);
			$total_records = $this->AuthModel->count_all_users($search_zipcode);
		} else {
			
			$data['users'] = $this->AuthModel->get_user_by_id($user_id);
			$total_records = 1;
		}
		
		$data['current_page'] = $page;
		$data['per_page'] = $per_page;
		$data['total_records'] = $total_records;
		$data['total_pages'] = ceil($total_records / $per_page);
		$data['search_zipcode'] = $search_zipcode;
		$data['user_type'] = $user_type;
		$data['logged_user'] = array(
			'id' => $this->session->userdata('user_id'),
			'email' => $this->session->userdata('email'),
			'firstname' => $this->session->userdata('firstname'),
			'lastname' => $this->session->userdata('lastname')
		);
		
		$this->load->view('view.html', $data);
	}

	public function update_user_location()
	{
		if (!$this->session->userdata('logged_in')) {
			$response = array(
				'success' => false,
				'message' => 'Unauthorized access.'
			);
			$this->output
				->set_content_type('application/json')
				->set_output(json_encode($response));
			return;
		}
		
		$user_id = $this->input->post('user_id');
		$user_type = $this->session->userdata('user_type');
		$logged_user_id = $this->session->userdata('user_id');
		
		if (strtolower($user_type) === 'dealer' && $user_id != $logged_user_id) {
			$response = array(
				'success' => false,
				'message' => 'You can only edit your own data.'
			);
			$this->output
				->set_content_type('application/json')
				->set_output(json_encode($response));
			return;
		}
		
		$this->form_validation->set_rules('user_id', 'User ID', 'required|integer');
		$this->form_validation->set_rules('city', 'City', 'required|trim|max_length[50]');
		$this->form_validation->set_rules('state', 'State', 'required|trim|max_length[50]');
		$this->form_validation->set_rules('zipcode', 'Zipcode', 'required|trim|max_length[10]');
		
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
			'city' => $this->input->post('city'),
			'state' => $this->input->post('state'),
			'zipcode' => $this->input->post('zipcode')
		);
		
		$result = $this->AuthModel->update_user_location($user_id, $data);
		
		if ($result) {
			$response = array(
				'success' => true,
				'message' => 'Location updated successfully!'
			);
		} else {
			$response = array(
				'success' => false,
				'message' => 'Failed to update location. Please try again.'
			);
		}
		
		$this->output
			->set_content_type('application/json')
			->set_output(json_encode($response));
	}
	
	public function logout()
	{
		$this->session->sess_destroy();
		redirect('AuthController/signin');
	}
}
