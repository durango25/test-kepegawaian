<?php

namespace App\Classes;

use Illuminate\Support\Facades\DB;

class SortingClass {
    
	private $table;

    public function __construct($table) {
		$this->table = $table;
	}

    public function sorting($id, $sort, $subset_where = array()) {
		$this->sorting_all($subset_where);
        $selected = DB::table($this->table)
                    ->where('id', $id)->first();
        $list = DB::table($this->table)
                ->select('id', 'sort_number')
                ->where($subset_where)
                ->orderBy(DB::raw('ISNULL(sort_number), sort_number'), 'ASC')
                ->get()
                ->toArray();
		return $this->sorting_list($id, $sort, $list, $selected);
	}

    public function sort_max($subset_where = array()) {
        $sort = DB::table($this->table)
                ->selectRaw('MAX(sort_number) as max')
                ->where($subset_where)
                ->first();
        return $sort->max;
    }

	private function sorting_all($subset_where = array()) {
        $sort_duplicate = DB::table($this->table)
                          ->selectRaw('COUNT(id) as c')
                          ->where($subset_where)
                          ->groupBy('sort_number')
                          ->havingRaw('c > 1')
                          ->get();
        $sort_null = DB::table($this->table)
                     ->select('id')
                     ->where($subset_where)
                     ->where('sort_number', null)
                     ->limit(1)
                     ->first();
		$list = array();
		if ($sort_duplicate->count() > 0 or $sort_null) {
            $list = DB::table($this->table)
                    ->select('id')
                    ->where($subset_where)
                    ->orderBy(DB::raw('ISNULL(sort_number), sort_number'), 'ASC')
                    ->get()
                    ->toArray();
		}
		for ($i=0; $i<count($list); $i++) {
			$data['sort_number'] = $i + 1;
            DB::table($this->table)->where('id', $list[$i]->id)->update($data);
		}
	}

	private function sorting_list($id, $sort, $list, $selected) {
		for ($i=0; $i<count($list); $i++) {
			if ($list[$i]->id == $id)
				break;
		}

		if ($sort == 'down') {
			if ($i >= count($list) - 1) return;
			$dataAboveOrBelow = $list[$i + 1];
		}
		if ($sort == 'up') {
			if ($i <= 0) return;
			$dataAboveOrBelow = $list[$i - 1];
		}

        // Change sort number
        DB::table($this->table)->where('id', $dataAboveOrBelow->id)->update(['sort_number' => $selected->sort_number]);
        DB::table($this->table)->where('id', $selected->id)->update(['sort_number' => $dataAboveOrBelow->sort_number]);
	
		return (int)$dataAboveOrBelow->sort_number;
	}

}
?>