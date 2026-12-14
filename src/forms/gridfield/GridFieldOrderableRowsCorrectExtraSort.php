<?php

use SilverStripe\Forms\GridField\GridField;
use SilverStripe\ORM\DataList;
use Symbiote\GridFieldExtensions\GridFieldOrderableRows;
use SilverStripe\Model\List\SS_List;

class GridFieldOrderableRowsCorrectExtraSort extends GridFieldOrderableRows
{
    public function getManipulatedData(GridField $grid, SS_List $list) {
        $state = $grid->getState();
        $sorted = (bool) ((string) $state->GridFieldSortableHeader->SortColumn);

        // If the data has not been sorted by the user, then sort it by the
        // sort column, otherwise disable reordering.
        $state->GridFieldOrderableRows->enabled = !$sorted;

        if(!$sorted) {
            $sortterm = '';
            if ($this->extraSortFields) {
                if (is_array($this->extraSortFields)) {
                    foreach($this->extraSortFields as $col => $dir) {
                        $sortterm .= "$col $dir, ";
                    }
                } else {
                    $sortterm = $this->extraSortFields.', ';
                }
            }
            if (!$list instanceof DataList) {
                return $list->sort($this->getSortField());
            }
            $sortterm = '"'.$this->getSortTable($list).'"."'.$this->getSortField().'", ' . trim($sortterm, ',\ ');
            return $list->orderBy($sortterm);
        } else {
            return $list;
        }
    }
}
