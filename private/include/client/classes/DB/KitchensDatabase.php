<?php
namespace TheR\DB;
require_once __DIR__.'/../../../config.local.inc';
require_once __DIR__.'/../../../config.site.inc';


class KitchensDatabase extends \PDO {
   private $config;

   public function __construct($db_name=KITCHEN_DBNAME) {
      $this->config = $GLOBALS['db_config']['df'];  // Access the global config array
      $this->config['DB_NAME']=$db_name;
      $dsn = $this->createDSN($this->config['DB_HOST_ARR']);
      parent::__construct($dsn, $this->config['DB_USER'], $this->config['DB_PWD']);
      $this->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
   }

   private function createDSN($hosts) {
      foreach ($hosts as $host) {
         $dsn = "mysql:host=$host;dbname=" . $this->config['DB_NAME'];
         try {
            new \PDO($dsn, $this->config['DB_USER'], $this->config['DB_PWD'], [
               \PDO::ATTR_TIMEOUT => 10, // 10 seconds
            ]);
            return $dsn;
         } catch (\PDOException $e) {
            die("Failed to connect to $host: " . $e->getMessage());
         }
      }
      throw new \Exception("None of the database hosts are reachable.");
   }
}