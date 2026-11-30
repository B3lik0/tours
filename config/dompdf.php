<?php

return [

    'show_warnings' => false,

    /*
    | Voucher rendering never loads images, CSS or fonts from the network and
    | only reads local files inside storage/ and resources/.
    */
    'options' => [
        'chroot' => array_values(array_filter([
            realpath(storage_path()),
            realpath(resource_path()),
        ], fn ($path): bool => is_string($path))),
        'isRemoteEnabled' => false,
        'isHtml5ParserEnabled' => true,
        'enableJavascript' => false,
        'enablePhp' => false,
        'allowedProtocols' => ['data://' => ['rules' => []]],
        'defaultFont' => 'DejaVu Sans',
        'defaultPaperSize' => 'a4',
        'defaultPaperOrientation' => 'portrait',
    ],

];
