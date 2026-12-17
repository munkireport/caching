<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class AddMaxCachePressure extends Migration
{
    private $tableName = 'caching';

    public function up()
    {
        $capsule = new Capsule();
        
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->integer('max_cache_pressure_last_1_hour')->nullable();
            $table->index('max_cache_pressure_last_1_hour');
        });
    }

    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->dropIndex(['max_cache_pressure_last_1_hour']);
            $table->dropColumn('max_cache_pressure_last_1_hour');
        });
    }
} 