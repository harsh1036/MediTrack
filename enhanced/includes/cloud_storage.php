<?php
require_once __DIR__ . '/../../includes/config.php';

/**
 * Cloud Storage Service
 * Handles file uploads to cloud storage providers (AWS S3, Azure Blob, etc.)
 */

class CloudStorageService {
    private $provider;
    private $config;
    
    public function __construct($provider = 'local') {
        $this->provider = $provider;
        $this->config = $this->getConfig($provider);
    }
    
    /**
     * Upload file to cloud storage
     */
    public function uploadFile($file_path, $destination_path, $options = []) {
        switch ($this->provider) {
            case 'aws_s3':
                return $this->uploadToS3($file_path, $destination_path, $options);
            case 'azure_blob':
                return $this->uploadToAzure($file_path, $destination_path, $options);
            case 'local':
            default:
                return $this->uploadToLocal($file_path, $destination_path, $options);
        }
    }
    
    /**
     * Download file from cloud storage
     */
    public function downloadFile($file_path, $destination_path) {
        switch ($this->provider) {
            case 'aws_s3':
                return $this->downloadFromS3($file_path, $destination_path);
            case 'azure_blob':
                return $this->downloadFromAzure($file_path, $destination_path);
            case 'local':
            default:
                return $this->downloadFromLocal($file_path, $destination_path);
        }
    }
    
    /**
     * Delete file from cloud storage
     */
    public function deleteFile($file_path) {
        switch ($this->provider) {
            case 'aws_s3':
                return $this->deleteFromS3($file_path);
            case 'azure_blob':
                return $this->deleteFromAzure($file_path);
            case 'local':
            default:
                return $this->deleteFromLocal($file_path);
        }
    }
    
    /**
     * Get file URL
     */
    public function getFileUrl($file_path) {
        switch ($this->provider) {
            case 'aws_s3':
                return $this->getS3Url($file_path);
            case 'azure_blob':
                return $this->getAzureUrl($file_path);
            case 'local':
            default:
                return $this->getLocalUrl($file_path);
        }
    }
    
    /**
     * Upload to AWS S3
     */
    private function uploadToS3($file_path, $destination_path, $options) {
        if (!class_exists('Aws\S3\S3Client')) {
            throw new Exception('AWS SDK not installed');
        }
        
        $s3 = new Aws\S3\S3Client([
            'version' => 'latest',
            'region' => $this->config['region'],
            'credentials' => [
                'key' => $this->config['access_key'],
                'secret' => $this->config['secret_key']
            ]
        ]);
        
        $result = $s3->putObject([
            'Bucket' => $this->config['bucket'],
            'Key' => $destination_path,
            'SourceFile' => $file_path,
            'ACL' => 'private',
            'ContentType' => $this->getMimeType($file_path)
        ]);
        
        return [
            'success' => true,
            'url' => $result['ObjectURL'],
            'key' => $destination_path
        ];
    }
    
    /**
     * Upload to Azure Blob Storage
     */
    private function uploadToAzure($file_path, $destination_path, $options) {
        if (!class_exists('MicrosoftAzure\Storage\Blob\BlobRestProxy')) {
            throw new Exception('Azure SDK not installed');
        }
        
        $connectionString = "DefaultEndpointsProtocol=https;AccountName={$this->config['account_name']};AccountKey={$this->config['account_key']}";
        $blobClient = BlobRestProxy::createBlobService($connectionString);
        
        $content = fopen($file_path, 'r');
        $result = $blobClient->createBlockBlob(
            $this->config['container'],
            $destination_path,
            $content
        );
        
        fclose($content);
        
        return [
            'success' => true,
            'url' => "https://{$this->config['account_name']}.blob.core.windows.net/{$this->config['container']}/{$destination_path}",
            'key' => $destination_path
        ];
    }
    
