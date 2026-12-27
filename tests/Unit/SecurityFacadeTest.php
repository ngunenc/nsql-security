<?php

namespace Tests\Unit;

use nsql\database\Config;
use nsql\security\Encryption;
use nsql\security\SecurityManager;
use nsql\security\Session;
use nsql\security\SessionManager;
use PHPUnit\Framework\TestCase;

class SecurityFacadeTest extends TestCase
{
    private array $server_backup;

    protected function setUp(): void
    {
        $this->server_backup = $_SERVER;
        Config::set_environment('testing');
        Config::set_project_root(dirname(__DIR__, 2));
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server_backup;
        Config::set('log_dir', null);
        Config::set('TRUSTED_PROXIES', '');
    }

    public function test_escape_html_neutralizes_markup(): void
    {
        $inputs = [
            '<script>alert("xss")</script>',
            '<img src=x onerror=alert("xss")>',
            '<svg onload=alert("xss")>',
        ];

        foreach ($inputs as $input) {
            $escaped = SecurityManager::escape_html($input);
            $this->assertNotEquals($input, $escaped);
            $this->assertStringNotContainsString('<', $escaped);
        }
    }

    public function test_csrf_tokens_validate(): void
    {
        $token = Session::csrf_token();

        $this->assertNotEmpty($token);
        $this->assertTrue(Session::validate_csrf($token));
        $this->assertFalse(Session::validate_csrf('invalid_token'));
        $this->assertTrue(SessionManager::validate_csrf_token(SessionManager::get_csrf_token()));
    }

    public function test_encryption_round_trip(): void
    {
        $encryption = new Encryption();

        $this->assertSame('sensitive_data', $encryption->decrypt($encryption->encrypt('sensitive_data')));
    }

    public function test_client_ip_honours_trusted_proxies(): void
    {
        $_SERVER['REMOTE_ADDR'] = '10.0.0.5';
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.7';
        unset($_SERVER['HTTP_X_REAL_IP'], $_SERVER['HTTP_CF_CONNECTING_IP']);

        Config::set('TRUSTED_PROXIES', '');
        $this->assertSame('10.0.0.5', SecurityManager::get_client_ip());

        Config::set('TRUSTED_PROXIES', '127.0.0.1, 10.0.0.0/8');
        $this->assertSame('198.51.100.7', SecurityManager::get_client_ip());
    }

    public function test_debug_log_is_masked_and_stays_out_of_cwd(): void
    {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'nsql_sec_log_' . uniqid('', true);
        Config::set('log_dir', $dir);
        $name = 'sm_debug_' . uniqid() . '.txt';

        SecurityManager::log_debug_info('login', ['user' => 'ali', 'password' => 'hunter2', 'token' => 'abc'], $name);

        $content = (string) file_get_contents($dir . DIRECTORY_SEPARATOR . $name);
        $this->assertStringNotContainsString('hunter2', $content);
        $this->assertStringNotContainsString('"abc"', $content);
        $this->assertStringContainsString('ali', $content);
        $this->assertFileDoesNotExist(getcwd() . DIRECTORY_SEPARATOR . $name);

        @unlink($dir . DIRECTORY_SEPARATOR . $name);
        @rmdir($dir);
    }

    public function test_removed_security_manager_methods_stay_removed(): void
    {
        $removed = [
            'secure_session_start', 'enforce_prepared_statement', 'check_query_security',
            'prepare_safe_query', 'sanitize_sql_params',
        ];

        foreach ($removed as $method) {
            $this->assertFalse(method_exists(SecurityManager::class, $method), $method);
        }
    }
}
