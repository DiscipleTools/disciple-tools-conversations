<?php
if ( !defined( 'ABSPATH' ) ) { exit; } // Exit if accessed directly.

/**
 * Class Disciple_Tools_Conversations_Base
 * Load the core post type hooks into the Disciple.Tools system
 */
class Disciple_Tools_Conversations_Base extends DT_Module_Base {

    public $post_type = 'conversations';
    public $module = 'conversations_base';
    public $single_name = 'Conversation';
    public $plural_name = 'Conversations';
    public static function post_type(){
        return 'conversations';
    }

    private static $_instance = null;
    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    public function __construct() {
        parent::__construct();
        if ( !self::check_enabled_and_prerequisites() ){
            return;
        }

        //setup post type
        add_action( 'after_setup_theme', [ $this, 'after_setup_theme' ], 100 );
        add_filter( 'dt_set_roles_and_permissions', [ $this, 'dt_set_roles_and_permissions' ], 20, 1 ); //after contacts

        //permissions
        add_filter( 'dt_can_view_permission', [ $this, 'can_view_permission_filter' ], 10, 3 );
        add_filter( 'dt_can_update_permission', [ $this, 'can_update_permission_filter' ], 10, 3 );

        //setup tiles and fields
        add_filter( 'dt_custom_fields_settings', [ $this, 'dt_custom_fields_settings' ], 200, 2 );
        add_filter( 'dt_details_additional_tiles', [ $this, 'dt_details_additional_tiles' ], 10, 2 );
        add_action( 'dt_details_additional_section', [ $this, 'dt_details_additional_section' ], 20, 2 );
        add_action( 'wp_enqueue_scripts', [ $this, 'scripts' ], 99 );
        add_filter( 'dt_get_post_type_settings', [ $this, 'dt_get_post_type_settings' ], 20, 2 );
        add_filter( 'dt_comments_additional_sections', [ $this, 'add_comment_section' ], 10, 2 );


        // hooks
        add_action( 'post_connection_removed', [ $this, 'post_connection_removed' ], 10, 4 );
        add_action( 'post_connection_added', [ $this, 'post_connection_added' ], 10, 4 );
        add_filter( 'dt_create_post_args', [ $this, 'dt_create_post_args' ], 10, 3 );
        add_filter( 'dt_create_post_check_proceed', [ $this, 'dt_create_post_check_proceed' ], 10, 3 );
        add_filter( 'dt_update_post_check_proceed', [ $this, 'dt_update_post_check_proceed' ], 10, 3 );
        add_filter( 'dt_post_update_fields', [ $this, 'dt_post_update_fields' ], 10, 3 );
        add_filter( 'dt_post_create_fields', [ $this, 'dt_post_create_fields' ], 10, 2 );
        add_action( 'dt_post_created', [ $this, 'dt_post_created' ], 10, 3 );
//        add_action( 'dt_post_updated', [ $this, 'dt_post_updated' ], 10, 5 );

        add_action( 'dt_comment_created', [ $this, 'dt_comment_created' ], 10, 4 );
        add_filter( 'dt_filter_post_comments', [ $this, 'dt_filter_post_comments' ], 10, 3 );

//        add_action( 'dt_record_after_details_section', [ $this, 'dt_record_after_details_section' ], 10, 2 );

        //comments
//        add_filter( 'dt_filter_post_comments', [ $this, 'dt_filter_post_comments' ], 10, 3 );
    }

    public function after_setup_theme(){
        $this->single_name = __( 'Conversation', 'disciple-tools-conversations' );
        $this->plural_name = __( 'Conversations', 'disciple-tools-conversations' );

        if ( class_exists( 'Disciple_Tools_Post_Type_Template' ) ) {
            new Disciple_Tools_Post_Type_Template( $this->post_type, $this->single_name, $this->plural_name );
        }
    }

      /**
     * Set the singular and plural translations for this post types settings
     * The add_filter is set onto a higher priority than the one in Disciple_tools_Post_Type_Template
     * so as to enable localisation changes. Otherwise the system translation passed in to the custom post type
     * will prevail.
     */
    public function dt_get_post_type_settings( $settings, $post_type ){
        if ( $post_type === $this->post_type ){
            $settings['label_singular'] = __( 'Conversation', 'disciple-tools-conversations' );
            $settings['label_plural'] = __( 'Conversations', 'disciple-tools-conversations' );
        }
        return $settings;
    }

