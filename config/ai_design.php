<?php

return [

    'limits' => [

        'per_client_24h' => [

            'analysis' => (int) env('AI_ANALYSIS_DAILY_LIMIT', 2),

            'image' => (int) env('AI_IMAGE_DAILY_LIMIT', 3),

            'panorama' => (int) env('AI_PANORAMA_DAILY_LIMIT', 2),

        ],

    ],

];