    /**
     * Upload to local storage
     */
    private function uploadToLocal($file_path, $destination_path, $options) {
        $upload_dir = __DIR__ . '/../uploads/cloud/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $full_destination = $upload_dir . $destination_path;
        $destination_dir = dirname($full_destination);
        
        if (!is_dir($destination_dir)) {
            mkdir($destination_dir, 0755, true);
        }
        
        if (copy($file_path, $full_destination)) {
            return [
                'success' => true,
                'url' => '/MediTrack/uploads/cloud/' . $destination_path,
                'key' => $destination_path
            ];
        }
        
        return [
            'success' => false,
            'error' => 'Failed to copy file'
        ];
    }
    
    /**
     * Download from AWS S3
     */
    private function downloadFromS3($file_path, $destination_path) {
        $s3 = new Aws\S3\S3Client([
            'version' => 'latest',
            'region' => $this->config['region'],
            'credentials' => [
                'key' => $this->config['access_key'],
                'secret' => $this->config['secret_key']
            ]
        ]);
        
        $result = $s3->getObject([
            'Bucket' => $this->config['bucket'],
            'Key' => $file_path,
            'SaveAs' => $destination_path
        ]);
        
        return file_exists($destination_path);
    }
    
    /**
     * Download from Azure Blob Storage
     */
    private function downloadFromAzure($file_path, $destination_path) {
        $connectionString = "DefaultEndpointsProtocol=https;AccountName={$this->config['account_name']};AccountKey={$this->config['account_key']}";
        $blobClient = BlobRestProxy::createBlobService($connectionString);
        
        $blob = $blobClient->getBlob($this->config['container'], $file_path);
        file_put_contents($destination_path, stream_get_contents($blob->getContentStream()));
        
        return file_exists($destination_path);
    }
    
    /**
     * Download from local storage
     */
    private function downloadFromLocal($file_path, $destination_path) {
        $source_path = __DIR__ . '/../uploads/cloud/' . $file_path;
        
        if (file_exists($source_path)) {
            return copy($source_path, $destination_path);
        }
        
        return false;
    }
    
    /**
     * Delete from AWS S3
     */
    private function deleteFromS3($file_path) {
        $s3 = new Aws\S3\S3Client([
            'version' => 'latest',
            'region' => $this->config['region'],
            'credentials' => [
                'key' => $this->config['access_key'],
                'secret' => $this->config['secret_key']
            ]
        ]);
        
        $result = $s3->deleteObject([
            'Bucket' => $this->config['bucket'],
            'Key' => $file_path
        ]);
        
        return true;
    }
    
    /**
     * Delete from Azure Blob Storage
     */
    private function deleteFromAzure($file_path) {
        $connectionString = "DefaultEndpointsProtocol=https;AccountName={$this->config['account_name']};AccountKey={$this->config['account_key']}";
        $blobClient = BlobRestProxy::createBlobService($connectionString);
        
        $blobClient->deleteBlob($this->config['container'], $file_path);
        
        return true;
    }
    
    /**
     * Delete from local storage
     */
    private function deleteFromLocal($file_path) {
        $full_path = __DIR__ . '/../uploads/cloud/' . $file_path;
        
        if (file_exists($full_path)) {
            return unlink($full_path);
        }
        
        return true;
    }
    
    /**
     * Get S3 URL
     */
    private function getS3Url($file_path) {
        return "https://{$this->config['bucket']}.s3.{$this->config['region']}.amazonaws.com/{$file_path}";
    }
    
    /**
     * Get Azure URL
     */
    private function getAzureUrl($file_path) {
        return "https://{$this->config['account_name']}.blob.core.windows.net/{$this->config['container']}/{$file_path}";
    }
    
    /**
     * Get local URL
     */
    private function getLocalUrl($file_path) {
        return '/MediTrack/uploads/cloud/' . $file_path;
    }
    
    /**
     * Get configuration for storage provider
     */
    private function getConfig($provider) {
        switch ($provider) {
            case 'aws_s3':
                return [
                    'access_key' => getenv('AWS_ACCESS_KEY_ID') ?: '',
                    'secret_key' => getenv('AWS_SECRET_ACCESS_KEY') ?: '',
                    'region' => getenv('AWS_REGION') ?: 'us-east-1',
                    'bucket' => getenv('AWS_S3_BUCKET') ?: 'meditrack-files'
                ];
            case 'azure_blob':
                return [
                    'account_name' => getenv('AZURE_STORAGE_ACCOUNT') ?: '',
                    'account_key' => getenv('AZURE_STORAGE_KEY') ?: '',
                    'container' => getenv('AZURE_CONTAINER') ?: 'meditrack-files'
                ];
            case 'local':
            default:
                return [];
        }
    }
    
