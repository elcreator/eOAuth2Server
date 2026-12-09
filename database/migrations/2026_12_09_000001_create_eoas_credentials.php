<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('eoas_credentials')) {
            Schema::create('eoas_credentials', static function (Blueprint $table): void {
                $table->char('digest', 64)->primary();
                $table->char('family', 64)->index();
                $table->string('kind', 12);
                $table->string('client_id', 191);
                $table->unsignedBigInteger('user_id');
                $table->text('resource');
                $table->text('scopes');
                $table->text('redirect_uri')->nullable();
                $table->char('challenge', 43)->nullable();
                $table->unsignedBigInteger('expires_at')->index();
                $table->unsignedBigInteger('used_at')->nullable();
                $table->unsignedBigInteger('revoked_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('eoas_credentials');
    }
};
