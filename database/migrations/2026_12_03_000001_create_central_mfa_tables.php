
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'mysql';

    public function up()
    {
        // 1. User MFA enrollment
        Schema::connection('mysql')->create('user_mfa', function (Blueprint $table) {

            $table->id();

            $table->string('tenant_id', 191);
            $table->unsignedBigInteger('user_id');

            $table->string('method', 20); // totp or email

            $table->text('secret')->nullable();

            $table->timestamp('enabled_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['tenant_id', 'user_id'],
                'user_mfa_tenant_user_unique'
            );
        });

        // 2. MFA recovery codes
        Schema::connection('mysql')->create('mfa_recovery_codes', function (Blueprint $table) {

            $table->id();

            $table->foreignId('user_mfa_id')
                ->constrained('user_mfa')
                ->cascadeOnDelete();

            $table->string('code_hash', 255);

            $table->timestamp('used_at')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index('user_mfa_id');
        });

        // 3. Trusted devices
        Schema::connection('mysql')->create('mfa_trusted_devices', function (Blueprint $table) {

            $table->id();

            $table->foreignId('user_mfa_id')
                ->constrained('user_mfa')
                ->cascadeOnDelete();

            $table->string('token_hash', 255);

            $table->timestamp('expires_at');

            $table->timestamp('created_at')->useCurrent();

            $table->index('user_mfa_id');
        });

        // 4. Email OTP records
        Schema::connection('mysql')->create('mfa_email_otps', function (Blueprint $table) {

            $table->id();

            $table->foreignId('user_mfa_id')
                ->constrained('user_mfa')
                ->cascadeOnDelete();

            $table->string('otp_hash', 255);

            $table->timestamp('expires_at');

            $table->timestamp('verified_at')->nullable();

            $table->unsignedTinyInteger('attempts')->default(0);

            $table->timestamp('created_at')->useCurrent();

            $table->index('user_mfa_id');
        });

        // 5. MFA audit logs
        Schema::connection('mysql')->create('mfa_audit_logs', function (Blueprint $table) {

            $table->id();

            $table->string('tenant_id', 191);
            $table->unsignedBigInteger('user_id');

            $table->string('event', 100);

            $table->string('ip_address', 45)->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['tenant_id', 'user_id'],
                'mfa_audit_tenant_user_index'
            );

            $table->index('event');
        });
    }

    public function down()
    {
        Schema::connection('mysql')->dropIfExists('mfa_audit_logs');
        Schema::connection('mysql')->dropIfExists('mfa_email_otps');
        Schema::connection('mysql')->dropIfExists('mfa_trusted_devices');
        Schema::connection('mysql')->dropIfExists('mfa_recovery_codes');
        Schema::connection('mysql')->dropIfExists('user_mfa');
    }
};