    // @todo
    public function dt_set_roles_and_permissions( $expected_roles ){

        // if the user can access contacts they also can access conversations
        foreach ( $expected_roles as $role => $role_value ){
            if ( isset( $expected_roles[$role]['permissions']['access_contacts'] ) && $expected_roles[$role]['permissions']['access_contacts'] ){
                $expected_roles[$role]['permissions']['access_' . $this->post_type ] = true;
                $expected_roles[$role]['permissions']['create_' . $this->post_type] = true;
                $expected_roles[$role]['permissions']['update_' . $this->post_type] = true;
            }
        }
        // if the user can access all contacts they also can access all conversations
        foreach ( $expected_roles as $role => $role_value ){
            if ( isset( $expected_roles[$role]['permissions']['view_any_contacts'] ) && $expected_roles[$role]['permissions']['view_any_contacts'] ){
                $expected_roles[$role]['permissions']['view_any_' . $this->post_type ] = true;
                $expected_roles[$role]['permissions']['update_any_' . $this->post_type] = true;
            }
        }

        if ( isset( $expected_roles['dt_admin'] ) ){
            $expected_roles['dt_admin']['permissions']['view_any_'.$this->post_type ] = true;
            $expected_roles['dt_admin']['permissions']['update_any_'.$this->post_type ] = true;
        }
        if ( isset( $expected_roles['administrator'] ) ){
            $expected_roles['administrator']['permissions']['view_any_'.$this->post_type ] = true;
            $expected_roles['administrator']['permissions']['update_any_'.$this->post_type ] = true;
            $expected_roles['administrator']['permissions']['delete_any_'.$this->post_type ] = true;
        }

        return $expected_roles;
    }

    public function dt_custom_fields_settings( $fields, $post_type ){
        if ( $post_type === $this->post_type ){

            $fields['name']['tile'] = 'status';
            $fields['name']['name'] = 'Unique Identifier';

            $fields['type'] = [
                'name'        => __( 'Type', 'disciple-tools-conversations' ),
                'description' => __( 'Select the type of conversation.', 'disciple-tools-conversations' ),
                'type'        => 'key_select',
                'default'     => [
                    'email'   => [
                        'label' => __( 'Email', 'disciple-tools-conversations' ),
                        'description' => __( 'Email conversation', 'disciple-tools-conversations' ),
                    ],
                    'phone'   => [
                        'label' => __( 'Phone', 'disciple-tools-conversations' ),
                        'description' => __( 'SMS, Whatsapp, etc', 'disciple-tools-conversations' ),
                    ],
                    'facebook' => [
                        'label' => __( 'Facebook', 'disciple-tools-conversations' ),
                        'description' => __( 'Facebook conversation', 'disciple-tools-conversations' ),
                    ],
                ],
                'tile'     => 'status',
                'font-icon' => 'mdi mdi-arrow-decision',
                'show_in_table' => 5,
                'select_cannot_be_empty' => true,
            ];


            $fields['status'] = [
                'name'        => __( 'Status', 'crm-emails' ),
                'description' => __( 'Set the current status.', 'crm-emails' ),
                'type'        => 'key_select',
                'default'     => [
                    'unverified' => [
                        'label' => __( 'Not Verified', 'crm-emails' ),
                        'color' => '#FF9800'
                    ],
                    'verified' => [
                        'label' => __( 'Verified', 'crm-emails' ),
                        'color' => '#4CAF50'
                    ],
                    'unsubscribed'   => [
                        'label' => __( 'Unsubscribed', 'crm-emails' ),
                        'color' => '#F43636'
                    ],
                    'blocked'   => [
                        'label' => __( 'Do not Email', 'crm-emails' ),
                        'color' => '#F43636'
                    ],
                ],
                'tile'     => 'status',
                'font-icon' => 'mdi mdi-list-status',
                'default_color' => '#FFFFFF',
                'show_in_table' => 10,
            ];

//            $fields['assigned_to'] = [
//                'name'        => __( 'Assigned To', 'disciple-tools-conversations' ),
//                'description' => __( 'Select the main person who is responsible for reporting on this record.', 'disciple-tools-conversations' ),
//                'type'        => 'user_select',
//                'default'     => '',
//                'tile' => 'status',
//                'icon' => get_template_directory_uri() . '/dt-assets/images/assigned-to.svg',
//                'show_in_table' => 16,
//            ];

            $fields['contacts'] = [
                'name' => __( 'Contacts', 'disciple-tools-conversations' ),
                'description' => '',
                'type' => 'connection',
                'post_type' => 'contacts',
                'p2p_direction' => 'to',
                'p2p_key' => $this->post_type.'_to_contacts',
                'tile' => 'status',
                'icon' => get_template_directory_uri() . '/dt-assets/images/group-type.svg',
                'create-icon' => get_template_directory_uri() . '/dt-assets/images/add-contact.svg',
                'show_in_table' => 35
            ];

            //first name
            $fields['first_name'] = [
                'name'        => __( 'First Name', 'disciple-tools-conversations' ),
                'description' => __( 'First Name', 'disciple-tools-conversations' ),
                'type'        => 'text',
                'tile'        => 'details',
                'show_in_table' => 20,
            ];
            //last name
            $fields['last_name'] = [
                'name'        => __( 'Last Name', 'disciple-tools-conversations' ),
                'description' => __( 'Last Name', 'disciple-tools-conversations' ),
                'type'        => 'text',
                'tile'        => 'details',
                'show_in_table' => 25,
            ];
            //sources
            $fields['sources'] = [
                'name'        => __( 'Source', 'disciple-tools-conversations' ),
                'description' => __( 'Source of the conversation', 'disciple-tools-conversations' ),
                'type'        => 'tags',
                'tile'        => 'details',
                'show_in_table' => 30,
            ];
        }

        return $fields;
    }

