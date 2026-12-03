<?php

namespace Elemailer_Lite\Core;

defined('ABSPATH') || exit;

/**
 * core rest api init class
 * used for creting rest api by extending it
 *
 * @author elEmailer
 * @since 1.0.0
 */
abstract class Api
{

    public $prefix = '';
    public $param = '';
    public $request = null;

    /**
     * constructor function
     *
     * @return constructor
     * @since 1.0.0
     */
    public function __construct()
    {
        $this->config();
        $this->init();
    }

    /**
     * rest api configuration function
     * implement from child
     *
     * @return void
     * @since 1.0.0
     */
    public abstract function config();

    /**
     * register rest api function
     *
     * @return void
     * @since 1.0.0
     */
    public function init()
    {
        add_action('rest_api_init', function () {
            register_rest_route(untrailingslashit('elemailer_lite/v1/' . $this->prefix), '/(?P<action>\w+)/' . ltrim($this->param, '/'), array(
                'methods' => \WP_REST_Server::ALLMETHODS,
                'callback' => [$this, 'action'],
                // Template-setting routes read/write email settings, so keep them admin-only.
                'permission_callback' => function () {
                    return current_user_can('manage_options');
                },
            ));
        });
    }

    /**
     * rest api register callback function
     *
     * @param array $request
     *
     * @return void
     * @since 1.0.0
     */
    public function action($request)
    {
        $this->request = $request;
        $action_class = strtolower($this->request->get_method()) . '_' . $this->request['action'];

        if (method_exists($this, $action_class)) {
            return $this->{$action_class}();
        }

        return new \WP_Error('rest_no_route', __('No route was found matching the URL and request method.'), array('status' => 404));
    }
}
