<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            if (!Schema::hasColumn('subscription_plans', 'price_3_months')) {
                $table->decimal('price_3_months', 12, 2)->default(0.00)->after('price_monthly');
            }
            if (!Schema::hasColumn('subscription_plans', 'price_6_months')) {
                $table->decimal('price_6_months', 12, 2)->default(0.00)->after('price_3_months');
            }
        });
    }

    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            if (Schema::hasColumn('subscription_plans', 'price_3_months')) {
                $table->dropColumn('price_3_months');
            }
            if (Schema::hasColumn('subscription_plans', 'price_6_months')) {
                $table->dropColumn('price_6_months');
            }
        });
    }
};
