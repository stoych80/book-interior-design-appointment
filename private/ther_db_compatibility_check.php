<?php
if (isset($_SERVER['REMOTE_ADDR']) || php_sapi_name()!='cli')
die('Only can be run from a command line');
require_once 'include/client/vendor/autoload.php';
use TheR\DB\KitchensDatabase;

//class to handle the KitchensDatabase compatibility
class ther_db_compatibility_check {
    private static $instance;
    private static $current_client_version='1.0.6'; //Increase the version here and add the new scripts below to be run accordingly

    public static function check_compatibility_version() {
        $KitchensDatabase = new KitchensDatabase();
        ($stmt = $KitchensDatabase->prepare("SHOW TABLES LIKE 'ther_db_compatibility_version';"))->execute();
        if (!$stmt->fetch()) {
            $db_version = '0.99.99';$row=false;
        } else {
            ($stmt = $KitchensDatabase->prepare("SELECT id,version FROM ther_db_compatibility_version WHERE db_name=?"))->execute([KITCHEN_DBNAME]);
            $db_version = ($row=$stmt->fetch()) && $row['version'] ? $row['version'] : '0.99.99';
        }
        $compatibility_version_has_been_updated = false;
        while (version_compare($db_version, self::$current_client_version) < 0) {
            $compatibility_version_has_been_updated = true;
            $db_version=ther_db_compatibility_check::increment_version($db_version);
            if ($db_version == '1.0.0') {
                $res=$KitchensDatabase->query('CREATE TABLE IF NOT EXISTS ther_db_compatibility_version (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `db_name` VARCHAR(255) NOT NULL,
                    `version` VARCHAR(255) NOT NULL,
                    `date_last_updated` DATETIME NOT NULL,
                    PRIMARY KEY (id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
                CREATE TABLE IF NOT EXISTS ther_kitchen_appointment_requests (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `selected_service` VARCHAR(255) NOT NULL,
                    `full_name` VARCHAR(255) NOT NULL,
                    `contact_number` VARCHAR(255) NOT NULL,
                    `email` VARCHAR(255) NOT NULL,
                    `postcode` VARCHAR(255) NOT NULL,
                    `when_are_you_looking_to_change_your_kitchen` VARCHAR(255) NOT NULL,
                    `investment_level` VARCHAR(255) NOT NULL,
                    `items_required` VARCHAR(255) NOT NULL,
                    `additional_information_about_your_project` MEDIUMTEXT NOT NULL,
                    `selected_store` VARCHAR(255) NOT NULL,
                    `selected_date_time` DATETIME NOT NULL,
                    `date_created` DATETIME NOT NULL,
                    PRIMARY KEY (id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
                CREATE TABLE IF NOT EXISTS ther_addresses_to_lat_lng_cache (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `address_text` VARCHAR(255) NOT NULL,
                    `lat` VARCHAR(255) NOT NULL,
                    `lng` VARCHAR(255) NOT NULL,
                    `date_expires` DATETIME NOT NULL,
                    `date_created` DATETIME NOT NULL,
                    PRIMARY KEY (id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
                CREATE TABLE IF NOT EXISTS ther_emails_log (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `to_email` VARCHAR(255) NOT NULL,
                    `evidence_file_path` VARCHAR(255) NOT NULL,
                    `date_created` DATETIME NOT NULL,
                    PRIMARY KEY (id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8;');
                if (!$res) {
                    echo 'DB Error: 1.0.0 - 1: ';
                    var_dump($res);exit;
                }
                if (!$row) {
                    $stmt = $KitchensDatabase->prepare('INSERT INTO ther_db_compatibility_version (db_name,`version`,date_last_updated) VALUES (?, ?, ?)');
                    $stmt->execute([
                        KITCHEN_DBNAME,
                        $db_version,
                        date('Y-m-d H:i:s',strtotime('-10 seconds'))
                    ]);
                    if ($stmt->rowCount() == 0) {
                        echo 'DB Error: 1.0.0 - 2: ';
                        var_dump($stmt->errorInfo());exit;
                    }
                }
            } else if ($db_version == '1.0.1') {
                ($stmt = $KitchensDatabase->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME='ther_emails_log' AND COLUMN_NAME='foreign_table_id';"))->execute([KITCHEN_DBNAME]);
                if (!$stmt->fetch()) {
                    $res=$KitchensDatabase->query('ALTER TABLE ther_emails_log ADD COLUMN `foreign_table_id` INT UNSIGNED DEFAULT NULL AFTER id;ALTER TABLE ther_emails_log ADD COLUMN `email_type` VARCHAR(255) DEFAULT NULL AFTER foreign_table_id;ALTER TABLE ther_emails_log ADD COLUMN `subject` VARCHAR(255) DEFAULT NULL AFTER to_email;ALTER TABLE ther_emails_log ADD COLUMN `additional_information` MEDIUMTEXT DEFAULT NULL AFTER evidence_file_path;');
                    if (!$res) {
                        echo 'DB Error: 1.0.1 - 1: ';
                        var_dump($res);exit;
                    }
                }
            } else if ($db_version == '1.0.2') {
                ($stmt = $KitchensDatabase->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME='ther_kitchen_appointment_requests' AND COLUMN_NAME='items_required';"))->execute([KITCHEN_DBNAME]);
                if ($stmt->fetch()) {
                    $res=$KitchensDatabase->query('ALTER TABLE ther_kitchen_appointment_requests DROP COLUMN items_required;');
                    if (!$res) {
                        echo 'DB Error: 1.0.2 - 1: ';
                        var_dump($res);exit;
                    }
                }
                ($stmt = $KitchensDatabase->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME='ther_kitchen_appointment_requests' AND COLUMN_NAME='i_want_to_receive_kitchen_updates_offers';"))->execute([KITCHEN_DBNAME]);
                if (!$stmt->fetch()) {
                    $res=$KitchensDatabase->query('ALTER TABLE ther_kitchen_appointment_requests MODIFY contact_number VARCHAR(255) NOT NULL AFTER email;
                    ALTER TABLE ther_kitchen_appointment_requests ADD COLUMN `is_address_lookup` TINYINT(1) UNSIGNED DEFAULT NULL AFTER contact_number;
                    ALTER TABLE ther_kitchen_appointment_requests CHANGE postcode `address_lookup_selected` VARCHAR(255) DEFAULT NULL;
                    ALTER TABLE ther_kitchen_appointment_requests ADD COLUMN address_manual_house_number_or_name VARCHAR(255) DEFAULT NULL AFTER `address_lookup_selected`;
                    ALTER TABLE ther_kitchen_appointment_requests ADD COLUMN address_manual_line1 VARCHAR(255) DEFAULT NULL AFTER address_manual_house_number_or_name;
                    ALTER TABLE ther_kitchen_appointment_requests ADD COLUMN address_manual_line2 VARCHAR(255) DEFAULT NULL AFTER address_manual_line1;
                    ALTER TABLE ther_kitchen_appointment_requests ADD COLUMN address_manual_town VARCHAR(255) DEFAULT NULL AFTER address_manual_line2;
                    ALTER TABLE ther_kitchen_appointment_requests ADD COLUMN address_manual_postcode VARCHAR(255) DEFAULT NULL AFTER address_manual_town;
                    ALTER TABLE ther_kitchen_appointment_requests CHANGE when_are_you_looking_to_change_your_kitchen when_are_you_looking_to_change_your_kitchen VARCHAR(255) DEFAULT NULL;
                    ALTER TABLE ther_kitchen_appointment_requests CHANGE investment_level how_much_are_you_looking_to_invest VARCHAR(255) DEFAULT NULL;
                    ALTER TABLE ther_kitchen_appointment_requests CHANGE additional_information_about_your_project additional_information_about_your_project MEDIUMTEXT DEFAULT NULL;
                    ALTER TABLE ther_kitchen_appointment_requests ADD COLUMN `i_want_to_receive_kitchen_updates_offers` TINYINT(1) UNSIGNED DEFAULT NULL AFTER additional_information_about_your_project;
                    ALTER TABLE ther_kitchen_appointment_requests CHANGE selected_store `selected_store` VARCHAR(255) DEFAULT NULL;
                    ');
                    if (!$res) {
                        echo 'DB Error: 1.0.2 - 2: ';
                        var_dump($res);exit;
                    }
                }
            } else if ($db_version == '1.0.3') {
                ($stmt = $KitchensDatabase->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME='customer_plan' AND COLUMN_NAME='i_want_to_receive_kitchen_updates_offers';"))->execute([KITCHEN_DBNAME]);
                if (!$stmt->fetch()) {
                    $res=$KitchensDatabase->query('ALTER TABLE customer_plan CHANGE `contact_number` phone_number VARCHAR(255) DEFAULT NULL;
                    ALTER TABLE customer_plan CHANGE `message` share_details_about_your_project MEDIUMTEXT DEFAULT NULL;
                    ALTER TABLE customer_plan ADD COLUMN `i_want_to_receive_kitchen_updates_offers` TINYINT(1) UNSIGNED DEFAULT NULL AFTER share_details_about_your_project;
                    ALTER TABLE customer_plan CHANGE planfile files VARCHAR(255) DEFAULT NULL;
                    ALTER TABLE customer_plan ADD COLUMN `urls` MEDIUMTEXT DEFAULT NULL AFTER files;
                    ');
                    if (!$res) {
                        echo 'DB Error: 1.0.3 - 1: ';
                        var_dump($res);exit;
                    }
                }
            } else if ($db_version == '1.0.4') {
                ($stmt = $KitchensDatabase->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME='ther_kitchen_appointment_requests' AND COLUMN_NAME='id_hashed';"))->execute([KITCHEN_DBNAME]);
                if (!$stmt->fetch()) {
                    $res=$KitchensDatabase->query('ALTER TABLE ther_kitchen_appointment_requests ADD COLUMN `id_hashed` VARCHAR(255) DEFAULT NULL AFTER id;');
                    if (!$res) {
                        echo 'DB Error: 1.0.4 - 1: ';
                        var_dump($res);exit;
                    }
                }
                ($stmt = $KitchensDatabase->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME='customer_plan' AND COLUMN_NAME='id_hashed';"))->execute([KITCHEN_DBNAME]);
                if (!$stmt->fetch()) {
                    $res=$KitchensDatabase->query('ALTER TABLE customer_plan ADD COLUMN `id_hashed` VARCHAR(255) DEFAULT NULL AFTER id;');
                    if (!$res) {
                        echo 'DB Error: 1.0.4 - 2: ';
                        var_dump($res);exit;
                    }
                }
            } else if ($db_version == '1.0.5') {
                foreach (['contact_number'=>'phone_number', 'message'=>'share_details_about_your_project', 'planfile'=>'files'] as $old_column_name=>$new_column_name) {
                    ($stmt = $KitchensDatabase->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME='customer_plan' AND COLUMN_NAME='$old_column_name';"))->execute([KITCHEN_DBNAME]);
                    if ($stmt->fetch()) {
                        ($stmt=$KitchensDatabase->prepare("UPDATE customer_plan SET $new_column_name=$old_column_name WHERE ($new_column_name='' OR $new_column_name IS NULL) AND ($old_column_name!='' AND $old_column_name IS NOT NULL);"))->execute();
                        if ($stmt->rowCount() > 0) {
                            echo "1.0.5 - $old_column_name=>$new_column_name: ".$stmt->rowCount()." rows updated.".PHP_EOL;
                        }
                        $res=$KitchensDatabase->query("ALTER TABLE customer_plan DROP COLUMN $old_column_name;");
                        if (!$res) {
                            echo "DB Error: 1.0.5 - 2 - $old_column_name=>$new_column_name: ";
                            var_dump($res);exit;
                        }
                    }
                }
                $res=$KitchensDatabase->query('ALTER TABLE customer_plan CHANGE files files MEDIUMTEXT DEFAULT NULL;');
                if (!$res) {
                    echo 'DB Error: 1.0.5 - 3: ';
                    var_dump($res);exit;
                }
                foreach (['aws_s3upload_bucket', 'aws_s3upload_key_dir'] as $column_name) {
                    $res=$KitchensDatabase->query("ALTER TABLE customer_plan ADD COLUMN `$column_name` VARCHAR(255) DEFAULT NULL;");
                    if (!$res) {
                        echo "DB Error: 1.0.5 - 4 - $column_name: ";
                        var_dump($res);exit;
                    }
                }
            } else if ($db_version == '1.0.6') {
                $res=$KitchensDatabase->query("DROP TABLE IF EXISTS `prize_draw`;"); //'customer_service', 'brochure_request' to be dropped in the future
                if (!$res) {
                    echo "DB Error: 1.0.6 - 1";
                    var_dump($res);exit;
                }
            }
        }
        if ($compatibility_version_has_been_updated) {
            $stmt = $KitchensDatabase->prepare('UPDATE ther_db_compatibility_version SET `version`=?,date_last_updated=? WHERE db_name=?'.($row ? ' AND id='.intval($row['id']) : ''));
            $stmt->execute([
                $db_version,
                date('Y-m-d H:i:s'),
                KITCHEN_DBNAME
            ]);
            if ($stmt->rowCount() == 0) {
                echo 'DB Error: Updating the DB version: ';
                var_dump($stmt->errorInfo());exit;
            }
        }
        return [$compatibility_version_has_been_updated, $db_version];
    }
    /*
    //Leave the function commented in case we ever install composer on our uat/live
    public static function rebuild_composer($composer_command, $composer_file_path='/private/include/client/') {
        if (!in_array($composer_command, ['install', 'update', 'dump-autoload'])) {
            die('Invalid $composer_command provided.');
        }
        //get the full path of the site folder, it must be - /var/www/kitchen_html
        $output=$retval=null;
        exec('pwd', $output, $retval);
        if (!file_exists($output[0].$composer_file_path.'composer.json')) {
            die('composer.json not found in the provided $composer_file_path - '.$output[0].$composer_file_path);
        }
        $output2=$retval2=null;
        exec('composer '.$composer_command.' -d '.$output[0].$composer_file_path, $output2, $retval2);
        $output2=$retval2=null;
        exec('chgrp -R apache '.$output[0].$composer_file_path.'vendor && chown -R apache '.$output[0].$composer_file_path.'vendor && find '.$output[0].$composer_file_path.'vendor -type d -print0 | xargs -0 chmod 0755 && find '.$output[0].$composer_file_path.'vendor -type f -print0 | xargs -0 chmod 0644', $output2, $retval2);
    } */
    private static function increment_version($version) {
        $parts = explode('.', $version);
        if ($parts[2] + 1 < 99) {
            $parts[2]++;
        } else {
            $parts[2] = 0;
            if ($parts[1] + 1 < 99) {
                $parts[1]++;
            } else {
                $parts[1] = 0;
                $parts[0]++;
            }
        }
        return implode('.', $parts);
    }

    /** Singleton instance */
    public static function get_instance() {
        if ( ! isset( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
}
[$compatibility_version_has_been_updated, $db_version] = ther_db_compatibility_check::check_compatibility_version();
die('`'.KITCHEN_DBNAME.'` db compatibility'.($compatibility_version_has_been_updated ? ' successfully updated' : ' is already upto date').' to '.$db_version. PHP_EOL);