    public function dt_details_additional_tiles( $tiles, $post_type = '' ){
        return $tiles;
    }
    public function add_comment_section( $sections, $post_type ){
        if ( $post_type === 'conversations' || $post_type === 'contacts' ){
            $sections[] = [
                'key' => 'facebook',
                'label' => __( 'Facebook Conversation', 'disciple-tools-facebook' )
            ];
            $sections[] = [
                'key' => 'email',
                'label' => __( 'Email Conversation', 'disciple-tools-facebook' )
            ];
            $sections[] = [
                'key' => 'whatsapp',
                'label' => __( 'WhatsApp Conversation', 'disciple-tools-facebook' )
            ];
            $sections[] = [
                'key' => 'sms',
                'label' => __( 'SMS Conversation', 'disciple-tools-facebook' )
            ];
            $sections[] = [
                'key' => 'web_chat',
                'label' => __( 'Web Chat Conversation', 'disciple-tools-facebook' )
            ];
            $sections[] = [
                'key' => 'instagram',
                'label' => __( 'Instagram Conversation', 'disciple-tools-facebook' )
            ];
        }
        return $sections;
    }

    public function dt_filter_post_comments( $comments, $post_type, $post_id ){
        if ( $post_type === 'conversations' ){
            foreach ( $comments as &$comment ){
                if ( !empty( $comment['gravatar'] ) ){
                    continue;
                }
                if ( $comment['comment_type'] === 'whatsapp' ){
                    $comment['gravatar'] = get_template_directory_uri() . '/dt-assets/images/whatsapp.svg';
                }
                if ( $comment['comment_type'] === 'email' ){
                    $comment['gravatar'] = get_template_directory_uri() . '/dt-assets/images/email.svg';
                }
                if ( $comment['comment_type'] === 'sms' ){
                    $comment['gravatar'] = get_template_directory_uri() . '/dt-assets/images/social-media.svg';
                }
            }
        }
        return $comments;
    }

    public function dt_details_additional_section( $section, $post_type ){

        if ( $post_type === $this->post_type && $section === 'other' ) {
            $fields = DT_Posts::get_post_field_settings( $post_type );
            $post = DT_Posts::get_post( $this->post_type, get_the_ID() );
            ?>
            <div class="section-subheader">
                <?php esc_html_e( 'Custom Section Contact', 'disciple-tools-conversations' ) ?>
            </div>
            <div>
                <p>Add information or custom fields here</p>
            </div>

        <?php }
    }


