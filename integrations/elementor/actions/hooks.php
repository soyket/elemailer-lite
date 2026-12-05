<?php

namespace Elemailer_Lite\Integrations\Elementor\Actions;

defined('ABSPATH') || exit;

use \Elementor\Controls_Manager;
use \Elementor\Utils;


/**
 * all hook related class for activating some extra functionality based on elementor
 *
 * @author elEmailer
 * @since 1.0.0
 */
class Hooks
{
    use \Elemailer_Lite\Traits\Singleton;

    /**
     * initial function of this class
     *
     * @since 1.0.0
     */
    public function trigger_elementor_free_actions()
    {
        // add template select control in elementor form widget
        add_action('elementor/element/form/section_email/before_section_end', [$this, 'email_template_selector'], 10, 2);

        // add template select control in elementor form widget
        add_action('elementor/element/form/section_email_2/before_section_end', [$this, 'email2_template_selector'], 10, 2);

        // add custom background control in section control
        add_action('elementor/element/section/section_background/before_section_end', [$this, 'section_background'], 10, 2);

        // change the title of the setting panel for our email type
        add_filter('elementor/document/config', [$this, 'register_document_config'],10,2);


        // remove container experiement inside elemailer since @1.2
        add_action( 'elementor/experiments/default-features-registered', [$this, 'remove_container_experiment'],1);
        
        add_filter( 'elementor/admin/localize_settings', [$this, 'remove_all_experiment_requirement'],1);

        // Run late so Elemailer can remove promotion data after Elementor adds it.
        add_filter( 'elementor/editor/localize_settings', [$this, 'remove_editor_promotions'], 999);

        // Widget creation is an Angie promotion surface, not an email-template tool.
        add_filter( 'elementor/editor/v2/packages', [$this, 'remove_editor_widget_creation_package'], 999);
        add_filter( 'elementor/editor/panel/get_pro_details', [$this, 'remove_editor_get_pro_banner'], 999);

    }

    /**
     * function for activate elementor pro functionality
     *
     * @return void
     * @since 1.0.0
     */
    public function trigger_elementor_pro_actions()
    {
        // elementor form submission catch hook

        //@since v1.0.3 after it introduced Form_Actions_Registrar class to add control
        // Fallback for older releases before 3.5 pro ie: 3.4.2


        if(class_exists('\ElementorPro\Modules\Forms\Registrars\Form_Actions_Registrar')){

            add_action('elementor_pro/forms/actions/register', [$this, 'trigger_elementor_form_submission_new']);

        }else{

            add_action('elementor_pro/forms/form_submitted', [$this, 'trigger_elementor_form_submission']);

        }
    }
    
    /**
     * catch elementor pro form submission function - 3.5 pro new version support
     *
     * @param object $module
     * @since 1.0.3
     */
    public function trigger_elementor_form_submission_new($module)
    {
        // override email class of elementor pro
        $module->register(new Void_Email());

        // override email2 class of elementor pro
        $module->register(new Void_Email2());
    }
    /**
     * catch elementor pro form submission function for older version ie:3.4.2
     * has to be removed going forward
     * @param object $module
     * @since 1.0.0
     */
    public function trigger_elementor_form_submission($module)
    {
        // override email class of elementor pro
        $module->add_form_action('email', new Void_Email());

        // override email2 class of elementor pro
        $module->add_form_action('email2', new Void_Email2());
    } 

     

