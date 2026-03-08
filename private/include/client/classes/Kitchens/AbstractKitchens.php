<?php
namespace TheR\Kitchens;

abstract class AbstractKitchens implements AbstractKitchensInterface {

    protected static $instance;

    
    /** Singleton instance */
    public static function get_instance() {
        if ( ! isset( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

}