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

	public function needs_profile_completion($user_id)
	{
		$this->db->select('city, state, zipcode');
		$this->db->where('id', $user_id);
		$query = $this->db->get('user_table');
		
		if ($query->num_rows() > 0) {
			$user = $query->row();
			if (empty($user->city) || empty($user->state) || empty($user->zipcode)) {
				return true;
			}
		}
		return false;
	}

	public function update_dealer_profile($user_id, $data)
	{
		try {
			$this->db->where('id', $user_id);
			$result = $this->db->update('user_table', $data);
			
			return $result;
		} catch (Exception $e) {
			log_message('error', 'Update dealer profile error: ' . $e->getMessage());
			return false;
		}
	}

	public function get_all_users()
	{
		$this->db->select('id, firstname, lastname, email, user_type, city, state, zipcode, created_at, updated_at');
		$this->db->order_by('created_at', 'DESC');
		$query = $this->db->get('user_table');
		
		if ($query->num_rows() > 0) {
			return $query->result();
		}
		return array();
	}

	public function get_user_by_id($user_id)
	{
		$this->db->select('id, firstname, lastname, email, user_type, city, state, zipcode, created_at, updated_at');
		$this->db->where('id', $user_id);
		$query = $this->db->get('user_table');
		
		if ($query->num_rows() > 0) {
			return array($query->row());
		}
		return array();
	}

	public function get_all_users_paginated($limit, $offset, $search_zipcode = '')
	{
		$this->db->select('id, firstname, lastname, email, user_type, city, state, zipcode, created_at, updated_at');
		
		if (!empty($search_zipcode)) {
			$this->db->like('zipcode', $search_zipcode);
		}
		
		$this->db->order_by('created_at', 'DESC');
		$this->db->limit($limit, $offset);
		$query = $this->db->get('user_table');
		
		if ($query->num_rows() > 0) {
			return $query->result();
		}
		return array();
	}

	public function count_all_users($search_zipcode = '')
	{
		if (!empty($search_zipcode)) {
			$this->db->like('zipcode', $search_zipcode);
		}
		return $this->db->count_all_results('user_table');
	}

	public function search_users_by_zipcode($zipcode, $limit, $offset)
	{
		$this->db->select('id, firstname, lastname, email, user_type, city, state, zipcode, created_at, updated_at');
		$this->db->like('zipcode', $zipcode);
		$this->db->order_by('created_at', 'DESC');
		$this->db->limit($limit, $offset);
		$query = $this->db->get('user_table');
		
		if ($query->num_rows() > 0) {
			return $query->result();
		}
		return array();
	}

	public function update_user_location($user_id, $data)
	{
		try {
			$updateData = array(
				'city' => $data['city'],
				'state' => $data['state'],
				'zipcode' => $data['zipcode'],
				'updated_at' => date('Y-m-d H:i:s')
			);
			
			$this->db->where('id', $user_id);
			$result = $this->db->update('user_table', $updateData);
			
			return $result;
		} catch (Exception $e) {
			log_message('error', 'Update user location error: ' . $e->getMessage());
			return false;
		}
	}
}
