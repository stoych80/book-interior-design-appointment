<?php
namespace TheR\Aws;

use Aws\S3\S3Client;
use Aws\Exception\AwsException;
use Aws\Credentials\Credentials;

require_once __DIR__.'/../../../config.local.inc';
require_once __DIR__.'/../../../3rd_party_libs/aws-sdk-php/vendor/autoload.php';
/**
 * Class to Read/Write files with an Amazon S3 client
 */
class S3Clientt {

	private static $instance;
    private static $s3_client;
    private static $s3_bucket;
    /**
     * Initialize AWS S3 Client using environment variables
     *
     * Creates an S3 client instance using AWS credentials from environment constants.
     * Requires AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, and AWS_REGION to be defined.
     * Optionally uses AWS_SESSION_TOKEN if available.
     * 
     * @param string|null $bucket - optional S3 bucket name, if it must be different than the default config one - AWS_S3_BUCKET
     *
     */
    public static function initializeS3Client($bucket=null) {
        if (!self::$s3_client) {
            try {
                // Check if AWS SDK is available
                if (!class_exists('Aws\S3\S3Client')) {
                    throw new Exception("AWS SDK not available");
                }

                // Check required environment variables
                foreach (['AWS_ACCESS_KEY_ID', 'AWS_SECRET_ACCESS_KEY', 'AWS_REGION'] as $const) {
                    if (!defined($const)) {
                        throw new Exception("Missing required environment variable: $const");
                    }
                }

                if ($bucket) {
                    self::setS3Bucket($bucket);
                } else {
                    self::getS3Bucket();
                }

                // Build credentials array
                $credentials = [
                    'key'    => AWS_ACCESS_KEY_ID,
                    'secret' => AWS_SECRET_ACCESS_KEY
                ];

                // Add session token if available
                if (defined('AWS_SESSION_TOKEN')) {
                    $credentials['token'] = AWS_SESSION_TOKEN;
                }

                // Create S3 client
                self::$s3_client = new S3Client([
                    'version'     => 'latest',
                    'region'      => AWS_REGION,
                    'credentials' => new Credentials(
                        $credentials['key'],
                        $credentials['secret'],
                        $credentials['token'] ?? null
                    )
                ]);
            } catch (Exception $e) {
                return ['is_error'=>1, 'msg'=>"Failed to initialize S3 client: " . $e->getMessage()];
            }
        }
    }

    public static function getS3Bucket() {
        if (!self::$s3_bucket) {
            if (!defined('AWS_S3_BUCKET')) {
                throw new Exception("Missing required environment variable: AWS_S3_BUCKET");
            }
            self::$s3_bucket = AWS_S3_BUCKET;
        }
        return self::$s3_bucket;
    }

    public static function setS3Bucket($bucket) {
        self::$s3_bucket = $bucket;
    }

    /**
     * Check if file exists in S3 bucket
     *
     * Uses headObject operation to check file existence without downloading content.
     * Returns false for 404 errors, re-throws other AWS exceptions.
     *
     * @param string $key S3 object key
     * @return bool True if file exists, false otherwise
     * @throws AwsException Re-throws non-404 AWS exceptions
     */
    public static function s3FileExists($key) {
        try {
            self::$s3_client->headObject([
                'Bucket' => self::$s3_bucket,
                'Key'    => $key
            ]);
            return true;
        } catch (AwsException $e) {
            if ($e->getStatusCode() === 404) {
                return false;
            }
            // Re-throw other exceptions
            throw $e;
        }
    }

    /**
     * Checks if file exists in given directory - if true regenerates name to insure filename is unique
     * @param  string $upload_dir fully qualified path ended with '/'
     * @param  string $name filename
     */
    public static function checkUniqueNameS3($upload_dir, &$name) {
        $i=0;$pathinfo=null;
        while (self::s3FileExists($upload_dir.$name)) {
            $pathinfo = $pathinfo ?? pathinfo($name);
            $name = $pathinfo['filename'] . '-' . $i . (isset($pathinfo['extension']) ? '.'.$pathinfo['extension'] : '');
            $i++;
        }
    }

