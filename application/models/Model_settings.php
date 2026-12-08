<?php 
defined('BASEPATH') OR exit('No direct script access allowed');

class Model_settings extends CI_Model {
    protected $table;
    function __construct() {
        parent::__construct();
        $this->table = 'tbl_settings';
    }

    public function get_fields($where = array()) {
        $this->db->order_by('id', 'asc');
        $this->db->where($where);
        $query = $this->db->get($this->table);
        $result = $query->result();
        return $this->rows2Array($result);
    }

    public function annual_leave_days() {
        $fields = $this->get_fields(array('field' => 'annual_leave_days'));
        $value = $fields['annual_leave_days'] ?? 25;
        $days = filter_var($value, FILTER_VALIDATE_INT, array('options' => array('min_range' => 0, 'max_range' => 366)));
        return $days === false ? 25 : $days;
    }

    public function rows2Array($fields_rows) {
        $result = [];
        foreach ($fields_rows as $row) {
            $result[$row->field] = $row->value;
        }
        return $result;
    }

    public function update_fields($fields) {
        foreach ($fields as $field => $value) {
            $this->update_field($field, $value);
        }
    }

    public function update_field($field, $value) {
        $this->db->update(
            $this->table, 
            ['value' => $value],
            ['field' => $field]
        );
    }

    public function set_field($field, $value) {
        $exists = $this->db
            ->where('field', $field)
            ->count_all_results($this->table) > 0;

        if ($exists) {
            $this->update_field($field, $value);
            return;
        }

        $this->db->insert($this->table, [
            'field' => $field,
            'value' => $value,
        ]);
    }
}