    /**
     * option for selecting elemailer lite template function in form widget
     *
     * @param object $element
     * @param array $args
     * @since 1.0.0
     */
    public function email_template_selector($element, $args)
    {
        // add a control
        $element->add_control(
            'show_elemailer_email_template_selector',
            [
                'label' => esc_html__('Use Elemailer Lite', 'elemailer-lite'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => esc_html__('Yes', 'elemailer-lite'),
                'label_off' => esc_html__('No', 'elemailer-lite'),
                'return_value' => 'yes',
                'default' => 'no',
            ]
        );

        $element->add_control(
            'select_elemailer_email_template',
            [
                'label' => esc_html__('Select elemailer lite template', 'elemailer-lite'),
                'type' => Controls_Manager::SELECT,
                'label_block' => true,
                'options' => \Elemailer_Lite\App\Form_Template\Action::instance()->get_all_template(),
                'condition' => [
                    'show_elemailer_email_template_selector' => 'yes',
                ],
            ]
        );
    }

    /**
     * option for selecting elemailer lite template function in form widget
     *
     * @param object $element
     * @param array $args
     * @since 1.0.0
     */
    public function email2_template_selector($element, $args)
    {
        // add a control
        $element->add_control(
            'show_elemailer_email_template_selector_2',
            [
                'label' => esc_html__('Use elemailer lite template', 'elemailer-lite'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => esc_html__('Yes', 'elemailer-lite'),
                'label_off' => esc_html__('No', 'elemailer-lite'),
                'return_value' => 'yes',
                'default' => 'no',
            ]
        );

        $element->add_control(
            'select_elemailer_email_template_2',
            [
                'label' => esc_html__('Select elemailer lite template', 'elemailer-lite'),
                'type' => Controls_Manager::SELECT,
                'label_block' => true,
                'options' => \Elemailer_Lite\App\Form_Template\Action::instance()->get_all_template(),
                'condition' => [
                    'show_elemailer_email_template_selector_2' => 'yes',
                ],
            ]
        );
    }
    
    /**
     * Remove the container experiement. TO DO: in future further modification will be needed for sure.
     * @since 1.2
     */
    public function remove_container_experiment( $manager ) {
        if(isset( $_GET['post']) && in_array( get_post_type($_GET['post']), ['em-form-template', 'em-emails-template'] ) ){
          
        // @since 1.8 we no longer need it because of remove_all_experiement_requirement system. we will remove it later
         // patch for fixing fatal error on elementor loop builder as it reqires container. So we are initializing fake loop
         // require_once('container.php');

         // $manager returns an object 
        if ($manager instanceof \Elementor\Core\Experiments\Manager) {

            // The experiment values are private, so using Reflection allow us to take 'features' private properties
            $reflection = new \ReflectionClass($manager);
            $property = $reflection->getProperty('features');
            $property->setAccessible(true);
            $features = $property->getValue($manager);

            // Print the experiment names in case you need to check the name of the experiment you want to disable
            //error_log( print_r($features, true) );

            // Check for an experiment and disable it (this example disables optimized control loading)
            if (isset($features['container'])) {
                $features['container']['state'] = 'inactive';
                $property->setValue($manager, $features);
            }
        }

        return $manager;

   
         
          }
    }

    
    public function remove_all_experiment_requirement( $settings ) {
          if(isset( $_GET['post']) && in_array( get_post_type($_GET['post']), ['em-form-template', 'em-emails-template'] ) ){
           
            $settings['experiments']='';
            
            return $settings; //return empty expreiemt list for our post types
         
          }
          return $settings; // return original value
    }

    /**
     * Remove Elementor promotion data that does not apply to email templates.
     *
     * The V2 editing panel renders its sticky promotion from
     * `editingPanelStickyPromotion`, the Pro setup banner reads
     * `proSetupPromotion`, and Angie's guide auto-show reads `angie.autoShow`.
     * The panel search view also reads `promotionWidgets`,
     * `integrationWidgets`, and `elementsPresets` directly by title/keyword,
     * so hiding panel categories alone would not keep those entries out of
     * search. Legacy/navigator promotions are handled in editor CSS because
     * Elementor does not expose a clean off switch for them.
     *
     * @param mixed $settings Editor settings.
     * @return mixed
     */
    public function remove_editor_promotions( $settings ) {
        if ( ! is_array( $settings ) ) {
            return $settings;
        }

        $post_id = isset( $settings['initial_document']['id'] ) ? (int) $settings['initial_document']['id'] : 0;
        if ( ! $post_id ) {
            $post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only editor context check.
        }

        if ( $post_id && in_array( get_post_type( $post_id ), ['em-form-template', 'em-emails-template'], true ) ) {
            unset( $settings['editingPanelStickyPromotion'] );
            unset( $settings['proSetupPromotion'] );
            unset( $settings['v4Promotions'] );

            // Search results are built from these arrays, not by panel category.
            $settings['promotionWidgets'] = [];
            $settings['integrationWidgets'] = [];
            $settings['elementsPresets'] = [];
            $settings['atomicWidgetPromotions'] = [];

            if ( isset( $settings['angie'] ) && is_array( $settings['angie'] ) ) {
                $settings['angie']['autoShow'] = false;
            }
        }

        return $settings;
    }

    /**
     * Remove Elementor's widget-creation package from Elemailer documents.
     *
     * The package only listens for Elementor's create-widget event and opens
     * the Angie install/use modal. The legacy search footer itself is handled
     * in editor-chrome.js by removing its Marionette templates through
     * Elementor's panel elements hook.
     *
     * @param mixed $packages Editor V2 package names.
     * @return mixed
     */
    public function remove_editor_widget_creation_package( $packages ) {
        if ( ! is_array( $packages ) || ! $this->is_elemailer_editor_request() ) {
            return $packages;
        }

        return array_values( array_diff( $packages, ['editor-widget-creation'] ) );
    }

    /**
     * Replace Elementor's panel Get Pro banner with Elemailer's Pro promotion.
     *
     * Elementor's panel-elements template renders #elementor-panel-get-pro-elements
     * only when the filtered `show_banner` flag is true. Elemailer CSS repurposes
     * that banner area for its own Pro promotion, so hiding the banner would also
     * remove Elemailer's promotion. Keep the banner slot, but point it at Elemailer.
     *
     * @param mixed $details Panel Get Pro details.
     * @return mixed
     */
    public function remove_editor_get_pro_banner( $details ) {
        if ( is_array( $details ) && $this->is_elemailer_editor_request() ) {
            $details['show_banner'] = true;
            $details['message'] = esc_html__( 'Get More with Elemailer Pro', 'elemailer-lite' );
            $details['link'] = 'https://elemailer.com/pricing/';
            $details['button_text'] = esc_html__( 'Get Access!', 'elemailer-lite' );
        }

        return $details;
    }

    /**
     * Whether the current Elementor editor request is for an Elemailer template.
     *
     * @return bool
     */
    private function is_elemailer_editor_request() {
        $document_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only editor context check.

        if ( ! $document_id ) {
            $document_id = get_the_ID();
        }

        return $document_id && in_array( get_post_type( $document_id ), ['em-form-template', 'em-emails-template'], true );
    }

    // passed array, id of the page
    public function register_document_config($obj, $id){

        if(!in_array( get_post_type($id), ['em-form-template', 'em-emails-template'] ) ){
            // Return the incoming config for non-Elemailer documents. Returning
            // null breaks later Elementor filters that expect an array.
            return $obj;
        } 

        $obj['settings']['panelPage']['title'] = __('Email Settings','elemailer');
        $obj['urls']['exit_to_dashboard'] =  empty(wp_get_referer()) ? admin_url() : wp_get_referer();
        
        return $obj;
    }


    /**
     * custom control add in section of elementor for adding background
     *
     * @param object $element
     * @param array $args
     * @return void
     * @since 1.0.0
     */
    public function section_background($element, $args)
    {
        // return if this is not post type of elemailer
        $post_type = get_post_type();

        if (
            ! in_array( $post_type, ['em-form-template', 'em-emails-template'] ) &&
            \Elementor\Plugin::$instance->editor->is_edit_mode()
        ) {
            return;
        }

        $element->add_control(
            'section_background_type',
            [
                'label' => __('Background Type', 'elemailer-lite'),
                'type' => Controls_Manager::SELECT,
                'separator' => 'before',
                'default' => 'color',
                'classes' => 'elemailer-section-control',
                'options' => [
                    'color'  => __('Color', 'elemailer-lite'),
                    'image' => __('Image', 'elemailer-lite'),
                ],
            ]
        );

        $element->add_control(
            'section_background_color',
            [
                'label' => __('Background Color', 'elemailer-lite'),
                'type' => Controls_Manager::COLOR,
                'classes' => 'elemailer-section-control',
                'condition' => [
                    'section_background_type' => 'color',
                ],
                'selectors' => [
                    '{{WRAPPER}} > .elementor-container' => 'background: {{VALUE}};',
                ],
                'dynamic' => [
                    'active' => false,
                ],
                'global' => [
                    'active' => false,
                ],
            ]
        );

        $element->add_control(
            'section_background_image',
            [
                'label' => __('Choose Image', 'elemailer-lite'),
                'type' => Controls_Manager::MEDIA,
                'classes' => 'elemailer-section-control',
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
                'condition' => [
                    'section_background_type' => 'image',
                ],
                'selectors' => [
                    '{{WRAPPER}} > .elementor-container' => 'background: url(\'{{URL}}\') no-repeat center;',
                ],
            ]
        );
    }
}
