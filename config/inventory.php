<?php

return [
    /*
    | Default low-stock threshold (units) when medicine.min_stock_units is not set.
    */
    'default_min_stock_units' => (int) env('INVENTORY_DEFAULT_MIN_STOCK_UNITS', 10),
];