    /**
     * Move file between S3 buckets or within same bucket
     *
     * Performs atomic move operation by copying to target location then deleting source.
     * Supports moving between different buckets or renaming within same bucket.
     *
     * @param string $source_bucket Source S3 bucket name
     * @param string $source_key Source S3 object key
     * @param string $target_bucket Target S3 bucket name
     * @param string $target_key Target S3 object key
     * @return bool True on success, false on failure
     */
    public static function s3MoveFile($source_bucket, $source_key, $target_bucket, $target_key) {
        try {
            // First, copy the file to target bucket
            self::$s3_client->copyObject([
                'Bucket'     => $target_bucket,
                'Key'        => $target_key,
                'CopySource' => $source_bucket . '/' . $source_key
            ]);

            // Then delete from source bucket
            self::$s3_client->deleteObject([
                'Bucket' => $source_bucket,
                'Key'    => $source_key
            ]);

            return true;
        } catch (AwsException $e) {
            return ['is_error'=>1, 'msg'=>"S3 move operation failed: " . $e->getMessage()];
        }
    }

    /**
     * Rollback S3 operation in case of failure
     *
     * Attempts to clean up S3 objects created during failed operations.
     * Used for error recovery when database updates succeed but S3 operations fail.
     *
     * @param string $target_key Target S3 object key to remove
     * @param int $media_file_id Media file ID for logging purposes
     * @return bool True on successful rollback, false on failure
     */
    public static function rollbackS3Operation($target_key, $media_file_id) {
        try {
            // Remove file from target bucket if it exists
            if (s3_file_exists(self::$s3_client, self::$s3_bucket, $target_key)) {
                self::$s3_client->deleteObject([
                    'Bucket' => self::$s3_bucket,
                    'Key'    => $target_key
                ]);
            }

            return true;
        } catch (Exception $e) {
            return ['is_error'=>1, 'msg'=>"S3 Rollback failed for media_file_id $media_file_id: " . $e->getMessage()];
        }
    }

    /**
     * Read file content from S3 bucket
     *
     * Generic public static function to read any file from any S3 bucket.
     * Returns file content as string or false on failure.
     *
     * @param string $key S3 object key
     * @return string|false File content as string or false on failure
     */
    public static function s3ReadFile($key) {
        try {
            $result = self::$s3_client->getObject([
                'Bucket' => self::$s3_bucket,
                'Key' => $key
            ]);

            return (string) $result['Body'];
        } catch (AwsException $e) {
            return ['is_error'=>1, 'msg'=>"S3 getObject failed for $key: " . $e->getMessage()];
        }
    }

    /**
     * Write file content to S3 bucket
     *
     * Generic public static function to write any content to any S3 bucket.
     * Creates or overwrites the specified S3 object.
     *
     * @param string $key S3 object key
     * @param string $content Content to write
     * @param string|null $content_type Optional MIME type for the content
     * @return bool True on success, false on failure
     */
    public static function s3WriteFile($key, $content, $content_type = null) {
        try {
            $param_arr = [
                'Bucket' => self::$s3_bucket,
                'Key' => $key,
                'Body' => @is_file( $content ) ? fopen($content, 'r') : $content
            ];

            if ($content_type !== null) {
                $param_arr['ContentType'] = $content_type;
            }

            self::$s3_client->putObject($param_arr);

            return true;
        } catch (AwsException $e) {
            return ['is_error'=>1, 'msg'=>"S3 putObject failed for $key: " . $e->getMessage()];
        }
    }

    /**
     * List objects in S3 bucket with optional prefix and exclusion
     *
     * Lists all objects in the specified bucket with the given prefix.
     * Optionally excludes objects that start with the exclude_prefix.
     * Returns an array of object keys or false on failure.
     *
     * @param string $prefix Prefix to filter objects (e.g., 'rover/')
     * @param string $exclude_prefix Prefix to exclude from results (e.g., 'rover/archive/')
     * @return array|false Array of object keys or false on failure
     */
    public static function s3ListObjects($prefix = '', $exclude_prefix = '') {
        try {
            $file_arr = [];
            $params = [
                'Bucket' => self::$s3_bucket
            ];

            if (!empty($prefix)) {
                $params['Prefix'] = $prefix;
            }

            do {
                $result = self::$s3_client->listObjectsV2($params);

                if (isset($result['Contents'])) {
                    foreach ($result['Contents'] as $object) {
                        $key = $object['Key'];
                        if (!empty($exclude_prefix) && strpos($key, $exclude_prefix) === 0) {
                            continue;
                        }
                        $file_arr[] = $key;
                    }
                }

                $params['ContinuationToken'] = $result['NextContinuationToken'] ?? null;
            } while (isset($result['NextContinuationToken']));

            return $file_arr;
        } catch (AwsException $e) {
            return ['is_error'=>1, 'msg'=>"S3 listObjects failed: " . $e->getMessage()];
        }
    }
    

    /** Singleton instance */
    public static function get_instance() {
        if ( ! isset( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
}