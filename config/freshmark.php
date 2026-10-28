<?php

return [
    // Set PICKUP_GEOFENCE=false in .env to allow orders from anywhere (testing only)
    'pickup_geofence' => filter_var(env('PICKUP_GEOFENCE', true), FILTER_VALIDATE_BOOLEAN),
];