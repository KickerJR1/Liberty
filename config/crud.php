<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  Config
 * @brief    Configuration for crud.
 */
return [
    /*
    |--------------------------------------------------------------------------
    | Generic CRUD Resource Definitions
    |--------------------------------------------------------------------------
    |
    | Register backend resources that should be handled by the generic
    | CRUD controller. Each entry key becomes the {resource} segment in the
    | /admin/data/{resource} routes. The shape of each definition:
    |
    | 'resource_key' => [
    |     'table' => 'database_table_name',
    |     'primary_key' => 'id', // optional, defaults to "id"
    |     'permission' => 'admin/data/resource_key', // ACL resource to check
    |     'label' => 'Human Readable Name', // optional, used for log messages
    |     'columns' => [
    |         'column_name' => [
    |             'type' => 'string|int|bool|float|datetime',
    |             'required' => true|false,
    |             'nullable' => true|false,
    |             'max' => 255, // for strings
    |             'enum' => ['allowed', 'values'],
    |             'writable' => true|false, // default true
    |             'searchable' => true|false, // default false
    |             'default' => null,
    |         ],
    |     ],
    |     'per_page' => 25,
    |     'default_sort' => ['column' => 'id', 'direction' => 'desc'],
    |     'allow_delete' => true,
    | ],
    |
    | Keep this array empty until you are ready to register a concrete dataset.
    | Examples above illustrate the available settings.
    |
    */
    'resources' => [
        // 'example' => [
        //     'table' => 'menu',
        //     'permission' => 'admin/menu',
        //     'label' => 'Example Menu Records',
        //     'columns' => [
        //         'title' => ['type' => 'string', 'required' => true, 'max' => 100, 'searchable' => true],
        //         'link' => ['type' => 'string', 'nullable' => true, 'max' => 255],
        //         'visible' => ['type' => 'bool', 'default' => 1],
        //     ],
        // ],
    ],
];


