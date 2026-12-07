<?php

namespace Tests\Unit\Auth;

use App\Enums\User\UserStatus;
use App\Models\User;
use App\Traits\JwtService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LoginCountTraitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');

        Schema::connection('sqlite')->create('users', function (Blueprint $table) {
            $table->id();
            $table->string('fullname')->nullable();
            $table->string('status')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('login_count')->default(0);
            $table->timestamps();
        });
    }

    public function test_increment_login_count_and_respond_with_token(): void
    {
        $user = new User();
        $user->forceFill([
            'fullname' => 'Test Parent',
            'status' => UserStatus::Active->value,
            'active' => true,
            'login_count' => 0,
        ]);
        User::withoutEvents(function () use ($user) {
            $user->save();
        });

        $helper = new class {
            use JwtService;

            public function bump(User $user): void
            {
                $this->incrementLoginCount($user);
            }
        };

        $helper->bump($user);
        $this->assertSame(1, (int) $user->fresh()->login_count);

        $helper->bump($user);
        $this->assertSame(2, (int) $user->fresh()->login_count);
    }

    public function test_increment_login_count_is_safe_when_column_missing(): void
    {
        Schema::connection('sqlite')->table('users', function (Blueprint $table) {
            $table->dropColumn('login_count');
        });

        $user = new User();
        $user->forceFill([
            'fullname' => 'Legacy Schema User',
            'status' => UserStatus::Active->value,
            'active' => true,
        ]);
        User::withoutEvents(function () use ($user) {
            $user->save();
        });

        $helper = new class {
            use JwtService;

            public function bump(User $user): void
            {
                $this->incrementLoginCount($user);
            }
        };

        $helper->bump($user);
        $this->assertFalse(array_key_exists('login_count', $user->getAttributes()));
    }
}