    /**
     * HOOKS
     */

    /**
     * Make sure only one post can be created with the same phone, email, tec
     * @param array $args
     * @param string $post_type
     * @return array
     */
    public function dt_create_post_args( array $args, string $post_type ){
        if ( $post_type === $this->post_type ){
            $args['check_for_duplicates'] = [ 'name', 'title' ];
        }
        return $args;
    }

    /**
     * Make sure conversation post has a type
     * @param boolean $proceed
     * @param array $fields
     * @param string $post_type
     * @return bool|WP_Error
     */
    public function dt_create_post_check_proceed( bool $proceed, array $fields, string $post_type ){
        if ( $post_type === $this->post_type ){
            if ( !isset( $fields['type'] ) ){
                return new WP_Error( 400, 'Handle Type is required', [ 'function' => __METHOD__ ] );
            }
            if ( is_user_logged_in() ){
                foreach ( [ $fields['title'] ?? '', $fields['name'] ?? '' ] as $requested_name ){
                    if ( is_string( $requested_name ) && $this->is_chatwoot_handle( $requested_name ) ){
                        return new WP_Error( __METHOD__, 'Conversation names starting with "chatwoot" are reserved for the Chatwoot integration', [ 'status' => 403 ] );
                    }
                }
            }
            // Creating over an existing handle merges into that conversation, so the user must be able to update it.
            if ( is_user_logged_in() ){
                $handle_types = DT_Conversations_API::get_handles();
                $handle_type = $handle_types[$fields['type']] ?? null;
                foreach ( [ $fields['title'] ?? '', $fields['name'] ?? '' ] as $name ){
                    if ( !is_string( $name ) || $name === '' ){
                        continue;
                    }
                    $normalized = $name;
                    if ( $handle_type && isset( $handle_type['convert_to_lowercase'] ) && $handle_type['convert_to_lowercase'] ){
                        $normalized = strtolower( $normalized );
                    }
                    $normalized = preg_replace( '/\s+/', '', $normalized );
                    foreach ( array_unique( [ $name, $normalized ] ) as $handle ){
                        $existing_id = DT_Conversations_API::find_record_by_handle( $handle );
                        if ( !empty( $existing_id ) && !DT_Posts::can_update( $this->post_type, (int) $existing_id ) ){
                            return new WP_Error( __METHOD__, 'A conversation with this handle already exists', [ 'status' => 409 ] );
                        }
                    }
                }
            }
        }
        return $proceed;
    }

    /**
     * The Chatwoot integration finds its conversations by exact title, and MySQL compares titles ignoring case, accents,
     * character width and zero-width characters. A name is reserved when, as WordPress will store it, it collates as
     * starting with "chatwoot".
     */
    private function is_chatwoot_handle( string $name ): bool {
        global $wpdb;
        foreach ( array_unique( [ $name, preg_replace( '/\s+/', '', $name ) ] ) as $candidate ){
            $stored_title = sanitize_post_field( 'post_title', $candidate, 0, 'db' );
            $reserved = $wpdb->get_var( $wpdb->prepare(
                'SELECT LEFT( WEIGHT_STRING( %s ), LENGTH( WEIGHT_STRING( %s ) ) ) = WEIGHT_STRING( %s )',
                $stored_title,
                'chatwoot',
                'chatwoot'
            ) );
            if ( !empty( $reserved ) ){
                return true;
            }
        }
        return false;
    }

    /**
     * Make sure communication handles can not be changed.
     * Instead a new conversation should be created.
     * @param boolean $proceed
     * @param array $fields
     * @param string $post_type
     * @return bool|WP_Error
     */
    public function dt_update_post_check_proceed( bool $proceed, array $fields, string $post_type ){
        if ( $post_type === $this->post_type ){
            $name = $fields['title'] ?? $fields['name'] ?? '';
            if ( !empty( $name ) ){
                return new WP_Error( 400, 'Cannot update communication handles', [ 'function' => __METHOD__ ] );
            }
        }
        return $proceed;
    }

    public function post_connection_added( $post_type, $post_id, $field_key, $value ){
    }

