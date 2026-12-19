<?php

return [

    /*
    | CAD uploads are restricted to this allow-list. Settings may narrow it,
    | but they cannot add executable or script types.
    */
    'cad_extensions' => ['stl', 'step', 'stp', 'iges', 'igs', '3dm', 'dwg', 'dxf', 'obj', 'zip'],

    'cad_max_kb' => 51200,

    'image_mimes' => ['jpg', 'jpeg', 'png', 'webp'],

    'video_mimes' => ['mp4', 'webm'],

    'image_max_kb' => 8192,

    'video_max_kb' => 51200,

];
