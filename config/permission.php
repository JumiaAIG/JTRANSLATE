<?php

return [

    'acl_module' => [

        /*
         * This is your config for the application id name defined on ACL Module. This is used in some requests to
         * ACL Module, like permission creation.
         */
        'application_id' => env('ACL_MODULE_APPLICATION_ID'),

        /*
         * This is your config for the application code name defined on ACL Module. This is the same config as used on
         * the authentication config (config/services.php) added manually (see Readme.md).
         */
        'application_code' => env('ACL_MODULE_APPLICATION_CODE'),

        /*
         * With ACL Module we target our permissions against a "Target Type". This can be things like, COUNTRY, NETWORK,
         * APPLICATION and many others.
         *
         * Maybe the most used is COUNTRY, as we can assign a certain role and it's permission to be used just on one or
         * a set of countries.
         *
         * This config is mandatory. And only one is supported for now.
         */
        'target_type' => env('ACL_MODULE_TARGET_TYPE', 'COUNTRY'),

        /*
         * Acl Module has the option to compress the response
         */
        'compressed'  => env('ACL_MODULE_COMPRESSED', true),

        /*
         * This with the above config allows for filtering of permissions. If a user has permissions to several countries
         * and we know we want to filter it, for instance, we are on a specific country backend, we know that we should
         * only allow access for the country, so we can use this to easily achieve that.
         */
        'target_code' => env('ACL_MODULE_TARGET_CODE'),

        /*
         * Username for basic auth actions, like permission creation.
         *
         * (!) On ACL Module create, if not yet, a user for the application of machine type and generate basic auth
         * credentials (proper permissions are needed).
         */
        'basic_auth_username' => env('ACL_MODULE_BASIC_AUTH_USERNAME'),

        /*
         * Password for basic auth actions, like permission creation. Works with the other
         */
        'basic_auth_password' => env('ACL_MODULE_BASIC_AUTH_PASSWORD'),

    ],

    /*
     * If this is enabled, any new permission that does not exist on the system but exists on ACL Module,
     * will be automatically created.
     */
    'bidirectional_sync' => env('BIDIRECTIONAL_SYNC', false),

    /*
     * Set a delimiter used by your application to check for permission against a given target code (permission|target_code).
     *
     * Example: homepage|NG
     */
    'target_code_delimiter' => env('PERMISSION_DELIMITER', '|'),

    'cache' => [

        /*
         * By default all permissions are cached for 24 hours to speed up performance.
         * When permissions or roles are updated the cache is flushed automatically.
         */
        'expiration_time' => \DateInterval::createFromDateString('24 hours'),

        /*
         * The cache key used to store all permissions.
         */
        'key' => 'acl.permission.cache',

    ],

    /*
     * Used to log the ACL Module response and email used, upon login action.
     */
    'debug' => env('ACL_MODULE_DEBUG', false),

];