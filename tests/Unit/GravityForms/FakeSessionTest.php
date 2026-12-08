<?php

declare(strict_types=1);

namespace OWC\PrefillGravityForms\Tests\GravityForms;

use OWC\PrefillGravityForms\GravityForms\Fields\Traits\CheckBSN;
use OWC\PrefillGravityForms\Tests\TestCase;
use WP_Mock;

class FakeSessionTest extends TestCase
{
    private array $env = [];

    public function setUp(): void
    {
        parent::setUp();

        $this->env = $_ENV;
        $_ENV['DIGID_FAKE_SESSION'] = '999993653';
    }

    public function tearDown(): void
    {
        $_ENV = $this->env;

        parent::tearDown();
    }

    /**
     * @test
     * @dataProvider developmentEnvironments
     */
    public function it_uses_the_fake_session_in_a_development_environment(string $environment): void
    {
        WP_Mock::userFunction('wp_get_environment_type', ['return' => $environment]);

        $this->assertSame('999993653', $this->field()->fakeSessionBsn());
    }

    public static function developmentEnvironments(): array
    {
        return [
            'local' => ['local'],
            'development' => ['development'],
        ];
    }

    /**
     * @test
     * @dataProvider otherEnvironments
     */
    public function it_ignores_the_fake_session_in_any_other_environment(string $environment): void
    {
        WP_Mock::userFunction('wp_get_environment_type', ['return' => $environment]);

        $this->assertSame('', $this->field()->fakeSessionBsn());
    }

    public static function otherEnvironments(): array
    {
        return [
            'production' => ['production'],
            'staging' => ['staging'],
        ];
    }

    /** @test */
    public function it_has_no_fake_session_without_the_variable(): void
    {
        WP_Mock::userFunction('wp_get_environment_type', ['return' => 'local']);
        unset($_ENV['DIGID_FAKE_SESSION']);

        $this->assertSame('', $this->field()->fakeSessionBsn());
    }

    private function field(): object
    {
        return new class() {
            use CheckBSN;

            public function fakeSessionBsn(): string
            {
                return $this->fake_session_bsn();
            }
        };
    }
}