    //action when a post connection is removed during create or update
    public function post_connection_removed( $post_type, $post_id, $field_key, $value ){
//        if ( $post_type === $this->post_type ){
//            // execute your code here, if connection removed
//        }
    }

    //filter at the start of post update
    public function dt_post_update_fields( $fields, $post_type, $post_id ){
//        if ( $post_type === $this->post_type ){
//            // execute your code here
//        }
        return $fields;
    }


    //filter when a comment is created
    public function dt_comment_created( $post_type, $post_id, $comment_id, $type ){
    }

    // filter at the start of post creation
    public function dt_post_create_fields( $fields, $post_type ){
        if ( $post_type === $this->post_type ){
            $handle_types = DT_Conversations_API::get_handles();
            $handle_type = $handle_types[$fields['type']] ?? null;
            $name = $fields['title'] ?? $fields['name'] ?? '';
            if ( $handle_type && isset( $handle_type['convert_to_lowercase'] ) && $handle_type['convert_to_lowercase'] ){
                $fields['name'] = strtolower( $name );
            }
            //remove name whitespace
            $fields['name'] = preg_replace( '/\s+/', '', $fields['name'] ?? '' );
        }
        return $fields;
    }

    //action when a post has been created
    public function dt_post_created( $post_type, $post_id, $initial_fields ){
        if ( $post_type === $this->post_type ){
            $test  = '';
        }
    }

    // scripts
    public function scripts(){
        if ( is_singular( $this->post_type ) && get_the_ID() && DT_Posts::can_view( $this->post_type, get_the_ID() ) ){
            $test = '';
            // @todo add enqueue scripts
        }
    }

    public function dt_add_section( $post_type, $post ) {
        if ( $post_type === 'conversations' ){
            ?>
            <div class="cell small-12">
                <div class="bordered-box" id="conversations-tile">
                    <h3 class="section-header">
                        Conversations
                    </h3>
                    <div class="section-body">
                        <button class="button">Send Email</button>
                        <button class="button">Send SMS</button>
                        <button class="button">Send WhatsApp</button>
                    </div>

                </div>
            </div>

        <?php }
    }

    /**
     * Filter to check if user can view a conversation based on their access to linked contacts
     *
     * @param bool $has_permission
     * @param int $post_id
     * @param string $post_type
     * @return bool
     */
    public function can_view_permission_filter( $has_permission, $post_id, $post_type ){
        if ( $post_type === $this->post_type ){
            // If user already has permission, return it
            if ( $has_permission ){
                return $has_permission;
            }

            // Get linked contacts for this conversation
            $linked_contacts = $this->get_linked_contacts( $post_id );

            // Check if user has access to any of the linked contacts
            foreach ( $linked_contacts as $contact_id ){
                if ( DT_Posts::can_view( 'contacts', $contact_id ) ){
                    return true;
                }
            }
        }
        return $has_permission;
    }

    /**
     * Filter to check if user can update a conversation based on their access to linked contacts
     *
     * @param bool $has_permission
     * @param int $post_id
     * @param string $post_type
     * @return bool
     */
    public function can_update_permission_filter( $has_permission, $post_id, $post_type ){
        if ( $post_type === $this->post_type ){
            // If user already has permission, return it
            if ( $has_permission ){
                return $has_permission;
            }

            // Get linked contacts for this conversation
            $linked_contacts = $this->get_linked_contacts( $post_id );

            // Check if user has update access to any of the linked contacts
            foreach ( $linked_contacts as $contact_id ){
                if ( DT_Posts::can_update( 'contacts', $contact_id ) ){
                    return true;
                }
            }
        }
        return $has_permission;
    }

    /**
     * Get all contacts linked to this conversation
     *
     * @param int $conversation_id
     * @return array Array of contact post IDs
     */
    public function get_linked_contacts( $conversation_id ){
        global $wpdb;
        $p2p_key = $this->post_type . '_to_contacts';

        $linked_contacts = $wpdb->get_col( $wpdb->prepare( "
            SELECT p2p_from as contact_id
            FROM $wpdb->p2p
            WHERE p2p_type = %s
            AND p2p_to = %s
        ", $p2p_key, $conversation_id ) );

        return $linked_contacts ?: [];
    }
}