    /**
     * Get MIME type of file
     */
    private function getMimeType($file_path) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file_path);
        finfo_close($finfo);
        
        return $mime_type;
    }
    
    /**
     * Generate secure file path
     */
    public function generateFilePath($user_id, $file_type, $original_name) {
        $extension = pathinfo($original_name, PATHINFO_EXTENSION);
        $filename = uniqid() . '_' . time() . '.' . $extension;
        
        return "users/{$user_id}/{$file_type}/{$filename}";
    }
    
    /**
     * Upload prescription file
     */
    public function uploadPrescription($user_id, $file_path, $original_name) {
        $destination_path = $this->generateFilePath($user_id, 'prescriptions', $original_name);
        return $this->uploadFile($file_path, $destination_path);
    }
    
    /**
     * Upload profile image
     */
    public function uploadProfileImage($user_id, $file_path, $original_name) {
        $destination_path = $this->generateFilePath($user_id, 'profile', $original_name);
        return $this->uploadFile($file_path, $destination_path);
    }
    
    /**
     * Upload medical document
     */
    public function uploadMedicalDocument($user_id, $file_path, $original_name) {
        $destination_path = $this->generateFilePath($user_id, 'documents', $original_name);
        return $this->uploadFile($file_path, $destination_path);
    }
}

/**
 * File upload handler with cloud storage integration
 */
class FileUploadHandler {
    private $cloudStorage;
    private $allowed_types;
    private $max_file_size;
    
    public function __construct($cloud_storage = null) {
        $this->cloudStorage = $cloud_storage ?: new CloudStorageService();
        $this->allowed_types = [
            'prescription' => ['pdf', 'jpg', 'jpeg', 'png'],
            'profile' => ['jpg', 'jpeg', 'png', 'gif'],
            'document' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']
        ];
        $this->max_file_size = 10 * 1024 * 1024; // 10MB
    }
    
    /**
     * Handle file upload
     */
    public function handleUpload($file, $user_id, $file_type) {
        // Validate file
        $validation = $this->validateFile($file, $file_type);
        if (!$validation['valid']) {
            return $validation;
        }
        
        // Generate temporary file path
        $temp_path = sys_get_temp_dir() . '/' . uniqid() . '_' . $file['name'];
        
        if (!move_uploaded_file($file['tmp_name'], $temp_path)) {
            return [
                'success' => false,
                'error' => 'Failed to move uploaded file'
            ];
        }
        
        try {
            // Upload to cloud storage
            $result = $this->cloudStorage->uploadPrescription($user_id, $temp_path, $file['name']);
            
            // Clean up temporary file
            unlink($temp_path);
            
            return $result;
        } catch (Exception $e) {
            // Clean up temporary file
            if (file_exists($temp_path)) {
                unlink($temp_path);
            }
            
            return [
                'success' => false,
                'error' => 'Upload failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Validate uploaded file
     */
    private function validateFile($file, $file_type) {
        // Check if file was uploaded
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return [
                'valid' => false,
                'error' => 'No file uploaded'
            ];
        }
        
        // Check file size
        if ($file['size'] > $this->max_file_size) {
            return [
                'valid' => false,
                'error' => 'File too large. Maximum size is ' . ($this->max_file_size / 1024 / 1024) . 'MB'
            ];
        }
        
        // Check file type
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $this->allowed_types[$file_type] ?? [])) {
            return [
                'valid' => false,
                'error' => 'Invalid file type. Allowed types: ' . implode(', ', $this->allowed_types[$file_type] ?? [])
            ];
        }
        
        // Check MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        $allowed_mimes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];
        
        if (isset($allowed_mimes[$extension]) && $mime_type !== $allowed_mimes[$extension]) {
            return [
                'valid' => false,
                'error' => 'File type mismatch'
            ];
        }
        
        return ['valid' => true];
    }
}

?>
