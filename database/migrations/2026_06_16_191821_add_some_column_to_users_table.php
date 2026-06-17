<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
            $table->string('username', 25)->unique()->after('email_verified_at')->nullable();
            $table->string('phone_number', 16)->after('password')->nullable();
            $table->string('profile_photo_path', 255)->after('phone_number')->nullable();
            $table->enum('level', ['1', '2', '3', '4'])->nullable()->comment('1=Admin, 2=Operator')->after('profile_photo_path');

            $table->boolean('is_change_password')->after('level')->nullable()->default(1)->comment('1=OK, 0=Required Change');
            $table->boolean('active_status')->after('is_change_password')->nullable()->default(1)->comment('1=Active, 0=Non Active');


            $table->unsignedBigInteger('id_pegawai')->after('active_status')->nullable()
                ->comment('null untuk admin, wajib untuk role user');

            $table->bigInteger('created_by')->after('created_at')->nullable();
            $table->bigInteger('updated_by')->after('updated_at')->nullable();
            $table->bigInteger('deleted_by')->after('deleted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('username');
            $table->dropColumn('phone_number');
            $table->dropColumn('profile_photo_path');
            $table->dropColumn('level');

            $table->dropColumn('is_change_password');
            $table->dropColumn('active_status');

            $table->dropColumn('id_pegawai');

            $table->dropColumn('created_by');
            $table->dropColumn('updated_by');
            $table->dropColumn('deleted_by');
        });
    }
};
