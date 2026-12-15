<?php

return [
    'list_per_page' => max(1, min(100, (int) env('DATATABLE_LIST_PER_PAGE', 15))),
];
