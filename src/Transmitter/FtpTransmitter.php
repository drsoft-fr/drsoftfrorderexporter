<?php
/**
 * 2007-2025 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 *
 * @author    drSoft.fr <contact@drsoft.fr>
 * @copyright 2007-2025 drSoft.fr
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */

namespace DrSoftFr\Module\OrderExporter\Transmitter;

use Configuration;
use Exception;
use PrestaShopLogger;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class FtpTransmitter
{
    private const MAX_ATTEMPTS = 3;
    private const RETRY_DELAY  = 2; // seconds between attempts

    /**
     * Send a file via FTP or SFTP.
     *
     * When SSL is enabled, SFTP is attempted (cURL sftp:// first, ext-ssh2 as fallback).
     * When SSL is disabled, standard FTP is used.
     *
     * @param string $filepath Local path of the file to send
     * @param array $options Override any configuration value
     * @return bool
     * @throws Exception
     */
    public function send(
        string $filepath,
        array  $options = []
    ): bool
    {
        try {
            $host = $options['ftp_host'] ?? Configuration::get('DRSOFT_FR_FTP_HOST');
            $port = (int)($options['ftp_port'] ?? Configuration::get('DRSOFT_FR_FTP_PORT') ?: 21);
            $user = $options['ftp_user'] ?? Configuration::get('DRSOFT_FR_FTP_USER');
            $pass = $options['ftp_pass'] ?? Configuration::get('DRSOFT_FR_FTP_PASS');
            $path = $options['ftp_path'] ?? Configuration::get('DRSOFT_FR_FTP_PATH');
            $ssl = (bool)($options['ftp_ssl'] ?? Configuration::get('DRSOFT_FR_FTP_SSL'));

            if (empty($host) || empty($user) || empty($pass)) {
                throw new Exception('Incomplete FTP configuration: host, user and password are required.');
            }

            if (!file_exists($filepath)) {
                throw new Exception('The file to be sent does not exist.');
            }

            // Retry on transient errors (connection/upload); never retry auth failures
            $lastException = null;
            for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
                try {
                    if ($ssl) {
                        return $this->sendViaSftp($filepath, $host, $port, $user, $pass, $path);
                    }

                    return $this->sendViaFtp($filepath, $host, $port, $user, $pass, $path);
                } catch (Exception $e) {
                    if (str_contains($e->getMessage(), 'authentication failed')) {
                        throw $e;
                    }
                    $lastException = $e;
                    if ($attempt < self::MAX_ATTEMPTS) {
                        sleep(self::RETRY_DELAY);
                    }
                }
            }

            throw $lastException;

        } catch (Exception $e) {
            if (Configuration::get('DRSOFT_FR_ENABLE_LOGS')) {
                PrestaShopLogger::addLog(
                    'drSoft.fr FtpTransmitter Error: ' . $e->getMessage(),
                    3,
                    $e->getCode(),
                    'FtpTransmitter',
                    null,
                    true
                );
            }
            throw $e;
        }
    }

    /**
     * Upload via standard FTP (plain or explicit TLS via ftp_ssl_connect).
     * @throws Exception
     */
    protected function sendViaFtp(
        string $filepath,
        string $host,
        int    $port,
        string $user,
        string $pass,
        string $path
    ): bool
    {
        if (!\function_exists('ftp_connect')) {
            throw new Exception('FTP extension is not available on this server.');
        }

        $conn = @\ftp_connect($host, $port);

        if (!$conn) {
            throw new Exception('Could not connect to FTP server.');
        }

        if (!@\ftp_login($conn, $user, $pass)) {
            \ftp_close($conn);
            throw new Exception('FTP authentication failed.');
        }

        \ftp_pasv($conn, true);

        if (!empty($path) && $path !== '/') {
            if (!@\ftp_chdir($conn, $path)) {
                @\ftp_mkdir($conn, $path);
                @\ftp_chdir($conn, $path);
            }
        }

        $uploaded = @\ftp_put($conn, \basename($filepath), $filepath, FTP_BINARY);

        \ftp_close($conn);

        if (!$uploaded) {
            throw new Exception('Failed to upload file via FTP.');
        }

        return true;
    }

    /**
     * Upload via SFTP.
     * Tries cURL sftp:// first (available on standard WAMP), falls back to ext-ssh2.
     * @throws Exception
     */
    protected function sendViaSftp(
        string $filepath,
        string $host,
        int    $port,
        string $user,
        string $pass,
        string $path
    ): bool
    {
        if (\function_exists('curl_init')) {
            return $this->sendViaSftpCurl($filepath, $host, $port, $user, $pass, $path);
        }

        if (\function_exists('ssh2_connect')) {
            return $this->sendViaSftpSsh2($filepath, $host, $port, $user, $pass, $path);
        }

        throw new Exception('SFTP requires either cURL (with SFTP support) or the PHP SSH2 extension (ext-ssh2). Neither is available.');
    }

    /**
     * SFTP upload via cURL sftp:// scheme.
     * Works on WAMP as long as cURL is compiled with libssh2 (default on modern builds).
     * @throws Exception
     */
    protected function sendViaSftpCurl(
        string $filepath,
        string $host,
        int    $port,
        string $user,
        string $pass,
        string $path
    ): bool
    {
        $remotePath = \rtrim($path, '/') . '/' . \basename($filepath);
        $url = 'sftp://' . $host . ':' . $port . $remotePath;

        $localFile = \fopen($filepath, 'r');
        if ($localFile === false) {
            throw new Exception('Could not open local file for reading.');
        }

        $ch = \curl_init($url);
        \curl_setopt($ch, CURLOPT_USERPWD, $user . ':' . $pass);
        \curl_setopt($ch, CURLOPT_UPLOAD, true);
        \curl_setopt($ch, CURLOPT_INFILE, $localFile);
        \curl_setopt($ch, CURLOPT_INFILESIZE, \filesize($filepath));
        \curl_setopt($ch, CURLOPT_SSH_AUTH_TYPES, CURLSSH_AUTH_PASSWORD);
        \curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        \curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

        $result = \curl_exec($ch);
        $error = \curl_error($ch);
        \curl_close($ch);
        \fclose($localFile);

        if ($error) {
            throw new Exception('SFTP error: ' . $error);
        }

        if ($result === false) {
            throw new Exception('Failed to upload file via SFTP.');
        }

        return true;
    }

    /**
     * SFTP upload via ext-ssh2 (fallback when cURL is not available).
     * @throws Exception
     */
    protected function sendViaSftpSsh2(
        string $filepath,
        string $host,
        int    $port,
        string $user,
        string $pass,
        string $path
    ): bool
    {
        $connection = @\ssh2_connect($host, $port);

        if (!$connection) {
            throw new Exception('Could not connect to SFTP server.');
        }

        if (!@\ssh2_auth_password($connection, $user, $pass)) {
            throw new Exception('SFTP authentication failed.');
        }

        $sftp = @\ssh2_sftp($connection);

        if (!$sftp) {
            throw new Exception('Could not initialize SFTP subsystem.');
        }

        $remotePath = \rtrim($path, '/') . '/' . \basename($filepath);
        $stream = @\fopen('ssh2.sftp://' . \intval($sftp) . $remotePath, 'w');

        if (!$stream) {
            throw new Exception('Could not open remote file for writing.');
        }

        $written = \fwrite($stream, \file_get_contents($filepath));
        \fclose($stream);

        if ($written === false) {
            throw new Exception('Failed to upload file via SFTP.');
        }

        return true;
    }

    /**
     * Test the FTP or SFTP connection without uploading a real file.
     *
     * @param array $config Keys: host, port, user, pass, ssl
     * @return array{success: bool, message: string}
     */
    public function testConnection(array $config): array
    {
        try {
            $host = $config['host'];
            $port = (int)($config['port'] ?: 21);
            $user = $config['user'];
            $pass = $config['pass'];
            $ssl = (bool)($config['ssl'] ?? false);

            if ($ssl) {
                $message = $this->testSftpConnection($host, $port, $user, $pass);
            } else {
                $message = $this->testFtpConnection($host, $port, $user, $pass);
            }

            return ['success' => true, 'message' => $message];

        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * @throws Exception
     */
    protected function testFtpConnection(
        string $host,
        int    $port,
        string $user,
        string $pass
    ): string
    {
        if (!\function_exists('ftp_connect')) {
            throw new Exception('FTP extension is not available on this server.');
        }

        $conn = @\ftp_connect($host, $port);

        if (!$conn) {
            throw new Exception('Could not connect to FTP server.');
        }

        if (!@\ftp_login($conn, $user, $pass)) {
            \ftp_close($conn);
            throw new Exception('FTP authentication failed.');
        }

        \ftp_close($conn);

        return 'FTP connection successful.';
    }

    /**
     * @throws Exception
     */
    protected function testSftpConnection(
        string $host,
        int    $port,
        string $user,
        string $pass
    ): string
    {
        // Test via cURL (preferred)
        if (\function_exists('curl_init')) {
            $url = 'sftp://' . $host . ':' . $port . '/';
            $ch = \curl_init($url);
            \curl_setopt($ch, CURLOPT_USERPWD, $user . ':' . $pass);
            \curl_setopt($ch, CURLOPT_SSH_AUTH_TYPES, CURLSSH_AUTH_PASSWORD);
            \curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            \curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            \curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            \curl_exec($ch);
            $error = \curl_error($ch);
            \curl_close($ch);

            if ($error) {
                throw new Exception('SFTP error: ' . $error);
            }

            return 'SFTP connection successful (via cURL).';
        }

        // Test via ext-ssh2 (fallback)
        if (\function_exists('ssh2_connect')) {
            $connection = @\ssh2_connect($host, $port);
            if (!$connection) {
                throw new Exception('Could not connect to SFTP server.');
            }
            if (!@\ssh2_auth_password($connection, $user, $pass)) {
                throw new Exception('SFTP authentication failed.');
            }

            return 'SFTP connection successful (via ext-ssh2).';
        }

        throw new Exception('SFTP requires either cURL (with SFTP support) or the PHP SSH2 extension (ext-ssh2). Neither is available.');
    }
}
