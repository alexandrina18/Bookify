<?php
/**
 * Simple SMTP Client for Bookify
 * Handles SMTP authentication and email sending
 */

class SimpleSMTPClient {
    private $host;
    private $port;
    private $username;
    private $password;
    private $encryption;
    private $from;
    private $fromName;
    private $socket;
    private $timeout = 30;

    public function __construct($config) {
        $this->host = $config['host'];
        $this->port = $config['port'];
        $this->username = $config['username'];
        $this->password = $config['password'];
        $this->encryption = $config['encryption'];
        $this->from = $config['from'];
        $this->fromName = $config['from_name'];
    }

    private function connect() {
        $protocol = $this->encryption === 'ssl' ? 'ssl://' : '';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ]);

        $this->socket = stream_socket_client(
            $protocol . $this->host . ':' . $this->port,
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (!$this->socket) {
            throw new Exception("Failed to connect to SMTP server: $errstr ($errno)");
        }

        // Read greeting
        $this->readResponse();

        // Send EHLO
        $this->sendCommand('EHLO ' . gethostname());
        $this->readResponse();

        // Start TLS if needed (for port 587 with STARTTLS)
        if ($this->encryption === 'tls') {
            $this->sendCommand('STARTTLS');
            $response = $this->readResponse();
            if (substr($response, 0, 3) === '220') {
                stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_ANY_CLIENT);
                // Send EHLO again after TLS
                $this->sendCommand('EHLO ' . gethostname());
                $this->readResponse();
            }
        }
    }

    private function disconnect() {
        if ($this->socket) {
            $this->sendCommand('QUIT');
            fclose($this->socket);
            $this->socket = null;
        }
    }

    private function sendCommand($command) {
        fwrite($this->socket, $command . "\r\n");
    }

    private function readResponse() {
        $response = '';
        while ($line = fgets($this->socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') {
                break;
            }
        }
        return $response;
    }

    private function authenticate() {
        if (!empty($this->username) && !empty($this->password)) {
            $this->sendCommand('AUTH LOGIN');
            $this->readResponse();
            
            $this->sendCommand(base64_encode($this->username));
            $this->readResponse();
            
            $this->sendCommand(base64_encode($this->password));
            $response = $this->readResponse();
            
            if (substr($response, 0, 3) !== '235') {
                throw new Exception("Authentication failed: $response");
            }
        }
    }

    public function send($to, $subject, $body) {
        try {
            error_log("SMTP: Starting send to $to");
            $this->connect();
            error_log("SMTP: Connected");

            // EHLO
            $this->sendCommand('EHLO ' . gethostname());
            $ehloResponse = $this->readResponse();
            error_log("SMTP: EHLO response - $ehloResponse");

            // Authenticate
            $this->authenticate();
            error_log("SMTP: Authenticated");

            // MAIL FROM
            $this->sendCommand('MAIL FROM: <' . $this->from . '>');
            $mailFromResponse = $this->readResponse();
            error_log("SMTP: MAIL FROM response - $mailFromResponse");

            // RCPT TO
            $this->sendCommand('RCPT TO: <' . $to . '>');
            $rcptToResponse = $this->readResponse();
            error_log("SMTP: RCPT TO response - $rcptToResponse");

            // DATA
            $this->sendCommand('DATA');
            $dataResponse = $this->readResponse();
            error_log("SMTP: DATA response - $dataResponse");

            // Headers and body
            $headers = "From: {$this->fromName} <{$this->from}>\r\n";
            $headers .= "To: <$to>\r\n";
            $headers .= "Subject: $subject\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "X-Mailer: Bookify SMTP Client\r\n";
            $headers .= "\r\n";

            $this->sendCommand($headers . $body . "\r\n.");
            $finalResponse = $this->readResponse();
            error_log("SMTP: Final response - $finalResponse");

            if (substr($finalResponse, 0, 3) !== '250') {
                throw new Exception("Failed to send email: $finalResponse");
            }

            $this->disconnect();
            error_log("SMTP: Email sent successfully to $to");
            return true;

        } catch (Exception $e) {
            $this->disconnect();
            error_log("SMTP Error: " . $e->getMessage());
            return false;
        }
    }
}
