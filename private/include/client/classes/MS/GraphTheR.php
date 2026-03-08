<?php
namespace TheR\MS;
use TheR\DB\KitchensDatabase;
require_once __DIR__.'/../../../config.local.inc';
require_once __DIR__.'/../../../3rd_party_libs/microsoft-graph/vendor/autoload.php';

use Microsoft\Graph\Graph;
use Microsoft\Graph\Model;
use GuzzleHttp\Exception\RequestException;
class GraphTheR {
	private static $instance;
	private static $graphAccessToken;

    private static function getaccessToken() {
        if (!isset(self::$graphAccessToken)) {
            $url = 'https://login.microsoftonline.com/' . MS_GRAPH_TENANTID . '/oauth2/v2.0/token';
            $token = json_decode((new \GuzzleHttp\Client())->post($url, [
                'form_params' => [
                    'client_id' => MS_GRAPH_CLIENTID,
                    'client_secret' => MS_GRAPH_CLIENTSECRET,
                    'scope' => 'https://graph.microsoft.com/.default',
                    'grant_type' => 'client_credentials',
                ],
            ])->getBody()->getContents());
            self::$graphAccessToken = $token->access_token;
        }
        return self::$graphAccessToken;
    }

    public static function getUserCalendarEvents($user_email, $start_from=0, $start_datetime=null, $end_period='+6 months +5 days') : array {
        if (!$start_datetime) {
            $start_datetime=date('Y-m-d 00:00');
        }
        $start_datetime_obj = \DateTimeImmutable::createFromFormat('Y-m-d H:i', $start_datetime);
        if (($errors = \DateTimeImmutable::getLastErrors()) && ($errors['warning_count'] || $errors['error_count'])) {
            return ['is_error'=>1, 'msg'=>'Invalid $start_datetime: '.implode(', ',array_merge($errors['warnings'], $errors['errors'])), 'data'=>[], 'data_count'=>0];
        }
        //the $start_datetime is in Europe/London timezone however the MS Graph API compares the events in UTC timezone i.e. if we compare between 13:00 and 15:00 it must pickup the events between 12:00 and 14:00 in UTC timezone
        $start_datetime_obj = $start_datetime_obj->setTimezone(new \DateTimeZone('UTC'));
        try {
            $graph = new Graph();
            $graph->setAccessToken(self::getaccessToken());
            $resp = $graph->createRequest("GET", "/users/{$user_email}/calendarView?startDateTime=".$start_datetime_obj->format("Y-m-d\TH:i:s.000")."&endDateTime=".$start_datetime_obj->modify($end_period)->format("Y-m-d\TH:i:s.000")."&select=subject,start,end,location&skip=$start_from&top=20")->addHeaders(['Prefer'=>'outlook.timezone="Europe/London"'])->setReturnType(Model\Event::class)->execute();
        } catch (RequestException $ex) {
            // var_dump(get_class_methods($ex->getMessage()));exit;
            $msg = $ex->getMessage();
            if (strpos($msg, 'response:') !== false) {
                $msg = explode('response:', $msg);
                $msg = json_decode(trim($msg[1]), true);
                return ['is_error'=>1, 'msg'=>$msg['error']['message'] ?? '', 'data'=>[], 'data_count'=>0];
            }
            return ['is_error'=>1, 'msg'=>$msg, 'data'=>[], 'data_count'=>0];
        }
        return ['is_error'=>0, 'msg'=>'success', 'data'=>$resp, 'data_count'=>count($resp)];
    }

