<?php
namespace TheR\Kitchens;

interface BookingsInterface {
    
    const HOW_MANY_M_IS_1_MI = 1609.344;
    const RECORDS_PER_PAGE_STEP2 = 3;
    const ALL_FIELDS_STEP4=['full_name', 'email', 'contact_number', 'is_address_lookup', 'address_lookup_selected', 'address_manual_house_number_or_name', 'address_manual_line1', 'address_manual_line2', 'address_manual_town', 'address_manual_postcode', 'when_are_you_looking_to_change_your_kitchen', 'how_much_are_you_looking_to_invest', 'additional_information_about_your_project', 'i_want_to_receive_kitchen_updates_offers'];

    const COMPLETE_NAV_ICON_SVG = '<svg width="25" height="24" viewBox="0 0 25 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12.8335" cy="12" r="12" fill="#089C49"/><path d="M10.218 14.96L7.56694 12.309C7.42409 12.1661 7.23034 12.0859 7.02832 12.0859C6.8263 12.0859 6.63255 12.1661 6.4897 12.309C6.34685 12.4518 6.2666 12.6456 6.2666 12.8476C6.2666 12.9476 6.2863 13.0467 6.32458 13.1391C6.36286 13.2315 6.41897 13.3155 6.4897 13.3862L9.6832 16.5797C9.98116 16.8776 10.4625 16.8776 10.7604 16.5797L18.8435 8.49663C18.9864 8.35378 19.0666 8.16003 19.0666 7.95801C19.0666 7.75599 18.9864 7.56224 18.8435 7.41939C18.7007 7.27654 18.5069 7.19629 18.3049 7.19629C18.1029 7.19629 17.9091 7.27654 17.7663 7.41939L10.218 14.96Z" fill="white"/></svg>';

    const CAL_EVENT_TIME_SLOTS = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00'];
}