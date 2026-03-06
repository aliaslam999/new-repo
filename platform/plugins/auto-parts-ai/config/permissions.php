<?php

return [
    [
        'name' => 'Auto parts ais',
        'flag' => 'auto-parts-ai.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'auto-parts-ai.create',
        'parent_flag' => 'auto-parts-ai.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'auto-parts-ai.edit',
        'parent_flag' => 'auto-parts-ai.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'auto-parts-ai.destroy',
        'parent_flag' => 'auto-parts-ai.index',
    ],
];