    /**
     * @param string $user_email - the email of the user in whose outlook account the event will be created
     * @param array $event_params=[
        'subject'=>'The event subject', //required
        'body'=>['contentType'=>'text', 'content'=>'The event content'],
        'start'=>['dateTime'=>'2017-04-15 12:00'], //required
        'end'=>['dateTime'=>'2017-04-15 13:00'], //required
        'location'=>['displayName'=>'"Croydon" - the store address', 'address'=>['street'=>$row['addr_street'], 'city'=>$row['addr_town'], 'state'=>$row['addr_county'], 'countryOrRegion'=>$row['addr_country'], 'postalCode'=>$row['addr_postcode']], 'coordinates'=>['latitude'=>'11', 'longitude'=>'22']],
        'attendees'=>[['emailAddress'=>['address'=>'samanthab@contoso.com', 'name'=>'Samantha Booth'], 'type'=>'required'], ['emailAddress'=>['address'=>'samanthab2@contoso.com', 'name'=>'Samantha2 Booth2'], 'type'=>'required']]
     ];
     * @return array - ['is_error'=>0, 'msg'=>'success'] | ['is_error'=>1, 'msg'=>'the failure message']
     */
    public static function createUserCalendarEvent($user_email, array $event_params) : array {
        if (($event_params['subject'] ?? '') == '' || ($event_params['start']['dateTime'] ?? '') == '' || ($event_params['end']['dateTime'] ?? '') == '') {
            return ['is_error'=>1, 'msg'=>'Please provide all required $event_params'];
        }
        $event_params['start']['dateTime'] = \DateTimeImmutable::createFromFormat('Y-m-d H:i', $event_params['start']['dateTime']);
        if (($errors = \DateTimeImmutable::getLastErrors()) && ($errors['warning_count'] || $errors['error_count'])) {
            return ['is_error'=>1, 'msg'=>'Invalid start_datetime passed: '.implode(', ',array_merge($errors['warnings'], $errors['errors']))];
        }
        $event_params['end']['dateTime'] = \DateTimeImmutable::createFromFormat('Y-m-d H:i', $event_params['end']['dateTime']);
        if (($errors = \DateTimeImmutable::getLastErrors()) && ($errors['warning_count'] || $errors['error_count'])) {
            return ['is_error'=>1, 'msg'=>'Invalid end_datetime passed: '.implode(', ',array_merge($errors['warnings'], $errors['errors']))];
        }
        $event_params['start']['dateTime'] = $event_params['start']['dateTime']->format("Y-m-d\TH:i:s.000");
        $event_params['end']['dateTime'] = $event_params['end']['dateTime']->format("Y-m-d\TH:i:s.000");
        $event_params['start']['timeZone'] = $event_params['end']['timeZone'] = 'Europe/London';
        $event_params['location']['locationType']='Default';
        $event_params['allowNewTimeProposals']=false;
        $event_params['isOnlineMeeting']=false;
        try {
            $graph = new Graph();
            $graph->setAccessToken(self::getaccessToken());
            $resp = $graph->createRequest("POST", "/users/{$user_email}/events")->attachBody($event_params)->setReturnType(Model\Event::class)->execute();
        } catch (RequestException $ex) {
            // var_dump(get_class_methods($ex->getMessage()));exit;
            $msg = $ex->getMessage();
            if (strpos($msg, 'response:') !== false) {
                $msg = explode('response:', $msg);
                $msg = json_decode(trim($msg[1]), true);
                return ['is_error'=>1, 'msg'=>$msg['error']['message'] ?? ''];
            }
            return ['is_error'=>1, 'msg'=>$msg];
        }
        return ['is_error'=>0, 'msg'=>'success', 'resp'=>$resp];
    }

    //Singleton instance
    public static function get_instance() {
        if ( ! isset( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
}






/*
//For the latest library version
use Microsoft\Kiota\Authentication\Oauth\ClientCredentialContext;
use Microsoft\Kiota\Abstractions\ApiException;
use Microsoft\Graph\Core\Authentication\GraphPhpLeagueAuthenticationProvider;
use Microsoft\Graph\GraphServiceClient;
// use Microsoft\Graph\Generated\Users\Item\Events\EventsRequestBuilderGetRequestConfiguration;
use Microsoft\Graph\Generated\Users\Item\CalendarView\CalendarViewRequestBuilderGetRequestConfiguration;

//Class to handle microsoft-graph api data exhange
class GraphTheR {
	private static $instance;
	private static $graphServiceClient;

    private static function getGraphServiceClient() : GraphServiceClient {
        if (!isset(self::$graphServiceClient)) {
            self::$graphServiceClient = new GraphServiceClient(new ClientCredentialContext(
                MS_GRAPH_TENANTID,
                MS_GRAPH_CLIENTID,
                MS_GRAPH_CLIENTSECRET
            ));
        }
        return self::$graphServiceClient;
    }

    public static function getUserCalendarEvents($user_email, $start_from=0, $start_datetime=null, $end_period='+6 months +5 days') : array {
        if (!$start_datetime) {
            $start_datetime=date('Y-m-d 00:00');
        }
        $start_datetime_obj = \DateTimeImmutable::createFromFormat('Y-m-d H:i', $start_datetime);
        if (($errors = \DateTimeImmutable::getLastErrors()) && ($errors['warning_count'] || $errors['error_count'])) {
            return ['is_error'=>1, 'msg'=>'Invalid $start_datetime passed: '.implode(', ',array_merge($errors['warnings'], $errors['errors'])), 'data'=>[]];
        }
        //$requestConfiguration = new EventsRequestBuilderGetRequestConfiguration();
        $requestConfiguration = new CalendarViewRequestBuilderGetRequestConfiguration();
        //$queryParameters = EventsRequestBuilderGetRequestConfiguration::createQueryParameters();
        $queryParameters = CalendarViewRequestBuilderGetRequestConfiguration::createQueryParameters();
        $queryParameters->skip = $start_from;
        $queryParameters->top = 20; //the limit
        $queryParameters->select = ["subject","body","bodyPreview","organizer","attendees","start","end","location"];

        $queryParameters->startDateTime = $start_datetime_obj->format("Y-m-d\TH:i:s.000");
        $queryParameters->endDateTime = $start_datetime_obj->modify($end_period)->format("Y-m-d\TH:i:s.000");
        $requestConfiguration->queryParameters = $queryParameters;
        try {
            //$resp = self::getGraphServiceClient()->users()->byUserId($user_email)->events()->get($requestConfiguration)->wait();
            $resp = self::getGraphServiceClient()->users()->byUserId($user_email)->calendarView()->get($requestConfiguration)->wait();
        } catch (ApiException $ex) {
            return ['is_error'=>1, 'msg'=>$ex->getPrimaryErrorMessage(), 'data'=>[]];
        }
        return ['is_error'=>0, 'msg'=>'success', 'data'=>$resp];
    }

    //Singleton instance
    public static function get_instance() {
        if ( ! isset( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
}*/