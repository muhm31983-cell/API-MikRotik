<?php

namespace App\Services;

use Exception;

/**
 * Pure PHP RouterOS API Client
 * Compatible with MikroTik RouterOS v6 and v7
 */
class MikrotikRouterosApi
{
    protected $socket = null;
    protected $connected = false;
    protected $port = 8728;
    protected $timeout = 1;
    protected $ssl = false;

    public function connect(string $host, string $username, string $password, int $port = 8728, bool $ssl = false, int $timeout = 1): bool
    {
        $this->port = $port;
        $this->ssl = $ssl;
        $this->timeout = $timeout;

        $target = ($ssl ? 'ssl://' : '') . $host;

        $this->socket = @fsockopen($target, $port, $errno, $errstr, $this->timeout);

        if (!$this->socket) {
            throw new Exception("Tidak dapat terhubung ke MikroTik {$host}:{$port} ({$errstr})");
        }

        stream_set_timeout($this->socket, $this->timeout);

        // Authenticate with MikroTik
        return $this->login($username, $password);
    }

    public function setTimeout(int $timeout)
    {
        $this->timeout = $timeout;
        if ($this->socket) {
            stream_set_timeout($this->socket, $timeout);
        }
    }

    protected function login(string $username, string $password): bool
    {
        // Try post-RouterOS 6.43 plain login format first
        $this->write('/login', false);
        $this->write('=name=' . $username, false);
        $this->write('=password=' . $password);

        $response = $this->read();

        // Check for trap (auth error)
        if (isset($response[0][0]) && $response[0][0] === '!trap') {
            $message = $response[0]['message'] ?? 'Login failed';
            throw new Exception("MikroTik Auth Error: " . $message);
        }

        // Old challenge-response login mechanism (ROS < 6.43)
        if (isset($response[0][0]) && $response[0][0] === '!done' && isset($response[0]['=ret'])) {
            $challenge = pack('H*', $response[0]['=ret']);
            $md5 = md5(chr(0) . $password . $challenge);

            $this->write('/login', false);
            $this->write('=name=' . $username, false);
            $this->write('=response=00' . $md5);

            $response = $this->read();
        }

        // Check for successful login
        if (isset($response[0][0]) && $response[0][0] === '!done') {
            $this->connected = true;
            return true;
        }

        throw new Exception("Login ke RouterOS MikroTik Gagal.");
    }

    public function comm(string $command, array $parameters = []): array
    {
        if (!$this->socket) {
            throw new Exception("Socket MikroTik belum terhubung.");
        }

        $this->write($command, empty($parameters));

        $count = count($parameters);
        $i = 0;
        foreach ($parameters as $key => $value) {
            $i++;
            $param = is_numeric($key) ? $value : "={$key}={$value}";
            $this->write($param, $i === $count);
        }

        return $this->read();
    }

    protected function write(string $string, bool $last = true): bool
    {
        $len = strlen($string);
        $bytes = '';

        if ($len < 0x80) {
            $bytes .= chr($len);
        } elseif ($len < 0x4000) {
            $len |= 0x8000;
            $bytes .= chr(($len >> 8) & 0xFF) . chr($len & 0xFF);
        } elseif ($len < 0x200000) {
            $len |= 0xC00000;
            $bytes .= chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF);
        } elseif ($len < 0x10000000) {
            $len |= 0xE0000000;
            $bytes .= chr(($len >> 24) & 0xFF) . chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF);
        } else {
            $bytes .= chr(0xF0) . chr(($len >> 24) & 0xFF) . chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF);
        }

        @fwrite($this->socket, $bytes . $string);

        if ($last) {
            @fwrite($this->socket, chr(0));
        }

        return true;
    }

    protected function read(): array
    {
        $response = [];
        $item = [];

        while (true) {
            // Read word length
            $byte = @fread($this->socket, 1);
            if ($byte === false || $byte === '') {
                // Socket closed or timeout
                if (!empty($item)) {
                    $response[] = $item;
                }
                break;
            }

            $length = ord($byte);

            if ($length === 0) {
                // Empty word = end of sentence
                if (!empty($item)) {
                    $response[] = $item;
                    $item = [];
                }
                // If we've already received a !done, stop reading
                $hasDone = false;
                foreach ($response as $r) {
                    if (isset($r[0]) && $r[0] === '!done') {
                        $hasDone = true;
                        break;
                    }
                }
                if ($hasDone) {
                    break;
                }
                continue;
            }

            // Decode multi-byte length
            if ($length & 0x80) {
                if (($length & 0xE0) == 0xE0) {
                    $length = (($length & 0x1F) << 24) | (ord(fread($this->socket, 1)) << 16) | (ord(fread($this->socket, 1)) << 8) | ord(fread($this->socket, 1));
                } elseif (($length & 0xC0) == 0xC0) {
                    $length = (($length & 0x3F) << 16) | (ord(fread($this->socket, 1)) << 8) | ord(fread($this->socket, 1));
                } else {
                    $length = (($length & 0x7F) << 8) | ord(fread($this->socket, 1));
                }
            }

            // Read the word content
            $word = '';
            $received = 0;
            while ($received < $length) {
                $chunk = fread($this->socket, $length - $received);
                if ($chunk === false) break;
                $word .= $chunk;
                $received += strlen($chunk);
            }

            // Parse the word
            if ($word === '!done') {
                $item[0] = '!done';
            } elseif ($word === '!trap') {
                $item[0] = '!trap';
            } elseif ($word === '!fatal') {
                $item[0] = '!fatal';
            } elseif ($word === '!re') {
                $item[0] = '!re';
            } elseif (str_starts_with($word, '=')) {
                $parts = explode('=', substr($word, 1), 2);
                if (count($parts) === 2) {
                    $item['=' . $parts[0]] = $parts[1];
                    $item[$parts[0]] = $parts[1];
                }
            }
        }

        return $response;
    }

    public function disconnect()
    {
        if ($this->socket) {
            @fclose($this->socket);
            $this->socket = null;
            $this->connected = false;
        }
    }

    public function __destruct()
    {
        $this->disconnect();
    }
}
