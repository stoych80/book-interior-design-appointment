<?php
namespace TheR\Kitchens;

interface AbstractKitchensInterface {
    //these can be seen in the page source code, so they are not secret, they must be rescticted in the google console to only work on the domain of the website
    const GTM_CONTAINER_KEY = '***';
    const GMAP_API_KEY = '***';
}