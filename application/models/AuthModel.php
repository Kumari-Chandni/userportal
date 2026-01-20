<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class AuthModel extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
	}

	public function signup($data)
	{
		try {
			// Insert user data into users table
			$result = $this->db->insert('user_table', $data);
			
			if ($result) {
				return $this->db->insert_id();
			} else {
				return false;
			}
		} catch (Exception $e) {
			log_message('error', 'Signup error: ' . $e->getMessage());
			return false;
		}
	}

	public function get_user_by_email($email)
	{
		$this->db->where('email', $email);
		$query = $this->db->get('user_table');
		
		if ($query->num_rows() > 0) {
			return $query->row();
		}
		return false;
	}
}
